<?php

namespace Database\Factories;

use App\Models\TravelRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TravelRate>
 */
class TravelRateFactory extends Factory
{
    protected $model = TravelRate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $distance = fake()->numberBetween(35, 300);

        return [
            'origin_region' => 'Kabupaten Sukabumi',
            'destination_region' => 'Kabupaten '.fake()->unique()->city(),
            'distance_km' => $distance,
            'daily_rate' => TravelRate::dailyRateForDistance($distance),
            'max_fuel_liters' => fake()->numberBetween(25, 70),
            'notes' => null,
        ];
    }
}
