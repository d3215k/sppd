<?php

use App\Enums\EmploymentStatus;
use App\Enums\SppdStatus;
use App\Filament\Pages\ManageSchoolSettings;
use App\Filament\Resources\SppdResource\Pages\CreateSppd;
use App\Filament\Resources\SppdResource\Pages\EditSppd;
use App\Filament\Resources\SppdResource\Pages\ListSppds;
use App\Filament\Resources\SppdResource\Pages\ViewSppd;
use App\Filament\Resources\TravelRateResource\Pages\ManageTravelRates;
use App\Livewire\SppdDocumentEditor;
use App\Models\Destination;
use App\Models\Employee;
use App\Models\SchoolSetting;
use App\Models\Sppd;
use App\Models\SppdParticipant;
use App\Models\TravelRate;
use App\Models\User;
use App\Support\SppdExcelExporter;
use App\Support\TravelRateExcelService;
use Database\Seeders\SppdReferenceSeeder;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;

it('automatically calculates duration, participant costs, totals, and remaining rampung amount', function (): void {
    $sppd = Sppd::factory()->create([
        'departure_date' => '2026-11-14',
        'return_date' => '2026-11-16',
        'initial_paid_amount' => 1_000_000,
    ]);

    SppdParticipant::factory()->create([
        'sppd_id' => $sppd->id,
        'sort_order' => 1,
        'is_coordinator' => true,
        'daily_rate' => 350_000,
        'daily_days' => 3,
        'accommodation_rate' => 250_000,
        'accommodation_days' => 2,
        'transport_cost' => 150_000,
    ]);

    $sppd->load('participants');

    expect($sppd->duration_days)->toBe(3)
        ->and($sppd->total_daily_allowance)->toBe(1_050_000)
        ->and($sppd->total_accommodation)->toBe(500_000)
        ->and($sppd->total_transport)->toBe(150_000)
        ->and($sppd->grand_total)->toBe(1_700_000)
        ->and($sppd->remaining_amount)->toBe(700_000);
});

it('requires authentication to access the sppd print view', function (): void {
    $sppd = Sppd::factory()->create();

    $this->get(route('sppd.print', ['sppd' => $sppd, 'document' => 'all']))
        ->assertRedirect(route('login'));
});

it('renders all six sppd documents with accurate data and rejects unknown document types', function (): void {
    $user = User::factory()->create();
    $employee = Employee::factory()->create([
        'name' => 'Ani Rani, S.Pt., M.P',
        'nip' => '198007142011012002',
        'rank' => 'Penata',
        'grade' => 'III/d',
        'position' => 'Guru Ahli Muda',
    ]);

    $sppd = Sppd::factory()->create([
        'sequence_number' => '7127',
        'classification_code' => 'HM.02.07',
        'letter_number' => '7127/HM.02.07/SMKN1CIBADAK',
        'initial_paid_amount' => null,
    ]);

    SppdParticipant::factory()->create([
        'sppd_id' => $sppd->id,
        'employee_id' => $employee->id,
        'employee_name' => $employee->name,
        'employee_nip' => $employee->nip,
        'employee_rank_grade' => $employee->rank_grade,
        'employee_position' => $employee->position,
        'daily_rate' => 350_000,
        'daily_days' => 1,
    ]);

    $this->actingAs($user)
        ->get(route('sppd.print', ['sppd' => $sppd, 'document' => 'all']))
        ->assertSuccessful()
        ->assertSee('SURAT PERINTAH')
        ->assertSee('7127/HM.02.07/SMKN1CIBADAK')
        ->assertSee('SURAT PERJALANAN DINAS (SPD)')
        ->assertSee('RINCIAN BIAYA PERJALANAN DINAS')
        ->assertSee('PERHITUNGAN SPPD RAMPUNG')
        ->assertSee('KWITANSI (TANDA BUKTI PEMBAYARAN)')
        ->assertSee('DAFTAR PEMBAYARAN UANG HARIAN BELANJA PERJALANAN DINAS')
        ->assertSee('Ani Rani, S.Pt., M.P')
        ->assertSee('Rp350.000')
        ->assertSee('Tiga Ratus Lima Puluh Ribu Rupiah')
        ->assertSee('Rp.-');

    $this->actingAs($user)
        ->get(route('sppd.print', ['sppd' => $sppd, 'document' => 'unknown-doc']))
        ->assertNotFound();
});

