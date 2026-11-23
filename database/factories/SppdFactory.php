<?php

namespace Database\Factories;

use App\Enums\SppdStatus;
use App\Models\Sppd;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sppd>
 */
class SppdFactory extends Factory
{
    protected $model = Sppd::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sequence = (string) fake()->unique()->numberBetween(1000, 9999);
        $code = 'HM.02.07';

        return [
            'sequence_number' => $sequence,
            'classification_code' => $code,
            'letter_number' => "{$sequence}/{$code}/SMKN1CIBADAK",
            'sheet_number' => null,
            'issued_date' => '2026-11-10',
            'bku_date_label' => 'November 2026',
            'payment_date_label' => 'November 2026',
            'activity_name' => 'Pengantaran Siswa Praktik Kerja Lapangan (PKL)',
            'academic_year' => '2026/2027',
            'purpose_override' => null,
            'departure_place' => 'Cibadak',
            'destination_name' => 'PT Pramana Pangan Utama',
            'destination_address' => 'Jl Agatis Lingkar Kampus IPB Dramaga Bogor (Kampus Darmaga)',
            'destination_city' => 'Bogor',
            'destination_regency' => 'Kabupaten Bogor',
            'transport_mode' => 'Kendaraan Umum/Pribadi',
            'departure_date' => '2026-11-14',
            'return_date' => '2026-11-14',
            'duration_days' => 1,
            'budget_agency' => null,
            'budget_account' => null,
            'other_notes' => null,
            'result_notes' => null,
            'transit_stops' => null,
            'initial_paid_amount' => null,
            'daily_allowance_note' => 'Terlampir',
            'accommodation_note' => null,
            'transport_note' => null,
            'signer_snapshot' => [
                'principal_title' => 'Kepala Sekolah',
                'principal_full_title' => 'Kepala SMK Negeri 1 Cibadak',
                'pa_kpa_title' => 'Kepala SMKN Negeri 1 Cibadak',
                'principal_name' => 'Iwan, S.Pd., M.Pd',
                'principal_rank' => 'Pembina Utama Muda',
                'principal_nip' => '19690525 199203 1 006',
                'treasurer_title' => 'Bendahara Pengeluaran Pembantu',
                'treasurer_name' => 'Irpan Syauri, S.Kom',
                'treasurer_nip' => '198606062022211032',
            ],
            'status' => SppdStatus::Issued,
        ];
    }
}
