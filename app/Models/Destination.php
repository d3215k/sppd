<?php

namespace App\Models;

use Database\Factories\DestinationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $address
 * @property string $city
 * @property string|null $regency
 * @property int|null $travel_rate_id
 * @property int|null $default_daily_rate
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TravelRate|null $travelRate
 */
#[Fillable([
    'name',
    'address',
    'city',
    'regency',
    'travel_rate_id',
    'default_daily_rate',
])]
class Destination extends Model
{
    /** @use HasFactory<DestinationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_daily_rate' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<TravelRate, $this>
     */
    public function travelRate(): BelongsTo
    {
        return $this->belongsTo(TravelRate::class);
    }

    /**
     * @return HasMany<Sppd, $this>
     */
    public function sppds(): HasMany
    {
        return $this->hasMany(Sppd::class);
    }

    public function effectiveDailyRate(): ?int
    {
        if ($this->default_daily_rate !== null) {
            return $this->default_daily_rate;
        }

        $rate = $this->travelRate;

        return $rate !== null ? $rate->daily_rate : null;
    }
}
