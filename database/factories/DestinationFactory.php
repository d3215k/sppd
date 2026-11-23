<?php

namespace Database\Factories;

use App\Models\Destination;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Destination>
 */
class DestinationFactory extends Factory
{
    protected $model = Destination::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $city = fake()->randomElement(['Bogor', 'Bandung', 'Sukabumi', 'Cianjur', 'Depok']);

        return [
            'name' => 'PT '.fake()->company(),
            'address' => fake()->streetAddress().', '.$city,
            'city' => $city,
            'regency' => 'Kabupaten '.$city,
            'default_daily_rate' => fake()->randomElement([150_000, 250_000, 350_000]),
        ];
    }
}
