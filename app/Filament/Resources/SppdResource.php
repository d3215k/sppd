<?php

namespace App\Filament\Resources;

use App\Enums\SppdStatus;
use App\Filament\Resources\SppdResource\Pages\CreateSppd;
use App\Filament\Resources\SppdResource\Pages\EditSppd;
use App\Filament\Resources\SppdResource\Pages\ListSppds;
use App\Filament\Resources\SppdResource\Pages\ViewSppd;
use App\Models\BudgetAccount;
use App\Models\ClassificationCode;
use App\Models\Destination;
use App\Models\Employee;
use App\Models\SchoolSetting;
use App\Models\Sppd;
use App\Models\TravelRate;
use App\Support\SppdExcelExporter;
use App\Support\Terbilang;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use UnitEnum;

class SppdResource extends Resource
{
    protected static ?string $model = Sppd::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Perjalanan Dinas';

    protected static ?string $navigationLabel = 'SPPD';

    protected static ?string $modelLabel = 'SPPD';

    protected static ?string $pluralModelLabel = 'Data SPPD';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        $settings = SchoolSetting::current();

        return $schema
            ->components([
                Tabs::make('Formulir SPPD')
                    ->tabs([
                        Tab::make('1. Surat & Kegiatan')
                            ->schema([
                                Section::make('Penomoran & Tanggal')
                                    ->schema([
                                        Select::make('classification_code_id')
                                            ->label('Referensi Kode Klasifikasi')
                                            ->options(fn (): array => ClassificationCode::query()
                                                ->orderBy('code')
                                                ->get()
                                                ->mapWithKeys(static fn (ClassificationCode $item): array => [
                                                    $item->id => "{$item->code} — {$item->name}",
                                                ])
                                                ->all())
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->afterStateUpdated(function (?int $state, Get $get, Set $set) use ($settings): void {
                                                if (! $state) {
                                                    return;
                                                }

                                                $code = ClassificationCode::query()->find($state);

                                                if (! $code) {
                                                    return;
                                                }

                                                $set('classification_code', $code->code);
                                                $sequence = (string) ($get('sequence_number') ?? '');

                                                if (filled($sequence)) {
                                                    $set('letter_number', Sppd::composeLetterNumber($sequence, $code->code, $settings->school_code));
                                                }
                                            }),
                                        TextInput::make('classification_code')
                                            ->label('Kode Nomor (SPD)')
                                            ->required()
                                            ->default($settings->default_classification_code ?? 'HM.02.07')
                                            ->maxLength(50)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function (?string $state, Get $get, Set $set) use ($settings): void {
                                                $sequence = (string) ($get('sequence_number') ?? '');

                                                if (filled($sequence) && filled($state)) {
                                                    $set('letter_number', Sppd::composeLetterNumber($sequence, $state, $settings->school_code));
                                                }
                                            }),
                                        TextInput::make('sequence_number')
                                            ->label('Nomor Urut (SPD)')
                                            ->required()
                                            ->default(static fn (): string => Sppd::nextSequenceNumber())
                                            ->maxLength(30)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function (?string $state, Get $get, Set $set) use ($settings): void {
                                                $code = (string) ($get('classification_code') ?? '');

                                                if (filled($state) && filled($code)) {
                                                    $set('letter_number', Sppd::composeLetterNumber($state, $code, $settings->school_code));
                                                }
                                            }),
                                        TextInput::make('letter_number')
                                            ->label('Nomor Surat Perintah Lengkap')
                                            ->required()
                                            ->unique(ignoreRecord: true)
                                            ->default(static function () use ($settings): string {
                                                $sequence = Sppd::nextSequenceNumber();
                                                $code = $settings->default_classification_code ?? 'HM.02.07';

                                                return Sppd::composeLetterNumber($sequence, $code, $settings->school_code);
                                            })
                                            ->live(debounce: 400)
                                            ->maxLength(120),
                                        TextInput::make('sheet_number')
                                            ->label('Lembar Ke (Opsional)')
                                            ->live(debounce: 400)
                                            ->maxLength(20),
                                        Select::make('status')
                                            ->label('Status SPPD')
                                            ->options(SppdStatus::class)
                                            ->default(SppdStatus::Issued)
                                            ->required(),
                                        DatePicker::make('issued_date')
                                            ->label('Tanggal Surat (Dikeluarkan)')
                                            ->required()
                                            ->live()
                                            ->default(now()),
                                        TextInput::make('bku_date_label')
                                            ->label('Tanggal / Periode BKU (Hal 3)')
                                            ->placeholder('November 2026')
                                            ->default(static fn (): string => now()->settings(['locale' => 'id'])->translatedFormat('F Y'))
                                            ->live(debounce: 400)
                                            ->maxLength(60),
                                        TextInput::make('payment_date_label')
                                            ->label('Titimangsa Pembayaran (Hal 3 & 6)')
                                            ->placeholder('Kosongkan agar mengikuti Periode BKU')
                                            ->live(debounce: 400)
                                            ->maxLength(60),
                                    ])
                                    ->columns(2),

                                Section::make('Dasar Surat (Opsional — Undangan / Surat Masuk)')
                                    ->description('Isi jika Surat Perintah memiliki bagian "Dasar :" (misal surat undangan dari Cabang Dinas / Disdik / Instansi lain).')
                                    ->collapsed()
                                    ->schema([
                                        TextInput::make('basis_sender')
                                            ->label('Pengirim / Instansi Surat Dasar')
                                            ->placeholder('Kepala Cabang Dinas Pendidikan Wilayah V')
                                            ->live(debounce: 400)
                                            ->maxLength(200),
                                        TextInput::make('basis_number')
                                            ->label('Nomor Surat Dasar')
                                            ->placeholder('005/123-Cadisdik.Wil.V')
                                            ->live(debounce: 400)
                                            ->maxLength(120),
                                        DatePicker::make('basis_date')
                                            ->label('Tanggal Surat Dasar')
                                            ->live(),
                                        TextInput::make('basis_subject')
                                            ->label('Perihal Surat Dasar')
                                            ->placeholder('Undangan Rapat Koordinasi Kepala Sekolah')
                                            ->live(debounce: 400)
                                            ->maxLength(255),
                                    ])
                                    ->columns(2),

                                Section::make('Kegiatan, Tujuan & Jadwal')
                                    ->schema([
                                        TextInput::make('activity_name')
                                            ->label('Nama Kegiatan')
                                            ->required()
                                            ->maxLength(255)
                                            ->live(debounce: 400)
                                            ->placeholder('Pengantaran Siswa Praktik Kerja Lapangan (PKL)')
                                            ->columnSpanFull(),
                                        TextInput::make('academic_year')
                                            ->label('Tahun Pelajaran (Opsional)')
                                            ->default($settings->default_academic_year)
                                            ->live(debounce: 400)
                                            ->placeholder('2026/2027')
                                            ->maxLength(30),
                                        TextInput::make('transport_mode')
                                            ->label('Alat Angkutan / Transportasi (SPD 5)')
                                            ->required()
                                            ->default($settings->default_transport_mode)
                                            ->live(debounce: 400)
                                            ->maxLength(100),
                                        Textarea::make('purpose_override')
                                            ->label('Kustom Maksud Perjalanan (Opsional)')
                                            ->rows(2)
                                            ->live(debounce: 400)
                                            ->helperText('Kosongkan agar sistem merangkai otomatis dari Nama Kegiatan & Tahun Pelajaran.')
                                            ->columnSpanFull(),
                                        Select::make('destination_id')
                                            ->label('Pilih Instansi / Tujuan dari Referensi')
                                            ->options(fn (): array => Destination::query()
                                                ->orderBy('name')
                                                ->get()
                                                ->mapWithKeys(static fn (Destination $item): array => [
                                                    $item->id => "{$item->name} ({$item->city})",
                                                ])
                                                ->all())
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->afterStateUpdated(function (?int $state, Set $set): void {
                                                if (! $state) {
                                                    return;
                                                }

                                                $destination = Destination::query()->with('travelRate')->find($state);

                                                if (! $destination) {
                                                    return;
                                                }

                                                $set('destination_name', $destination->name);
                                                $set('destination_address', $destination->address);
                                                $set('destination_city', $destination->city);
                                                $set('destination_regency', $destination->regency ?? $destination->city);

                                                if ($destination->travel_rate_id !== null) {
                                                    $set('travel_rate_id', $destination->travel_rate_id);
                                                }
                                            }),
                                        Select::make('travel_rate_id')
                                            ->label('Tarif Wilayah (Auto Uang Harian & Max BBM)')
                                            ->options(fn (): array => TravelRate::query()
                                                ->orderBy('distance_km')
                                                ->get()
                                                ->mapWithKeys(static fn (TravelRate $rate): array => [
                                                    $rate->id => $rate->formattedOptionLabel(),
                                                ])
                                                ->all())
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->helperText(static function (Get $get): ?string {
                                                $rateId = $get('travel_rate_id');

                                                if (! is_numeric($rateId)) {
                                                    return null;
                                                }

                                                $rate = TravelRate::query()->find((int) $rateId);

                                                if (! $rate) {
                                                    return null;
                                                }

                                                $bbmText = $rate->max_fuel_liters > 0
                                                    ? "Plafon Max BBM: {$rate->max_fuel_liters} Liter"
                                                    : 'Perjalanan dalam daerah';

                                                return "Jarak {$rate->distance_km} KM • Standar Uang Harian: Rp".number_format($rate->daily_rate, 0, ',', '.')."/hari • {$bbmText}";
                                            })
                                            ->afterStateUpdated(static function (?int $state, Get $get, Set $set): void {
                                                if (! $state) {
                                                    return;
                                                }

                                                $rate = TravelRate::query()->find($state);

                                                if (! $rate) {
                                                    return;
                                                }

                                                $set('destination_regency', $rate->destination_region);

                                                $participants = $get('participants');

                                                if (! is_array($participants)) {
                                                    return;
                                                }

                                                foreach ($participants as $key => $row) {
                                                    if (! is_array($row)) {
                                                        continue;
                                                    }

                                                    if ((int) ($row['daily_rate'] ?? 0) === 0) {
                                                        $participants[$key]['daily_rate'] = $rate->daily_rate;
                                                        $days = max(0, (int) ($row['daily_days'] ?? 1));
                                                        $participants[$key]['daily_total'] = $rate->daily_rate * $days;
                                                        $participants[$key]['total_cost'] = self::calculateRowTotal($participants[$key]);
                                                    }
                                                }

                                                $set('participants', $participants);
                                            }),
                                        TextInput::make('departure_place')
                                            ->label('Tempat Berangkat (SPD 6a)')
                                            ->required()
                                            ->default($settings->district)
                                            ->live(debounce: 400)
                                            ->maxLength(100),
                                        TextInput::make('destination_name')
                                            ->label('Nama Perusahaan / Instansi Tujuan')
                                            ->required()
                                            ->live(debounce: 400)
                                            ->maxLength(200)
                                            ->placeholder('PT Pramana Pangan Utama'),
                                        TextInput::make('destination_city')
                                            ->label('Kota Tujuan Singkat (SPD 6b)')
                                            ->required()
                                            ->live(debounce: 400)
                                            ->maxLength(100)
                                            ->placeholder('Bogor'),
                                        TextInput::make('destination_regency')
                                            ->label('Kabupaten / Kota Lengkap (Rincian & Kwitansi)')
                                            ->live(debounce: 400)
                                            ->maxLength(100)
                                            ->placeholder('Kabupaten Bogor'),
                                        Textarea::make('destination_address')
                                            ->label('Alamat Tujuan Lengkap')
                                            ->rows(2)
                                            ->live(debounce: 400)
                                            ->placeholder('Jl Agatis Lingkar Kampus IPB Dramaga Bogor (Kampus Darmaga)')
                                            ->columnSpanFull(),
                                        DatePicker::make('departure_date')
                                            ->label('Tanggal Berangkat')
                                            ->required()
                                            ->default(now())
                                            ->live()
                                            ->afterStateUpdated(static function (?string $state, Get $get, Set $set): void {
                                                $returnDate = $get('return_date');

                                                if (blank($state)) {
                                                    return;
                                                }

                                                if (blank($returnDate) || Carbon::parse((string) $returnDate)->lt(Carbon::parse($state))) {
                                                    $set('return_date', $state);
                                                    $set('duration_days', 1);

                                                    return;
                                                }

                                                $days = (int) Carbon::parse($state)->diffInDays(Carbon::parse((string) $returnDate)) + 1;
                                                $set('duration_days', max(1, $days));
                                            }),
                                        DatePicker::make('return_date')
                                            ->label('Tanggal Harus Kembali')
                                            ->required()
                                            ->default(now())
                                            ->minDate(static fn (Get $get): ?string => is_string($get('departure_date')) ? $get('departure_date') : null)
                                            ->live()
                                            ->afterStateUpdated(static function (?string $state, Get $get, Set $set): void {
                                                $departureDate = $get('departure_date');

                                                if (blank($state) || blank($departureDate)) {
                                                    return;
                                                }

                                                $days = (int) Carbon::parse((string) $departureDate)->diffInDays(Carbon::parse($state), false) + 1;
                                                $set('duration_days', max(1, $days));
                                            }),
                                        TextInput::make('duration_days')
                                            ->label('Lama Perjalanan (Hari)')
                                            ->numeric()
                                            ->minValue(1)
                                            ->default(1)
                                            ->live(debounce: 400)
                                            ->required(),
                                        TextInput::make('event_time')
                                            ->label('Waktu Pelaksanaan (Opsional — Hal 1)')
                                            ->placeholder('08.00 WIB s.d. Selesai')
                                            ->live(debounce: 400)
                                            ->maxLength(100),
                                        Toggle::make('show_arrival_box')
                                            ->label('Tampilkan Kotak "Tiba di" di Surat Perintah (Hal 1)')
                                            ->default(true)
                                            ->inline(false)
                                            ->live()
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                            ]),

                        Tab::make('2. Pegawai & Rincian Biaya')
                            ->schema([
                                Repeater::make('participants')
                                    ->label('Pegawai yang Diperintahkan')
                                    ->relationship()
                                    ->orderColumn('sort_order')
                                    ->minItems(1)
                                    ->defaultItems(1)
                                    ->live()
                                    ->collapsible()
                                    ->hintAction(
                                        Action::make('bulk_add_participants')
                                            ->label('Tambah Banyak Pegawai')
                                            ->icon(Heroicon::OutlinedUserPlus)
                                            ->color('primary')
                                            ->form([
                                                Select::make('employee_ids')
                                                    ->label('Pilih Pegawai (bisa pilih banyak sekaligus)')
                                                    ->options(fn (): array => Employee::query()
                                                        ->where('is_active', true)
                                                        ->orderBy('name')
                                                        ->get()
                                                        ->mapWithKeys(static fn (Employee $item): array => [
                                                            $item->id => filled($item->nip) ? "{$item->name} ({$item->nip})" : $item->name,
                                                        ])
                                                        ->all())
                                                    ->multiple()
                                                    ->searchable()
                                                    ->preload()
                                                    ->required(),
                                            ])
                                            ->action(static function (array $data, Get $get, Set $set): void {
                                                $employeeIds = is_array($data['employee_ids'] ?? null) ? $data['employee_ids'] : [];

                                                if ($employeeIds === []) {
                                                    return;
                                                }

                                                $existing = is_array($get('participants')) ? $get('participants') : [];
                                                $existingEmployeeIds = [];

                                                foreach ($existing as $key => $row) {
                                                    if (! is_array($row)) {
                                                        continue;
                                                    }

                                                    if (blank($row['employee_name'] ?? null) && blank($row['employee_id'] ?? null)) {
                                                        unset($existing[$key]);

                                                        continue;
                                                    }

                                                    if (is_numeric($row['employee_id'] ?? null)) {
                                                        $existingEmployeeIds[] = (int) $row['employee_id'];
                                                    }
                                                }

                                                $days = max(1, (int) ($get('duration_days') ?? 1));
                                                $defaultRate = self::resolveDefaultDailyRate($get('travel_rate_id'), $get('destination_id'));
                                                $employees = Employee::query()->whereIn('id', $employeeIds)->orderBy('name')->get();

                                                foreach ($employees as $employee) {
                                                    if (in_array($employee->id, $existingEmployeeIds, true)) {
                                                        continue;
                                                    }

                                                    $isFirst = $existing === [];
                                                    $dailyTotal = $defaultRate * $days;

                                                    $existing[(string) str()->uuid()] = [
                                                        'employee_id' => $employee->id,
                                                        'is_coordinator' => $isFirst,
                                                        'employee_name' => $employee->name,
                                                        'employee_nip' => $employee->nip,
                                                        'employee_rank_grade' => $employee->rank_grade,
                                                        'employee_position' => $employee->position,
                                                        'travel_cost_level' => $employee->travel_cost_level,
                                                        'daily_rate' => $defaultRate,
                                                        'daily_days' => $days,
                                                        'daily_total' => $dailyTotal,
                                                        'pocket_money_rate' => 0,
                                                        'pocket_money_days' => 0,
                                                        'pocket_money_total' => 0,
                                                        'accommodation_rate' => 0,
                                                        'accommodation_days' => 0,
                                                        'accommodation_total' => 0,
                                                        'hotel_name' => null,
                                                        'transport_cost' => 0,
                                                        'bbm_cost' => 0,
                                                        'toll_cost' => 0,
                                                        'ticket_cost' => 0,
                                                        'airline_name' => null,
                                                        'booking_code' => null,
                                                        'ticket_number' => null,
                                                        'representation_cost' => 0,
                                                        'total_cost' => $dailyTotal,
                                                    ];
                                                }

                                                $set('participants', $existing);
                                            }),
                                    )
                                    ->itemLabel(static fn (array $state): string => filled($state['employee_name'] ?? null)
                                        ? (string) $state['employee_name'].' — Rp'.number_format((int) ($state['total_cost'] ?? 0), 0, ',', '.')
                                        : 'Pegawai Baru')
                                    ->schema([
                                        Select::make('employee_id')
                                            ->label('Pilih dari Master Pegawai')
                                            ->options(fn (): array => Employee::query()
                                                ->where('is_active', true)
                                                ->orderBy('name')
                                                ->get()
                                                ->mapWithKeys(static fn (Employee $item): array => [
                                                    $item->id => filled($item->nip) ? "{$item->name} ({$item->nip})" : $item->name,
                                                ])
                                                ->all())
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->afterStateUpdated(static function (?int $state, Get $get, Set $set): void {
                                                if (! $state) {
                                                    return;
                                                }

                                                $employee = Employee::query()->find($state);

                                                if (! $employee) {
                                                    return;
                                                }

                                                $set('employee_name', $employee->name);
                                                $set('employee_nip', $employee->nip);
                                                $set('employee_rank_grade', $employee->rank_grade);
                                                $set('employee_position', $employee->position);
                                                $set('travel_cost_level', $employee->travel_cost_level);

                                                $days = max(1, (int) ($get('../../duration_days') ?? 1));
                                                $set('daily_days', $days);

                                                if ((int) ($get('daily_rate') ?? 0) === 0) {
                                                    $resolvedRate = self::resolveDefaultDailyRate($get('../../travel_rate_id'), $get('../../destination_id'));

                                                    if ($resolvedRate > 0) {
                                                        $set('daily_rate', $resolvedRate);
                                                    }
                                                }

                                                self::recalculateParticipantRow($get, $set);
                                            })
                                            ->columnSpan(2),
                                        Toggle::make('is_coordinator')
                                            ->label('Koordinator / Penerima (Hal 3, 5, 6)')
                                            ->inline(false)
                                            ->live()
                                            ->default(false),

                                        TextInput::make('employee_name')
                                            ->label('Nama Lengkap & Gelar')
                                            ->required()
                                            ->live(debounce: 400)
                                            ->maxLength(150),
                                        TextInput::make('employee_nip')
                                            ->label('NIP / NUPTK')
                                            ->live(debounce: 400)
                                            ->maxLength(50),
                                        TextInput::make('employee_rank_grade')
                                            ->label('Pangkat / Gol.')
                                            ->placeholder('Penata, III/d')
                                            ->live(debounce: 400)
                                            ->maxLength(100),
                                        TextInput::make('employee_position')
                                            ->label('Jabatan')
                                            ->placeholder('Guru Ahli Muda')
                                            ->live(debounce: 400)
                                            ->maxLength(150),
                                        TextInput::make('travel_cost_level')
                                            ->label('Tingkat Biaya SPD (3c)')
                                            ->live(debounce: 400)
                                            ->maxLength(50),

                                        TextInput::make('daily_rate')
                                            ->label('Tarif Uang Harian')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->minValue(0)
                                            ->default(0)
                                            ->live(debounce: 400)
                                            ->afterStateUpdated(static fn (Get $get, Set $set) => self::recalculateParticipantRow($get, $set)),
                                        TextInput::make('daily_days')
                                            ->label('Hari (Uang Harian)')
                                            ->numeric()
                                            ->minValue(0)
                                            ->default(1)
                                            ->live(debounce: 400)
                                            ->afterStateUpdated(static fn (Get $get, Set $set) => self::recalculateParticipantRow($get, $set)),
                                        TextInput::make('daily_total')
                                            ->label('Jumlah Uang Harian')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->default(0)
                                            ->readOnly(),

                                        TextInput::make('accommodation_rate')
                                            ->label('Tarif Penginapan / Uang Saku')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->minValue(0)
                                            ->default(0)
                                            ->live(debounce: 400)
                                            ->afterStateUpdated(static fn (Get $get, Set $set) => self::recalculateParticipantRow($get, $set)),
                                        TextInput::make('accommodation_days')
                                            ->label('Hari (Penginapan)')
                                            ->numeric()
                                            ->minValue(0)
                                            ->default(0)
                                            ->live(debounce: 400)
                                            ->afterStateUpdated(static fn (Get $get, Set $set) => self::recalculateParticipantRow($get, $set)),
                                        TextInput::make('accommodation_total')
                                            ->label('Jumlah Penginapan')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->default(0)
                                            ->readOnly(),

                                        TextInput::make('transport_cost')
                                            ->label('Transportasi Total (BBM / Tol / Tiket)')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->minValue(0)
                                            ->default(0)
                                            ->live(debounce: 400)
                                            ->afterStateUpdated(static fn (Get $get, Set $set) => self::recalculateParticipantRow($get, $set)),
                                        TextInput::make('total_cost')
                                            ->label('Total per Pegawai')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->default(0)
                                            ->readOnly(),

                                        Section::make('Rincian SPJ Lanjutan (Opsional — Uang Saku, Hotel, BBM, Tol, Tiket, Representatif)')
                                            ->collapsed()
                                            ->schema([
                                                TextInput::make('pocket_money_rate')
                                                    ->label('Tarif Uang Saku / Hari')
                                                    ->numeric()
                                                    ->prefix('Rp')
                                                    ->minValue(0)
                                                    ->default(0)
                                                    ->live(debounce: 400)
                                                    ->afterStateUpdated(static fn (Get $get, Set $set) => self::recalculateParticipantRow($get, $set)),
                                                TextInput::make('pocket_money_days')
                                                    ->label('Hari (Uang Saku)')
                                                    ->numeric()
                                                    ->minValue(0)
                                                    ->default(0)
                                                    ->live(debounce: 400)
                                                    ->afterStateUpdated(static fn (Get $get, Set $set) => self::recalculateParticipantRow($get, $set)),
                                                TextInput::make('pocket_money_total')
                                                    ->label('Jumlah Uang Saku')
                                                    ->numeric()
                                                    ->prefix('Rp')
                                                    ->default(0)
                                                    ->readOnly(),
                                                TextInput::make('hotel_name')
                                                    ->label('Nama Hotel / Penginapan')
                                                    ->maxLength(150),
                                                TextInput::make('bbm_cost')
                                                    ->label('Biaya BBM')
                                                    ->numeric()
                                                    ->prefix('Rp')
                                                    ->minValue(0)
                                                    ->default(0)
                                                    ->live(debounce: 400)
                                                    ->afterStateUpdated(static fn (Get $get, Set $set) => self::recalculateParticipantRow($get, $set)),
                                                TextInput::make('toll_cost')
                                                    ->label('Biaya Tol')
                                                    ->numeric()
                                                    ->prefix('Rp')
                                                    ->minValue(0)
                                                    ->default(0)
                                                    ->live(debounce: 400)
                                                    ->afterStateUpdated(static fn (Get $get, Set $set) => self::recalculateParticipantRow($get, $set)),
                                                TextInput::make('ticket_cost')
                                                    ->label('Biaya Tiket / Travel / Pesawat')
                                                    ->numeric()
                                                    ->prefix('Rp')
                                                    ->minValue(0)
                                                    ->default(0)
                                                    ->live(debounce: 400)
                                                    ->afterStateUpdated(static fn (Get $get, Set $set) => self::recalculateParticipantRow($get, $set)),
                                                TextInput::make('representation_cost')
                                                    ->label('Uang Representatif')
                                                    ->numeric()
                                                    ->prefix('Rp')
                                                    ->minValue(0)
                                                    ->default(0)
                                                    ->live(debounce: 400)
                                                    ->afterStateUpdated(static fn (Get $get, Set $set) => self::recalculateParticipantRow($get, $set)),
                                                TextInput::make('airline_name')
                                                    ->label('Maskapai / Travel')
                                                    ->maxLength(120),
                                                TextInput::make('booking_code')
                                                    ->label('Kode Booking')
                                                    ->maxLength(60),
                                                TextInput::make('ticket_number')
                                                    ->label('Nomor Tiket')
                                                    ->maxLength(80),
                                            ])
                                            ->columns(2)
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),

                                Section::make('Ringkasan Biaya & Perhitungan SPPD Rampung')
                                    ->schema([
                                        Placeholder::make('computed_summary')
                                            ->label('Total Biaya Keseluruhan & Terbilang')
                                            ->content(static function (Get $get): string {
                                                $participants = $get('participants');
                                                $total = 0;

                                                if (is_array($participants)) {
                                                    foreach ($participants as $row) {
                                                        if (! is_array($row)) {
                                                            continue;
                                                        }

                                                        $total += self::calculateRowTotal($row);
                                                    }
                                                }

                                                return 'Rp'.number_format($total, 0, ',', '.').' — '.Terbilang::rupiah($total);
                                            })
                                            ->columnSpanFull(),
                                        TextInput::make('initial_paid_amount')
                                            ->label('Yang Telah Dibayar Semula (Hal 4 Rampung)')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->minValue(0)
                                            ->live(debounce: 400)
                                            ->helperText('Biarkan kosong jika dibayar penuh sesuai Jumlah Total (Sisa Kurang/Lebih tampil Rp.-).'),
                                        TextInput::make('daily_allowance_note')
                                            ->label('Keterangan Uang Harian (Hal 3)')
                                            ->default('Terlampir')
                                            ->live(debounce: 400)
                                            ->maxLength(100),
                                        TextInput::make('accommodation_note')
                                            ->label('Keterangan Penginapan (Hal 3)')
                                            ->live(debounce: 400)
                                            ->maxLength(100),
                                        TextInput::make('transport_note')
                                            ->label('Keterangan Transportasi (Hal 3)')
                                            ->live(debounce: 400)
                                            ->maxLength(100),
                                    ])
                                    ->columns(2),
                            ]),

                        Tab::make('3. Anggaran, Visum & Penandatangan')
                            ->schema([
                                Section::make('Pembebanan Anggaran & Catatan SPD')
                                    ->schema([
                                        Select::make('budget_account_id')
                                            ->label('Pilih Mata Anggaran dari Referensi')
                                            ->options(fn (): array => BudgetAccount::query()
                                                ->orderBy('account_code')
                                                ->get()
                                                ->mapWithKeys(static fn (BudgetAccount $item): array => [
                                                    $item->id => "{$item->account_code} — {$item->name} ({$item->agency})",
                                                ])
                                                ->all())
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->afterStateUpdated(static function (?int $state, Set $set): void {
                                                if (! $state) {
                                                    return;
                                                }

                                                $account = BudgetAccount::query()->find($state);

                                                if (! $account) {
                                                    return;
                                                }

                                                $set('budget_agency', $account->agency);
                                                $set('budget_account', $account->account_code);
                                            })
                                            ->columnSpanFull(),
                                        TextInput::make('budget_agency')
                                            ->label('a. Instansi (SPD Baris 8a)')
                                            ->default($settings->default_budget_agency)
                                            ->live(debounce: 400)
                                            ->maxLength(150),
                                        TextInput::make('budget_account')
                                            ->label('b. Akun / Mata Anggaran (SPD Baris 8b)')
                                            ->default($settings->default_budget_account)
                                            ->live(debounce: 400)
                                            ->maxLength(100),
                                        Textarea::make('other_notes')
                                            ->label('Keterangan Lain-lain (SPD Baris 9)')
                                            ->live(debounce: 400)
                                            ->rows(2),
                                        Textarea::make('result_notes')
                                            ->label('Catatan Lain-lain / Hasil Kegiatan (SPD Belakang Blok V)')
                                            ->live(debounce: 400)
                                            ->rows(2),
                                    ])
                                    ->columns(2),

                                Section::make('Visum Transit Tambahan (Opsional — Multi-Tujuan)')
                                    ->description('Blok I dan Blok II kiri terisi otomatis dari Tujuan Utama. Isi bagian ini hanya jika perjalanan dinas singgah ke lokasi ke-2 atau ke-3.')
                                    ->collapsed()
                                    ->schema([
                                        Repeater::make('transit_stops')
                                            ->label('Lokasi Singgah Tambahan')
                                            ->maxItems(2)
                                            ->defaultItems(0)
                                            ->live()
                                            ->schema([
                                                TextInput::make('location')
                                                    ->label('Nama Instansi / Lokasi Singgah')
                                                    ->required()
                                                    ->live(debounce: 400)
                                                    ->maxLength(200),
                                                DatePicker::make('arrival_date')
                                                    ->label('Tanggal Tiba')
                                                    ->live(),
                                                DatePicker::make('departure_date')
                                                    ->label('Tanggal Berangkat')
                                                    ->live(),
                                            ])
                                            ->columns(3),
                                    ]),

                                Section::make('Pejabat Penandatangan (Snapshot Surat Ini)')
                                    ->description('Terisi otomatis dari Pengaturan SPPD. Ubah di sini jika surat ini ditandatangani pejabat berbeda (misal Plt.).')
                                    ->collapsed()
                                    ->schema([
                                        TextInput::make('signer_snapshot.principal_title')
                                            ->label('Jabatan Singkat Kepsek (Hal 1 & 2)')
                                            ->live(debounce: 400)
                                            ->default($settings->principal_title),
                                        TextInput::make('signer_snapshot.principal_full_title')
                                            ->label('Jabatan Lengkap Kepsek (Hal 4 & 5)')
                                            ->live(debounce: 400)
                                            ->default($settings->principal_full_title),
                                        TextInput::make('signer_snapshot.pa_kpa_title')
                                            ->label('Label PA / KPA (Baris 1 SPD)')
                                            ->live(debounce: 400)
                                            ->default($settings->pa_kpa_title),
                                        TextInput::make('signer_snapshot.principal_name')
                                            ->label('Nama Kepala Sekolah')
                                            ->live(debounce: 400)
                                            ->default($settings->principal_name),
                                        TextInput::make('signer_snapshot.principal_rank')
                                            ->label('Pangkat Kepala Sekolah')
                                            ->live(debounce: 400)
                                            ->default($settings->principal_rank),
                                        TextInput::make('signer_snapshot.principal_nip')
                                            ->label('NIP Kepala Sekolah')
                                            ->live(debounce: 400)
                                            ->default($settings->principal_nip),
                                        TextInput::make('signer_snapshot.treasurer_title')
                                            ->label('Jabatan Bendahara')
                                            ->live(debounce: 400)
                                            ->default($settings->treasurer_title),
                                        TextInput::make('signer_snapshot.treasurer_name')
                                            ->label('Nama Bendahara')
                                            ->live(debounce: 400)
                                            ->default($settings->treasurer_name),
                                        TextInput::make('signer_snapshot.treasurer_nip')
                                            ->label('NIP Bendahara')
                                            ->live(debounce: 400)
                                            ->default($settings->treasurer_nip),
                                    ])
                                    ->columns(2),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('participants'))
            ->columns([
                TextColumn::make('letter_number')
                    ->label('Nomor Surat')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),
                TextColumn::make('activity_name')
                    ->label('Kegiatan')
                    ->searchable()
                    ->limit(40)
                    ->tooltip(static fn (Sppd $record): string => $record->activity_name),
                TextColumn::make('destination_name')
                    ->label('Tujuan')
                    ->description(static fn (Sppd $record): string => $record->destination_city)
                    ->searchable(),
                TextColumn::make('departure_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->description(static fn (Sppd $record): string => $record->duration_days.' hari')
                    ->sortable(),
                TextColumn::make('participants_summary')
                    ->label('Pegawai')
                    ->state(static function (Sppd $record): string {
                        $coordinator = $record->coordinator;
                        $first = $coordinator !== null ? $coordinator->employee_name : '-';
                        $count = $record->participants->count();

                        return $count > 1 ? "{$first} (+".($count - 1).' lainnya)' : $first;
                    }),
                TextColumn::make('grand_total')
                    ->label('Total Biaya')
                    ->state(static fn (Sppd $record): int => $record->grand_total)
                    ->formatStateUsing(static fn (int $state): string => 'Rp'.number_format($state, 0, ',', '.')),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->defaultSort('issued_date', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status SPPD')
                    ->options(SppdStatus::class),
                Filter::make('departure_period')
                    ->label('Periode Bulan / Tahun')
                    ->schema([
                        Select::make('month')
                            ->label('Bulan Berangkat')
                            ->options([
                                '1' => 'Januari',
                                '2' => 'Februari',
                                '3' => 'Maret',
                                '4' => 'April',
                                '5' => 'Mei',
                                '6' => 'Juni',
                                '7' => 'Juli',
                                '8' => 'Agustus',
                                '9' => 'September',
                                '10' => 'Oktober',
                                '11' => 'November',
                                '12' => 'Desember',
                            ]),
                        Select::make('year')
                            ->label('Tahun Berangkat')
                            ->options(static function (): array {
                                $currentYear = (int) now()->year;
                                $years = range($currentYear + 1, $currentYear - 4);

                                return array_combine(
                                    array_map('strval', $years),
                                    array_map('strval', $years),
                                );
                            }),
                    ])
                    ->columns(2)
                    ->query(static function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                filled($data['month'] ?? null),
                                static fn (Builder $q): Builder => $q->whereMonth('departure_date', (int) $data['month']),
                            )
                            ->when(
                                filled($data['year'] ?? null),
                                static fn (Builder $q): Builder => $q->whereYear('departure_date', (int) $data['year']),
                            );
                    })
                    ->indicateUsing(static function (array $data): array {
                        $indicators = [];
                        $months = [
                            '1' => 'Januari', '2' => 'Februari', '3' => 'Maret',
                            '4' => 'April', '5' => 'Mei', '6' => 'Juni',
                            '7' => 'Juli', '8' => 'Agustus', '9' => 'September',
                            '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
                        ];

                        if (filled($data['month'] ?? null)) {
                            $monthKey = (string) $data['month'];
                            $indicators[] = Indicator::make('Bulan: '.($months[$monthKey] ?? $monthKey))
                                ->removeField('month');
                        }

                        if (filled($data['year'] ?? null)) {
                            $indicators[] = Indicator::make('Tahun: '.(string) $data['year'])
                                ->removeField('year');
                        }

                        return $indicators;
                    }),
                Filter::make('departure_date_range')
                    ->label('Rentang Tanggal Berangkat')
                    ->schema([
                        DatePicker::make('from')
                            ->label('Dari Tanggal'),
                        DatePicker::make('until')
                            ->label('Sampai Tanggal'),
                    ])
                    ->columns(2)
                    ->query(static function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                filled($data['from'] ?? null),
                                static fn (Builder $q): Builder => $q->whereDate('departure_date', '>=', (string) $data['from']),
                            )
                            ->when(
                                filled($data['until'] ?? null),
                                static fn (Builder $q): Builder => $q->whereDate('departure_date', '<=', (string) $data['until']),
                            );
                    })
                    ->indicateUsing(static function (array $data): array {
                        $indicators = [];

                        if (filled($data['from'] ?? null)) {
                            $indicators[] = Indicator::make('Dari: '.Carbon::parse((string) $data['from'])->format('d/m/Y'))
                                ->removeField('from');
                        }

                        if (filled($data['until'] ?? null)) {
                            $indicators[] = Indicator::make('Sampai: '.Carbon::parse((string) $data['until'])->format('d/m/Y'))
                                ->removeField('until');
                        }

                        return $indicators;
                    }),
                SelectFilter::make('employee_id')
                    ->label('Pegawai')
                    ->options(static fn (): array => Employee::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload()
                    ->query(static function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereHas(
                            'participants',
                            static fn (Builder $q): Builder => $q->where('employee_id', $data['value']),
                        );
                    }),
                SelectFilter::make('destination_id')
                    ->label('Instansi / Tujuan')
                    ->relationship('destination', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('classification_code_id')
                    ->label('Kode Klasifikasi')
                    ->relationship('classificationCode', 'code')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('academic_year')
                    ->label('Tahun Pelajaran')
                    ->options(static fn (): array => Sppd::query()
                        ->whereNotNull('academic_year')
                        ->where('academic_year', '!=', '')
                        ->distinct()
                        ->orderByDesc('academic_year')
                        ->pluck('academic_year', 'academic_year')
                        ->all()),
                SelectFilter::make('budget_account_id')
                    ->label('Mata Anggaran')
                    ->relationship('budgetAccount', 'account_code')
                    ->searchable()
                    ->preload(),
            ])
            ->filtersFormColumns(2)
            ->recordActions([
                self::makePrintActionGroup(),
                ViewAction::make(),
                EditAction::make(),
                Action::make('duplicate')
                    ->label('Duplikasi')
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->action(static function (Sppd $record): void {
                        $settings = SchoolSetting::current();
                        $nextSequence = Sppd::nextSequenceNumber();

                        $copy = $record->replicate(['letter_number', 'sequence_number', 'status', 'created_by']);
                        $copy->sequence_number = $nextSequence;
                        $copy->letter_number = Sppd::composeLetterNumber($nextSequence, $record->classification_code, $settings->school_code);
                        $copy->status = SppdStatus::Draft;
                        $userId = auth()->id();
                        $copy->created_by = is_int($userId) ? $userId : null;
                        $copy->save();

                        foreach ($record->participants as $participant) {
                            $participantCopy = $participant->replicate(['sppd_id']);
                            $participantCopy->sppd_id = $copy->id;
                            $participantCopy->save();
                        }

                        Notification::make()
                            ->title('SPPD berhasil diduplikasi')
                            ->body("Nomor baru: {$copy->letter_number}")
                            ->success()
                            ->send();
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('export_selected_excel')
                        ->label('Export Excel Terpilih (.xlsx)')
                        ->icon(Heroicon::OutlinedTableCells)
                        ->color('success')
                        ->action(static function (EloquentCollection $records): BinaryFileResponse {
                            /** @var EloquentCollection<int, Sppd> $sppds */
                            $sppds = $records;

                            return SppdExcelExporter::download($sppds);
                        }),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function makePrintActionGroup(): ActionGroup
    {
        return ActionGroup::make([
            Action::make('print_all')
                ->label('Cetak Paket Lengkap (6 Halaman)')
                ->icon(Heroicon::OutlinedPrinter)
                ->url(static fn (Sppd $record): string => route('sppd.print', ['sppd' => $record, 'document' => 'all']))
                ->openUrlInNewTab(),
            Action::make('print_surat_perintah')
                ->label('Hal 1: Surat Perintah')
                ->url(static fn (Sppd $record): string => route('sppd.print', ['sppd' => $record, 'document' => 'surat-perintah']))
                ->openUrlInNewTab(),
            Action::make('print_spd')
                ->label('Hal 2: SPD (Landscape)')
                ->url(static fn (Sppd $record): string => route('sppd.print', ['sppd' => $record, 'document' => 'spd']))
                ->openUrlInNewTab(),
            Action::make('print_rincian_biaya')
                ->label('Hal 3: Rincian Biaya')
                ->url(static fn (Sppd $record): string => route('sppd.print', ['sppd' => $record, 'document' => 'rincian-biaya']))
                ->openUrlInNewTab(),
            Action::make('print_rampung')
                ->label('Hal 4: Perhitungan SPPD Rampung')
                ->url(static fn (Sppd $record): string => route('sppd.print', ['sppd' => $record, 'document' => 'rampung']))
                ->openUrlInNewTab(),
            Action::make('print_kwitansi')
                ->label('Hal 5: Kwitansi')
                ->url(static fn (Sppd $record): string => route('sppd.print', ['sppd' => $record, 'document' => 'kwitansi']))
                ->openUrlInNewTab(),
            Action::make('print_daftar_pembayaran')
                ->label('Hal 6: Daftar Pembayaran Uang Harian')
                ->url(static fn (Sppd $record): string => route('sppd.print', ['sppd' => $record, 'document' => 'daftar-pembayaran']))
                ->openUrlInNewTab(),
        ])
            ->label('Cetak')
            ->icon(Heroicon::OutlinedPrinter)
            ->color('success')
            ->button();
    }

    protected static function recalculateParticipantRow(Get $get, Set $set): void
    {
        $dailyRate = max(0, (int) ($get('daily_rate') ?? 0));
        $dailyDays = max(0, (int) ($get('daily_days') ?? 0));
        $dailyTotal = $dailyRate * $dailyDays;

        $pocketMoneyRate = max(0, (int) ($get('pocket_money_rate') ?? 0));
        $pocketMoneyDays = max(0, (int) ($get('pocket_money_days') ?? 0));
        $pocketMoneyTotal = $pocketMoneyRate * $pocketMoneyDays;

        $accommodationRate = max(0, (int) ($get('accommodation_rate') ?? 0));
        $accommodationDays = max(0, (int) ($get('accommodation_days') ?? 0));
        $accommodationTotal = $accommodationRate * $accommodationDays;

        $bbmCost = max(0, (int) ($get('bbm_cost') ?? 0));
        $tollCost = max(0, (int) ($get('toll_cost') ?? 0));
        $ticketCost = max(0, (int) ($get('ticket_cost') ?? 0));
        $transportBreakdown = $bbmCost + $tollCost + $ticketCost;
        $transportCost = $transportBreakdown > 0
            ? $transportBreakdown
            : max(0, (int) ($get('transport_cost') ?? 0));

        $representationCost = max(0, (int) ($get('representation_cost') ?? 0));

        $set('daily_total', $dailyTotal);
        $set('pocket_money_total', $pocketMoneyTotal);
        $set('accommodation_total', $accommodationTotal);

        if ($transportBreakdown > 0) {
            $set('transport_cost', $transportCost);
        }

        $set('total_cost', $dailyTotal + $pocketMoneyTotal + $accommodationTotal + $transportCost + $representationCost);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected static function calculateRowTotal(array $row): int
    {
        $daily = max(0, (int) ($row['daily_rate'] ?? 0)) * max(0, (int) ($row['daily_days'] ?? 0));
        $pocket = max(0, (int) ($row['pocket_money_rate'] ?? 0)) * max(0, (int) ($row['pocket_money_days'] ?? 0));
        $accommodation = max(0, (int) ($row['accommodation_rate'] ?? 0)) * max(0, (int) ($row['accommodation_days'] ?? 0));
        $transportBreakdown = max(0, (int) ($row['bbm_cost'] ?? 0))
            + max(0, (int) ($row['toll_cost'] ?? 0))
            + max(0, (int) ($row['ticket_cost'] ?? 0));
        $transport = $transportBreakdown > 0 ? $transportBreakdown : max(0, (int) ($row['transport_cost'] ?? 0));
        $representation = max(0, (int) ($row['representation_cost'] ?? 0));

        return $daily + $pocket + $accommodation + $transport + $representation;
    }

    protected static function resolveDefaultDailyRate(mixed $travelRateId, mixed $destinationId): int
    {
        if (is_numeric($travelRateId)) {
            $rate = TravelRate::query()->find((int) $travelRateId);

            if ($rate !== null) {
                return $rate->daily_rate;
            }
        }

        if (is_numeric($destinationId)) {
            $destination = Destination::query()->with('travelRate')->find((int) $destinationId);

            if ($destination !== null) {
                return $destination->effectiveDailyRate() ?? 0;
            }
        }

        return 0;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSppds::route('/'),
            'create' => CreateSppd::route('/create'),
            'view' => ViewSppd::route('/{record}'),
            'edit' => EditSppd::route('/{record}/edit'),
        ];
    }
}