it('loads all filament sppd resources and saves school settings', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    foreach ([
        '/sppds',
        '/sppds/create',
        '/employees',
        '/destinations',
        '/travel-rates',
        '/classification-codes',
        '/budget-accounts',
        '/manage-school-settings',
    ] as $url) {
        $this->get($url)->assertSuccessful();
    }

    Livewire::test(ManageSchoolSettings::class)
        ->fillForm([
            'school_name' => 'SMK Negeri 1 Cibadak',
            'school_code' => 'SMKN1CIBADAK',
            'district' => 'Cibadak',
            'payment_list_min_rows' => 12,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(SchoolSetting::current()->payment_list_min_rows)->toBe(12);
});

it('safely hydrates school settings from serialized database cache when serializable classes are disabled', function (): void {
    config()->set('cache.default', 'database');
    config()->set('cache.serializable_classes', false);

    $first = SchoolSetting::current();
    $second = SchoolSetting::current();

    expect($first)->toBeInstanceOf(SchoolSetting::class)
        ->and($second)->toBeInstanceOf(SchoolSetting::class)
        ->and($second->id)->toBe($first->id)
        ->and($second->school_name)->toBe($first->school_name);
});

it('allows editing directly on the document sheets via SppdDocumentEditor across all 6 tabs and saves changes', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    $employee = Employee::factory()->create([
        'name' => 'Ani Rani, S.Pt., M.P',
        'nip' => '198007142011012002',
        'rank' => 'Penata',
        'grade' => 'III/d',
        'position' => 'Guru Ahli Muda',
    ]);

    $destination = Destination::factory()->create([
        'name' => 'PT Maju Bersama Nusantara',
        'address' => 'Jl Raya Bogor KM 12',
        'city' => 'Bogor',
        'regency' => 'Kabupaten Bogor',
        'default_daily_rate' => 400_000,
    ]);

    $sppd = Sppd::factory()->create([
        'activity_name' => 'Monitoring PKL Tahap 1',
        'destination_name' => 'PT Awal',
    ]);

    SppdParticipant::factory()->create([
        'sppd_id' => $sppd->id,
        'employee_id' => $employee->id,
        'employee_name' => $employee->name,
        'daily_rate' => 350_000,
        'daily_days' => 1,
    ]);

    Livewire::test(EditSppd::class, ['record' => $sppd->getRouteKey()])
        ->assertSet('editorMode', 'document')
        ->assertSeeLivewire(SppdDocumentEditor::class)
        ->callAction('toggle_editor_mode')
        ->assertSet('editorMode', 'form')
        ->assertSee('1. Surat & Kegiatan')
        ->callAction('toggle_editor_mode')
        ->assertSet('editorMode', 'document')
        ->assertSeeLivewire(SppdDocumentEditor::class);

    Livewire::test(ViewSppd::class, ['record' => $sppd->getRouteKey()])
        ->assertSeeLivewire(SppdDocumentEditor::class)
        ->callAction('toggle_editor_mode')
        ->assertSet('editorMode', 'form');

    Livewire::test(CreateSppd::class)
        ->assertSeeLivewire(SppdDocumentEditor::class)
        ->callAction('toggle_editor_mode')
        ->assertSet('editorMode', 'form');

    Livewire::test(SppdDocumentEditor::class, ['sppdId' => $sppd->id, 'readOnly' => false])
        ->assertSee('SURAT PERINTAH')
        ->set('destinationId', $destination->id)
        ->assertSet('destinationName', 'PT Maju Bersama Nusantara')
        ->set('activityName', 'Penjemputan Siswa PKL Gelombang 2')
        ->set('participants.0.daily_rate', 450_000)
        ->call('setActiveTab', 'spd')
        ->assertSee('SURAT PERJALANAN DINAS (SPD)')
        ->call('setActiveTab', 'rincian-biaya')
        ->assertSee('RINCIAN BIAYA PERJALANAN DINAS')
        ->assertSee('Empat Ratus Lima Puluh Ribu Rupiah')
        ->call('setActiveTab', 'rampung')
        ->assertSee('PERHITUNGAN SPPD RAMPUNG')
        ->call('setActiveTab', 'kwitansi')
        ->assertSee('KWITANSI (TANDA BUKTI PEMBAYARAN)')
        ->call('setActiveTab', 'daftar-pembayaran')
        ->assertSee('DAFTAR PEMBAYARAN UANG HARIAN BELANJA PERJALANAN DINAS')
        ->call('save')
        ->assertHasNoErrors();

    $sppd->refresh()->load('participants');

    expect($sppd->activity_name)->toBe('Penjemputan Siswa PKL Gelombang 2')
        ->and($sppd->destination_name)->toBe('PT Maju Bersama Nusantara')
        ->and($sppd->grand_total)->toBe(450_000);
});

