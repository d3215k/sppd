<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property string|null $kop_surat_image
 * @property string|null $kop_surat_landscape_image
 * @property string $school_name
 * @property string $school_full_name
 * @property string $school_short_name
 * @property string $school_code
 * @property string $district
 * @property string $regency
 * @property string $city_label
 * @property string $province
 * @property int|null $principal_employee_id
 * @property string $principal_title
 * @property string $principal_full_title
 * @property string $pa_kpa_title
 * @property string|null $principal_name
 * @property string|null $principal_rank
 * @property string|null $principal_nip
 * @property string|null $principal_signature_image
 * @property string|null $school_stamp_image
 * @property int|null $treasurer_employee_id
 * @property string $treasurer_title
 * @property string|null $treasurer_name
 * @property string|null $treasurer_nip
 * @property string|null $treasurer_signature_image
 * @property string|null $default_academic_year
 * @property string|null $default_classification_code
 * @property string $default_transport_mode
 * @property string|null $default_budget_agency
 * @property string|null $default_budget_account
 * @property string $default_paper_size
 * @property bool $show_digital_signature
 * @property int $payment_list_min_rows
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'kop_surat_image',
    'kop_surat_landscape_image',
    'school_name',
    'school_full_name',
    'school_short_name',
    'school_code',
    'district',
    'regency',
    'city_label',
    'province',
    'principal_employee_id',
    'principal_title',
    'principal_full_title',
    'pa_kpa_title',
    'principal_name',
    'principal_rank',
    'principal_nip',
    'principal_signature_image',
    'school_stamp_image',
    'treasurer_employee_id',
    'treasurer_title',
    'treasurer_name',
    'treasurer_nip',
    'treasurer_signature_image',
    'default_academic_year',
    'default_classification_code',
    'default_transport_mode',
    'default_budget_agency',
    'default_budget_account',
    'default_paper_size',
    'show_digital_signature',
    'payment_list_min_rows',
])]
class SchoolSetting extends Model
{
    public const string CACHE_KEY = 'school_settings.attributes';

    protected static function booted(): void
    {
        static::saved(static function (): void {
            Cache::forget(self::CACHE_KEY);
            Cache::forget('school_settings.current');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'show_digital_signature' => 'boolean',
            'payment_list_min_rows' => 'integer',
        ];
    }

    public static function current(): self
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (! is_array($cached)) {
            $setting = self::query()->first() ?? self::query()->create([
                'school_name' => 'SMK Negeri 1 Cibadak',
                'school_full_name' => 'Sekolah Menengah Kejuruan Negeri 1 Cibadak',
                'school_short_name' => 'SMKN 1 Cibadak',
                'school_code' => 'SMKN1CIBADAK',
                'district' => 'Cibadak',
                'regency' => 'Kabupaten Sukabumi',
                'city_label' => 'Sukabumi',
                'province' => 'Provinsi Jawa Barat',
                'principal_title' => 'Kepala Sekolah',
                'principal_full_title' => 'Kepala SMK Negeri 1 Cibadak',
                'pa_kpa_title' => 'Kepala SMK Negeri 1 Cibadak',
                'treasurer_title' => 'Bendahara Pengeluaran Pembantu',
                'default_academic_year' => '2026/2027',
                'default_classification_code' => 'HM.02.07',
                'default_transport_mode' => 'Kendaraan Umum/Pribadi',
                'default_paper_size' => 'f4',
                'show_digital_signature' => false,
                'payment_list_min_rows' => 10,
            ]);

            $cached = $setting->getAttributes();
            Cache::forever(self::CACHE_KEY, $cached);
        }

        $instance = new self;
        $instance->setRawAttributes($cached, true);
        $instance->exists = true;

        return $instance;
    }

    /**
     * @return array{
     *     principal_title: string,
     *     principal_full_title: string,
     *     pa_kpa_title: string,
     *     principal_name: string|null,
     *     principal_rank: string|null,
     *     principal_nip: string|null,
     *     treasurer_title: string,
     *     treasurer_name: string|null,
     *     treasurer_nip: string|null
     * }
     */
    public function toSignerSnapshot(): array
    {
        return [
            'principal_title' => $this->principal_title,
            'principal_full_title' => $this->principal_full_title,
            'pa_kpa_title' => $this->pa_kpa_title,
            'principal_name' => $this->principal_name,
            'principal_rank' => $this->principal_rank,
            'principal_nip' => $this->principal_nip,
            'treasurer_title' => $this->treasurer_title,
            'treasurer_name' => $this->treasurer_name,
            'treasurer_nip' => $this->treasurer_nip,
        ];
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function principalEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'principal_employee_id');
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function treasurerEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'treasurer_employee_id');
    }
}
