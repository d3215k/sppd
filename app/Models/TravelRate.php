<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\TravelRateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $origin_region
 * @property string $destination_region
 * @property int $distance_km
 * @property int $daily_rate
 * @property int $max_fuel_liters
 * @property string|null $notes
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable([
    'origin_region',
    'destination_region',
    'distance_km',
    'daily_rate',
    'max_fuel_liters',
    'notes',
])]
class TravelRate extends Model
{
    /** @use HasFactory<TravelRateFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'distance_km' => 'integer',
            'daily_rate' => 'integer',
            'max_fuel_liters' => 'integer',
        ];
    }

    /**
     * Hitung standar uang harian per hari berdasarkan jarak KM dari Kabupaten Sukabumi
     * (mengacu pada ketentuan Pergub/SBU Jawa Barat).
     */
    public static function dailyRateForDistance(int $distanceKm, bool $sameRegency = false): int
    {
        if ($sameRegency || $distanceKm <= 0) {
            return 100_000;
        }

        if ($distanceKm <= 30) {
            return 200_000;
        }

        if ($distanceKm <= 100) {
            return 275_000;
        }

        if ($distanceKm < 150) {
            return 350_000;
        }

        return 430_000;
    }

    /**
     * @return HasMany<Destination, $this>
     */
    public function destinations(): HasMany
    {
        return $this->hasMany(Destination::class);
    }

    /**
     * @return HasMany<Sppd, $this>
     */
    public function sppds(): HasMany
    {
        return $this->hasMany(Sppd::class);
    }

    public function formattedOptionLabel(): string
    {
        $parts = [
            $this->destination_region,
            'Rp '.number_format($this->daily_rate, 0, ',', '.').'/hr',
        ];

        if ($this->distance_km > 0) {
            $parts[] = $this->distance_km.' KM';
        }

        if ($this->max_fuel_liters > 0) {
            $parts[] = 'Max BBM '.$this->max_fuel_liters.' L';
        }

        return implode(' — ', $parts);
    }
}