it('filters sppds by status, period, date range, employee, and destination and exports valid xlsx', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    $employeeA = Employee::factory()->create(['name' => 'Ani Rani, S.Pt., M.P']);
    $employeeB = Employee::factory()->create(['name' => 'Budi Santoso, S.Pd.']);
    $destBogor = Destination::factory()->create(['name' => 'PT Pramana Pangan Utama', 'city' => 'Bogor']);
    $destBandung = Destination::factory()->create(['name' => 'Dinas Pendidikan Jabar', 'city' => 'Bandung']);

    $sppdNov = Sppd::factory()->create([
        'letter_number' => '7127/HM.02.07/SMKN1CIBADAK',
        'destination_id' => $destBogor->id,
        'destination_name' => $destBogor->name,
        'departure_date' => '2026-11-14',
        'return_date' => '2026-11-14',
        'academic_year' => '2026/2027',
        'status' => SppdStatus::Completed,
    ]);
    SppdParticipant::factory()->create([
        'sppd_id' => $sppdNov->id,
        'employee_id' => $employeeA->id,
        'employee_name' => $employeeA->name,
        'daily_rate' => 350_000,
        'daily_days' => 1,
    ]);

    $sppdDec = Sppd::factory()->create([
        'letter_number' => '7128/090/SMKN1CIBADAK',
        'destination_id' => $destBandung->id,
        'destination_name' => $destBandung->name,
        'departure_date' => '2026-12-05',
        'return_date' => '2026-12-06',
        'academic_year' => '2025/2026',
        'status' => SppdStatus::Draft,
    ]);
    SppdParticipant::factory()->create([
        'sppd_id' => $sppdDec->id,
        'employee_id' => $employeeB->id,
        'employee_name' => $employeeB->name,
        'daily_rate' => 250_000,
        'daily_days' => 2,
    ]);

    Livewire::test(ListSppds::class)
        ->assertCanSeeTableRecords([$sppdNov, $sppdDec])
        ->filterTable('status', SppdStatus::Completed->value)
        ->assertCanSeeTableRecords([$sppdNov])
        ->assertCanNotSeeTableRecords([$sppdDec])
        ->resetTableFilters()
        ->filterTable('departure_period', ['month' => '12', 'year' => '2026'])
        ->assertCanSeeTableRecords([$sppdDec])
        ->assertCanNotSeeTableRecords([$sppdNov])
        ->resetTableFilters()
        ->filterTable('employee_id', $employeeA->id)
        ->assertCanSeeTableRecords([$sppdNov])
        ->assertCanNotSeeTableRecords([$sppdDec])
        ->resetTableFilters()
        ->filterTable('destination_id', $destBandung->id)
        ->assertCanSeeTableRecords([$sppdDec])
        ->assertCanNotSeeTableRecords([$sppdNov])
        ->callAction('export_excel')
        ->assertFileDownloaded();

    $tempPath = sys_get_temp_dir().'/sppd-test-'.uniqid().'.xlsx';

    try {
        SppdExcelExporter::writeToPath(
            Sppd::query()->with('participants')->orderBy('id')->get(),
            $tempPath,
        );

        expect(is_file($tempPath))->toBeTrue();

        $reader = new Reader;
        $reader->open($tempPath);

        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $rows = [];
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            $sheets[$sheet->getName()] = $rows;
        }
        $reader->close();

        expect(array_keys($sheets))->toBe(['Rekap SPPD', 'Rincian per Pegawai'])
            ->and($sheets['Rekap SPPD'])->toHaveCount(4) // header + 2 records + total row
            ->and($sheets['Rekap SPPD'][3][1])->toBe('JUMLAH TOTAL')
            ->and($sheets['Rekap SPPD'][3][21])->toBe(850_000)
            ->and($sheets['Rincian per Pegawai'])->toHaveCount(4)
            ->and($sheets['Rincian per Pegawai'][3][23])->toBe(850_000);
    } finally {
        if (is_file($tempPath)) {
            @unlink($tempPath);
        }
    }
});

it('renders surat perintah with dasar, waktu, and hides arrival box when toggled off', function (): void {
    $user = User::factory()->create();

    $sppd = Sppd::factory()->create([
        'letter_number' => '8001/KPG.11.01/SMKN1CIBADAK',
        'basis_sender' => 'Kepala Cabang Dinas Pendidikan Wilayah V',
        'basis_number' => '005/88-Cadisdik.Wil.V',
        'basis_date' => '2026-11-08',
        'basis_subject' => 'Undangan Rapat Koordinasi',
        'event_time' => '08.30 WIB s.d. Selesai',
        'show_arrival_box' => false,
    ]);

    SppdParticipant::factory()->create([
        'sppd_id' => $sppd->id,
        'employee_name' => 'Iwan, S.Pd., M.Pd',
    ]);

    $this->actingAs($user)
        ->get(route('sppd.print', ['sppd' => $sppd, 'document' => 'surat-perintah']))
        ->assertOk()
        ->assertSee('Dasar')
        ->assertSee('Surat Kepala Cabang Dinas Pendidikan Wilayah V Nomor 005/88-Cadisdik.Wil.V tanggal 08 November 2026 perihal Undangan Rapat Koordinasi.')
        ->assertSee('08.30 WIB s.d. Selesai')
        ->assertDontSee('Pimpinan Perusahaan/Instansi,');
});

