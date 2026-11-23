<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name().', S.Pd.',
            'nip' => fake()->unique()->numerify('198#########1#####'),
            'rank' => fake()->randomElement(['Penata', 'Penata Muda Tk. I', 'Pembina', 'Penata Tk. I']),
            'grade' => fake()->randomElement(['III/b', 'III/c', 'III/d', 'IV/a']),
            'position' => fake()->randomElement(['Guru Ahli Muda', 'Guru Ahli Madya', 'Guru Ahli Pertama', 'Staf Tata Usaha']),
            'travel_cost_level' => null,
            'signature_image' => null,
            'is_active' => true,
        ];
    }
}
