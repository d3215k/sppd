<?php

namespace Database\Seeders;

use App\Enums\EmploymentStatus;
use App\Enums\SppdStatus;
use App\Models\BudgetAccount;
use App\Models\ClassificationCode;
use App\Models\Destination;
use App\Models\Employee;
use App\Models\SchoolSetting;
use App\Models\Sppd;
use App\Models\TravelRate;
use Illuminate\Database\Seeder;

class SppdReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $ratesByRegion = $this->seedTravelRates();
        $employees = $this->seedEmployees();

        $principal = $employees['principal'];
        $treasurer = $employees['treasurer'];
        $teacher = $employees['teacher'];

        $settings = SchoolSetting::current();
        $settings->update([
            'school_name' => 'SMK Negeri 1 Cibadak',
            'school_full_name' => 'Sekolah Menengah Kejuruan Negeri 1 Cibadak',
            'school_short_name' => 'SMKN 1 Cibadak',
            'school_code' => 'SMKN1CIBADAK',
            'district' => 'Cibadak',
            'regency' => 'Kabupaten Sukabumi',
            'city_label' => 'Sukabumi',
            'province' => 'Provinsi Jawa Barat',
            'principal_employee_id' => $principal->id,
            'principal_title' => 'Kepala Sekolah',
            'principal_full_title' => 'Kepala SMK Negeri 1 Cibadak',
            'pa_kpa_title' => 'Kepala SMK Negeri 1 Cibadak',
            'principal_name' => $principal->name,
            'principal_rank' => $principal->rank,
            'principal_nip' => $principal->nip,
            'treasurer_employee_id' => $treasurer->id,
            'treasurer_title' => 'Bendahara Pengeluaran Pembantu',
            'treasurer_name' => $treasurer->name,
            'treasurer_nip' => $treasurer->nip,
            'default_academic_year' => '2026/2027',
            'default_classification_code' => 'HM.02.07',
            'default_transport_mode' => 'Kendaraan Umum/Pribadi',
            'default_paper_size' => 'f4',
            'show_digital_signature' => false,
            'payment_list_min_rows' => 10,
        ]);

        $classification = ClassificationCode::query()->firstOrCreate(
            ['code' => 'HM.02.07'],
            [
                'name' => 'Hubungan Masyarakat / PKL',
                'description' => 'Surat perintah kegiatan pengantaran, monitoring, dan penjemputan siswa PKL.',
            ],
        );

        ClassificationCode::query()->firstOrCreate(
            ['code' => 'KPG.11.01'],
            [
                'name' => 'Kepegawaian / Surat Tugas Dinas',
                'description' => 'Surat tugas dinas guru dan tenaga kependidikan (rapat, koordinasi, pendampingan).',
            ],
        );

        ClassificationCode::query()->firstOrCreate(
            ['code' => 'KPG.11.02'],
            [
                'name' => 'Kepegawaian / Asesmen, Diklat & Workshop',
                'description' => 'Surat perintah kegiatan asesmen, uji kompetensi, diklat, bimtek, dan workshop.',
            ],
        );

        ClassificationCode::query()->firstOrCreate(
            ['code' => '090'],
            [
                'name' => 'Perjalanan Dinas Umum',
                'description' => 'Surat perintah perjalanan dinas rapat koordinasi, dinas luar, dan undangan.',
            ],
        );

        $destination = $this->seedDestinations($ratesByRegion);

        BudgetAccount::query()->firstOrCreate(
            ['account_code' => '5.1.02.04.01.0001'],
            [
                'agency' => 'BLUD SMK Negeri 1 Cibadak',
                'name' => 'Belanja Perjalanan Dinas Biasa',
            ],
        );

        $sppd = Sppd::query()->firstOrCreate(
            ['letter_number' => '7127/HM.02.07/SMKN1CIBADAK'],
            [
                'sequence_number' => '7127',
                'classification_code_id' => $classification->id,
                'classification_code' => $classification->code,
                'issued_date' => '2026-11-10',
                'bku_date_label' => 'November 2026',
                'payment_date_label' => 'November 2026',
                'activity_name' => 'Pengantaran Siswa Praktik Kerja Lapangan (PKL)',
                'academic_year' => '2026/2027',
                'departure_place' => 'Cibadak',
                'destination_id' => $destination->id,
                'destination_name' => $destination->name,
                'destination_address' => $destination->address,
                'destination_city' => $destination->city,
                'destination_regency' => $destination->regency,
                'travel_rate_id' => $destination->travel_rate_id,
                'transport_mode' => 'Kendaraan Umum/Pribadi',
                'departure_date' => '2026-11-14',
                'return_date' => '2026-11-14',
                'duration_days' => 1,
                'show_arrival_box' => true,
                'daily_allowance_note' => 'Terlampir',
                'signer_snapshot' => $settings->fresh()?->toSignerSnapshot(),
                'status' => SppdStatus::Completed,
            ],
        );

        if ($sppd->participants()->count() === 0) {
            $sppd->participants()->create([
                'employee_id' => $teacher->id,
                'sort_order' => 1,
                'is_coordinator' => true,
                'employee_name' => $teacher->name,
                'employee_nip' => $teacher->nip,
                'employee_rank_grade' => $teacher->rank_grade,
                'employee_position' => $teacher->position,
                'travel_cost_level' => $teacher->travel_cost_level,
                'daily_rate' => 350_000,
                'daily_days' => 1,
                'accommodation_rate' => 0,
                'accommodation_days' => 0,
                'transport_cost' => 0,
            ]);
        }
    }

    /**
     * @return array<string, TravelRate>
     */
    private function seedTravelRates(): array
    {
        $rows = [
            ['Kabupaten Sukabumi', 0, 100_000, 0, 'Dalam Kabupaten Sukabumi'],
            ['Kota Sukabumi', 59, 200_000, 30, 'Wilayah Sukabumi'],
            ['Kota Bogor', 88, 275_000, 50, '31–100 KM'],
            ['Kabupaten Cianjur', 91, 275_000, 25, '31–100 KM'],
            ['Kabupaten Bogor', 105, 350_000, 35, '101–149 KM'],
            ['Kota Depok', 118, 350_000, 40, '101–149 KM'],
            ['DKI Jakarta', 130, 350_000, 30, '101–149 KM / Luar Provinsi'],
            ['Kabupaten Bandung Barat', 143, 350_000, 40, '101–149 KM'],
            ['Kota Cimahi', 147, 350_000, 45, '101–149 KM'],
            ['Kota Bandung', 155, 430_000, 70, '>= 150 KM'],
            ['Kota Bekasi', 175, 430_000, 50, '>= 150 KM'],
            ['Kabupaten Bandung', 183, 430_000, 40, '>= 150 KM'],
            ['Kabupaten Bekasi', 189, 430_000, 40, '>= 150 KM'],
            ['Kabupaten Purwakarta', 195, 430_000, 35, '>= 150 KM'],
            ['Kabupaten Sumedang', 200, 430_000, 45, '>= 150 KM'],
            ['Kabupaten Subang', 213, 430_000, 40, '>= 150 KM'],
            ['Kabupaten Karawang', 217, 430_000, 41, '>= 150 KM'],
            ['Kabupaten Garut', 218, 430_000, 56, '>= 150 KM'],
            ['Kabupaten Majalengka', 246, 430_000, 47, '>= 150 KM'],
            ['Kota Tasikmalaya', 261, 430_000, 55, '>= 150 KM'],
            ['Kabupaten Ciamis', 276, 430_000, 55, '>= 150 KM'],
            ['Kabupaten Tasikmalaya', 278, 430_000, 35, '>= 150 KM'],
            ['Kota Cirebon', 285, 430_000, 59, '>= 150 KM'],
            ['Kabupaten Cirebon', 295, 430_000, 45, '>= 150 KM'],
            ['Kota Banjar', 300, 430_000, 41, '>= 150 KM'],
            ['Kabupaten Kuningan', 320, 430_000, 59, '>= 150 KM'],
            ['Kabupaten Indramayu', 339, 430_000, 61, '>= 150 KM'],
            ['Kabupaten Pangandaran', 370, 430_000, 85, '>= 150 KM'],
            ['Kota Tangerang', 145, 350_000, 40, 'Luar Provinsi (Banten)'],
            ['D.I. Yogyakarta', 460, 430_000, 0, 'Luar Provinsi (DIY)'],
        ];

        $map = [];

        foreach ($rows as [$region, $km, $rate, $bbm, $notes]) {
            $map[$region] = TravelRate::query()->updateOrCreate(
                ['destination_region' => $region],
                [
                    'origin_region' => 'Kabupaten Sukabumi',
                    'distance_km' => $km,
                    'daily_rate' => $rate,
                    'max_fuel_liters' => $bbm,
                    'notes' => $notes,
                ],
            );
        }

        return $map;
    }

    /**
     * @param  array<string, TravelRate>  $ratesByRegion
     */
    private function seedDestinations(array $ratesByRegion): Destination
    {
        $items = [
            [
                'name' => 'PT Pramana Pangan Utama',
                'address' => 'Jl Agatis Lingkar Kampus IPB Dramaga Bogor (Kampus Darmaga)',
                'city' => 'Bogor',
                'regency' => 'Kabupaten Bogor',
            ],
            [
                'name' => 'Cabang Dinas Pendidikan Wilayah V',
                'address' => 'Jl. Selabintana Km. 3,5 Sukabumi',
                'city' => 'Sukabumi',
                'regency' => 'Kota Sukabumi',
            ],
            [
                'name' => 'Dinas Pendidikan Provinsi Jawa Barat',
                'address' => 'Jl. Dr. Rajiman No. 6, Pasir Kaliki, Kec. Cicendo, Kota Bandung',
                'city' => 'Bandung',
                'regency' => 'Kota Bandung',
            ],
            [
                'name' => 'BBPPMPV Pertanian Cianjur',
                'address' => 'Jl. Raya Jangari KM. 14, Sukajadi, Kec. Karangtengah, Kab. Cianjur',
                'city' => 'Cianjur',
                'regency' => 'Kabupaten Cianjur',
            ],
            [
                'name' => 'Institut Teknologi Bandung (ITB)',
                'address' => 'Jl. Ganesa No. 10, Lb. Siliwangi, Kec. Coblong, Kota Bandung',
                'city' => 'Bandung',
                'regency' => 'Kota Bandung',
            ],
            [
                'name' => 'SMK Negeri 1 Sukabumi',
                'address' => 'Jl. Kabandungan No. 90, Selabatu, Kec. Cikole, Kota Sukabumi',
                'city' => 'Sukabumi',
                'regency' => 'Kota Sukabumi',
            ],
        ];

        $firstDestination = null;

        foreach ($items as $item) {
            $rate = $ratesByRegion[$item['regency']] ?? null;

            $dest = Destination::query()->updateOrCreate(
                ['name' => $item['name']],
                [
                    'address' => $item['address'],
                    'city' => $item['city'],
                    'regency' => $item['regency'],
                    'travel_rate_id' => $rate?->id,
                    'default_daily_rate' => $rate?->daily_rate,
                ],
            );

            $firstDestination ??= $dest;
        }

        return $firstDestination;
    }

    /**
     * @return array{principal: Employee, treasurer: Employee, teacher: Employee}
     */
    private function seedEmployees(): array
    {
        $principal = $this->upsertEmployee(
            name: 'Iwan, S.Pd., M.Pd',
            nip: '19690525 199203 1 006',
            status: EmploymentStatus::Pns,
            rank: 'Pembina Utama Muda',
            grade: 'IV/c',
            position: 'Kepala Sekolah',
        );

        $treasurer = $this->upsertEmployee(
            name: 'Irpan Syauri, S.Kom',
            nip: '198606062022211032',
            status: EmploymentStatus::Pppk,
            rank: 'Penata Muda',
            grade: 'IX',
            position: 'Bendahara Pengeluaran Pembantu',
        );

        $teacher = $this->upsertEmployee(
            name: 'Ani Rani, S.Pt., M.P',
            nip: '198007142011012002',
            status: EmploymentStatus::Pns,
            rank: 'Penata Tk.I',
            grade: 'III/d',
            position: 'Guru Ahli Muda',
        );

        $pnsRoster = [
            ['Tita Puspitasari, S.P., M.M', '196612311989012042', 'Pembina Utama Muda', 'IV/c', 'Guru Ahli Madya'],
            ['Ir. Anfila Sujarwati, M.P', '196708251994032008', 'Pembina Tk.I', 'IV/b', 'Guru Ahli Madya'],
            ['Nono Juarno, S.ST', '196908281992031004', 'Pembina Tk.I', 'IV/b', 'Guru Ahli Madya'],
            ['Respati Tedjaningsih, S.Pd., M.Pd', '197008271992032004', 'Pembina Tk.I', 'IV/b', 'Guru Ahli Madya'],
            ['Ati Yusmiarti, S.P., M.P', '197212171995032002', 'Pembina', 'IV/a', 'Guru Ahli Madya'],
            ['Ela Melawati, S.P., M.M.Pd', '196905132005012006', 'Pembina', 'IV/a', 'Guru Ahli Madya'],
            ['Inda Laela, S.Ag', '197406182008012005', 'Pembina', 'IV/a', 'Guru Ahli Madya'],
            ['Ir. Suryanto, M.M.Pd', '196809071994031006', 'Pembina', 'IV/a', 'Guru Ahli Muda'],
            ['Surono, S.Pd., M.M.Pd', '196704291998021001', 'Pembina', 'IV/a', 'Guru Ahli Muda'],
            ['Rusli Saleh, S.Pd., M.M.Pd', '196909211994021001', 'Pembina', 'IV/a', 'Guru Ahli Muda'],
            ['Asep Hidayat, S.Pd., M.M.Pd', '197204252000121002', 'Pembina', 'IV/a', 'Guru Ahli Muda'],
            ['Cecen Jamaludin, S.TP', '196810291992031004', 'Penata Tk.I', 'III/d', 'Guru Ahli Muda'],
            ['Teguh Saputra, S.P', '197411222007011009', 'Penata Tk.I', 'III/d', 'Guru Ahli Muda'],
            ['Malvin Yusdian, S.S., M.Pd', '198205312010011010', 'Penata Tk.I', 'III/d', 'Guru Ahli Muda'],
            ['Maya Nurmayati, S.Pd', '198011112010012009', 'Penata Tk.I', 'III/d', 'Guru Ahli Muda'],
            ['Eneng Yani Nurjanah, S.Pi', '197808302010012007', 'Penata Tk.I', 'III/d', 'Guru Ahli Muda'],
            ['Lutfi Hidayat, S.Pd', '198503112010011005', 'Penata Tk.I', 'III/d', 'Guru Ahli Muda'],
            ['Siti Maryam, S.Pt., M.P', '198304132011012002', 'Penata Tk.I', 'III/d', 'Guru Ahli Muda'],
            ['Mohammad Khoiron, S.Pd., M.Pd', '196705082007011010', 'Penata', 'III/c', 'Guru Ahli Pertama'],
            ['Renny Yanuar Nurul Rahmah, S.Pt., S.Pd., M.P', '197501032014112001', 'Penata Muda Tk.I', 'III/b', 'Guru Ahli Pertama'],
            ['Yunisar Harahap, S.Pd.Ing', '197306262014112001', 'Penata Muda Tk.I', 'III/b', 'Guru Ahli Pertama'],
            ['Siti Hilda Ma\'rufah, S.P', '199508052020122025', 'Penata Muda Tk.I', 'III/b', 'Guru Ahli Pertama'],
            ['Asep Suardi', '196811061990031006', 'Penata Muda Tk.I', 'III/b', 'Pengadministrasi Keuangan'],
            ['Cepi Andriana, S.M', '198402022014111001', 'Pengatur', 'III/c', 'Pengadministrasi Umum'],
            ['Dr. Ece Supriatna, M.M', '196712291993021001', 'Pembina Tk.I', 'IV/b', 'Guru Ahli Madya (DPK)'],
            ['Drs. Suhardiyanto', '196606041997021001', 'Pembina', 'IV/a', 'Guru Ahli Madya (DPK)'],
            ['Indri Putri Dwi Yuliani, S.Pd', '199707172020122019', 'Penata Muda Tk.I', 'III/b', 'Guru Ahli Pertama'],
            ['Faris Indra Jaya, S.Pd.Gr.', '199408022020121007', 'Penata Muda Tk.I', 'III/b', 'Guru Ahli Pertama'],
        ];

        foreach ($pnsRoster as [$name, $nip, $rank, $grade, $position]) {
            $this->upsertEmployee($name, $nip, EmploymentStatus::Pns, $rank, $grade, $position);
        }

        $pppkRoster = [
            ['Taji Sutaji, S.Pi', '196812312021211013'],
            ['Iyep Saepul Muluk, S.Ag', '197604202021211008'],
            ['Iyus Ruslan A.G, ST., S.Pd', '197704102022211009'],
            ['Kurnia Rosanti K.W, S.Pd', '197410022022212008'],
            ['Ilham Ramdani, S.Pd', '198505202022211009'],
            ['Muhammad Harun Rabiyudin, S.Kom', '199210252022211005'],
            ['Handi Yustia Gunardi, S.Pd', '198308072022211008'],
            ['MH. Faizal Ghazali, S.Kom', '198812142022211006'],
            ['Wulan Handayani, S.Kom', '199407242022212010'],
            ['Anja Wulan Sari, S.Pd', '199201112022212024'],
            ['Rizal Lesmana, S.Pd', '198802292022211013'],
            ['Nurmala Nabilla, S.Pd', '199111242022212014'],
            ['Rise Sriwidiati, S.S', '198701052022212017'],
            ['Muhammad Ridwan, S.Pd', '199101042022211011'],
            ['Ilham Ahmadian, S.Pi, M.Pi', '199112012022211009'],
            ['Ayuni Damayanti Rahayu, S.Pd.Gr', '199501252022212014'],
            ['Iwa Kartiwa, S.Pd', '197608302022211002'],
            ['Dedeh Rohaeni, S.St.Pi., M.M', '198103272022212011'],
            ['Metty Susianthy, S.Pi', '198103292022212010'],
            ['Saepul Misbah, S.Pd', '199109262022211006'],
            ['Sifa Sophia, S.Pd', '199212062022212016'],
            ['Ai Nur\'ayati, S.Mat', '199603222022212013'],
            ['Murjanti, S.Pd', '197407162023212003'],
            ['Hendra Sunendra, S.Pd', '197704112023211005'],
            ['Asep Parizal, S.P', '199009032023211016'],
            ['Tia Muliawati, S.Pd., Gr', '198810302024212023'],
            ['Dewi Malindawati, S.Pd', '198205142024212010'],
            ['Asmi Maria Yohana, S.Pd., Gr.', '198203302024212007'],
            ['Nenden Handayani, S.Pd., Gr', '198410282024212011'],
            ['Eka Elprida, S.Pd., Gr.', '199108172024212034'],
            ['Dicky Wahyudi, S.Pd., Gr', '199305192024211018'],
            ['Rizki Fauzi Rahman, S.Pd', '198408062024211008'],
            ['Muhammad Gonia, S.Kom', '199104212024211009'],
            ['Hikmat Sunandar, S.Pd', '199006252024211007'],
            ['Imam Sanjaya, S.P', '197808272025211003'],
            ['Iwan Muhamad, S.E', '197501012025211009'],
            ['Novy Nurmalasari, S.Pd', '199311052025212013'],
            ['Disti Stefani, S.TP.Gr', '199412012025212009'],
            ['Muslih, S.Sos.I', '197809182023211002'],
            ['Dra. Nina Rosiana Dewi', '196809282022212003'],
        ];

        foreach ($pppkRoster as [$name, $nip]) {
            $this->upsertEmployee($name, $nip, EmploymentStatus::Pppk, 'Penata Muda', 'IX', 'Guru Ahli Pertama');
        }

        $pppkPwRoster = [
            ['Dede Mulyadi, S.Pd', '197709242025211046', 'Guru'],
            ['Selly Dara Puspita, S.Pd', '199002052025212189', 'Guru'],
            ['Asep Abdul Wachid Hasyi, S.HI', '198605042025211153', 'Guru'],
            ['Sindi Destia Putri, S.TP', '199512232025212113', 'Guru'],
            ['Destiana Nugraha, S.Pi', '199612102025211114', 'Guru'],
            ['Nisrina Rifda Qurratu\'ain, S.TP', '199702242025212123', 'Guru'],
            ['Sugih Parka, S.Tr.Pt', '199606282025211111', 'Guru'],
            ['Ujang Sumitra, S.Pi., M.M', '198011252025211083', 'Guru'],
            ['Julio Ika Salpi, S.Pd', '199807022025211096', 'Guru'],
            ['Euis Lise Indahsari, S.Pd', '199512252025212162', 'Guru'],
            ['Siti Rahayu Salsabila, S.Tr.P', '199704282025212139', 'Guru'],
            ['Deden Septiandi Saputra, S.H., M.H', '199509292025211131', 'Guru'],
            ['Yandri Muhamad Ramadan, S.Tr.P', '199605292025211093', 'Guru'],
            ['Erlan Septian, S.ST', '198609122025211092', 'Operator Keuangan / BLUD'],
            ['Ria Rhamdania, S.Kom', '198805092025212126', 'Staf Tata Usaha'],
            ['Maulana Yusuf Indrayana, S.Kom', '199407082025211085', 'Operator Dapodik'],
            ['Asri Wahyuni, S.TP', '199407062025212093', 'Tenaga Kependidikan'],
            ['Ujang Hendi, A.Md.Par', '199506282025211055', 'Tenaga Laboratorium'],
            ['Agisnia Patmawati, S.Pd', '199604132025212058', 'Staf BKK'],
            ['Ruswan, S.M', '199608102025211074', 'Staf Sarpras'],
        ];

        foreach ($pppkPwRoster as [$name, $nip, $position]) {
            $this->upsertEmployee($name, $nip, EmploymentStatus::PppkPw, null, null, $position);
        }

        $nonAsnRoster = [
            ['Agus Salim, S.Pt', null, 'Guru Non ASN'],
            ['Agil Purnama, S.S', null, 'Guru Non ASN'],
            ['Athiya Rifqy Dhuha, S.Pd', null, 'Guru Non ASN'],
            ['Novian Suherman, A.Md', '6456-7726-73130063', 'Staf Kurikulum'],
            ['Abdul Zaelani', '6458-7766-7713-0073', 'Teknisi APHP'],
            ['Afifah Koeswati Putri', '8040-7736-7423-0293', 'Pengadministrasi Perpustakaan'],
            ['Irwan Firmansyah', '1541-7646-6820-0002', 'Teknisi ATPH'],
            ['Lilis Nurhayati', '0144-7466-4830-0093', 'Tenaga Kependidikan'],
            ['Ade Rohadian', '0838-7516-5420-0022', 'Tenaga Kependidikan'],
            ['Deni Suhendi', '1441-7606-6120-0033', 'Tenaga Kependidikan'],
            ['Kadarisman Maulana', '1546-7636-6811-0002', 'Tenaga Kependidikan'],
            ['Nira Suci Tania, S.Pd', '0748-7676-6823-0222', 'Tenaga Kependidikan'],
            ['Astriani Rahmawati, S.Kom', '7446-7726-7323-0092', 'Tenaga Kependidikan'],
            ['Apri Sara Perdana', '6761-7706-7113-0332', 'Tenaga Kependidikan'],
            ['Muhammad Halwan Rusli', '2447-7766-7713-0093', 'Tenaga Kependidikan'],
        ];

        foreach ($nonAsnRoster as [$name, $nip, $position]) {
            $this->upsertEmployee($name, $nip, EmploymentStatus::NonAsn, null, null, $position);
        }

        return [
            'principal' => $principal,
            'treasurer' => $treasurer,
            'teacher' => $teacher,
        ];
    }

    private function upsertEmployee(
        string $name,
        ?string $nip,
        EmploymentStatus $status,
        ?string $rank,
        ?string $grade,
        ?string $position,
    ): Employee {
        $existing = $nip !== null
            ? Employee::query()->where('nip', $nip)->first()
            : Employee::query()->where('name', $name)->first();

        if ($existing !== null) {
            $existing->update([
                'name' => $name,
                'employment_status' => $status,
                'rank' => $rank ?? $existing->rank,
                'grade' => $grade ?? $existing->grade,
                'position' => $position ?? $existing->position,
                'is_active' => true,
            ]);

            return $existing;
        }

        return Employee::query()->create([
            'name' => $name,
            'nip' => $nip,
            'employment_status' => $status,
            'rank' => $rank,
            'grade' => $grade,
            'position' => $position,
            'is_active' => true,
        ]);
    }
}