it('auto-calculates travel rate tiers, spj cost breakdown, and bulk participant addition in live editor', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    expect(TravelRate::dailyRateForDistance(0, true))->toBe(100_000)
        ->and(TravelRate::dailyRateForDistance(25))->toBe(200_000)
        ->and(TravelRate::dailyRateForDistance(88))->toBe(275_000)
        ->and(TravelRate::dailyRateForDistance(130))->toBe(350_000)
        ->and(TravelRate::dailyRateForDistance(155))->toBe(430_000);

    $rate = TravelRate::factory()->create([
        'destination_region' => 'Kota Bandung',
        'distance_km' => 155,
        'daily_rate' => 430_000,
        'max_fuel_liters' => 70,
    ]);

    $emp1 = Employee::factory()->create(['name' => 'Pegawai Satu', 'employment_status' => EmploymentStatus::Pns]);
    $emp2 = Employee::factory()->create(['name' => 'Pegawai Dua', 'employment_status' => EmploymentStatus::Pppk]);

    Livewire::test(SppdDocumentEditor::class)
        ->call('applyTravelRate', $rate->id)
        ->assertSet('travelRateId', $rate->id)
        ->assertSet('maxFuelLiters', 70)
        ->assertSet('destinationRegency', 'Kota Bandung')
        ->set('bulkEmployeeIds', [$emp1->id, $emp2->id])
        ->call('addBulkParticipants')
        ->assertCount('participants', 2)
        ->assertSet('participants.0.daily_rate', 430_000)
        ->assertSet('participants.1.daily_rate', 430_000);

    $sppd = Sppd::factory()->create();
    $participant = SppdParticipant::factory()->create([
        'sppd_id' => $sppd->id,
        'daily_rate' => 430_000,
        'daily_days' => 2,
        'pocket_money_rate' => 150_000,
        'pocket_money_days' => 2,
        'accommodation_rate' => 500_000,
        'accommodation_days' => 1,
        'bbm_cost' => 200_000,
        'toll_cost' => 120_000,
        'ticket_cost' => 0,
        'representation_cost' => 100_000,
    ]);

    expect($participant->daily_total)->toBe(860_000)
        ->and($participant->pocket_money_total)->toBe(300_000)
        ->and($participant->accommodation_total)->toBe(500_000)
        ->and($participant->transport_cost)->toBe(320_000)
        ->and($participant->total_cost)->toBe(2_080_000);
});

it('seeds smkn 1 cibadak master data idempotently', function (): void {
    $seeder = new SppdReferenceSeeder;
    $seeder->run();
    $firstEmployeeCount = Employee::query()->count();
    $firstRateCount = TravelRate::query()->count();

    $seeder->run();

    expect(TravelRate::query()->count())->toBe($firstRateCount)
        ->and($firstRateCount)->toBe(30)
        ->and(Employee::query()->count())->toBe($firstEmployeeCount)
        ->and($firstEmployeeCount)->toBeGreaterThanOrEqual(100)
        ->and(Employee::query()->where('employment_status', EmploymentStatus::Pns)->count())->toBeGreaterThan(20)
        ->and(Employee::query()->where('employment_status', EmploymentStatus::Pppk)->count())->toBeGreaterThan(30);
});

it('serves filament admin panel at root path and redirects /admin to /', function (): void {
    $this->get('/admin')->assertRedirect('/');
    $this->get('/')->assertRedirect('/login');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertSee('SPPD Sekolah');
});

it('generates sbu excel template and imports travel rates with upsert', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(ManageTravelRates::class)
        ->callAction('download_template')
        ->assertFileDownloaded();

    $tempPath = sys_get_temp_dir().'/sbu-import-test-'.uniqid().'.xlsx';

    try {
        TravelRateExcelService::writeTemplateToPath($tempPath);

        $firstImport = TravelRateExcelService::importFromPath($tempPath);
        expect($firstImport['created'])->toBe(3)
            ->and($firstImport['updated'])->toBe(0)
            ->and($firstImport['skipped'])->toBe(0);

        $secondImport = TravelRateExcelService::importFromPath($tempPath);
        expect($secondImport['created'])->toBe(0)
            ->and($secondImport['updated'])->toBe(3);

        $bandung = TravelRate::query()->where('destination_region', 'Kota Bandung')->first();
        expect($bandung)->not->toBeNull()
            ->and($bandung?->distance_km)->toBe(155)
            ->and($bandung?->daily_rate)->toBe(430_000)
            ->and($bandung?->max_fuel_liters)->toBe(70);
    } finally {
        if (is_file($tempPath)) {
            @unlink($tempPath);
        }
    }
});
