<?php

namespace Database\Factories;

use App\Models\BudgetAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BudgetAccount>
 */
class BudgetAccountFactory extends Factory
{
    protected $model = BudgetAccount::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'agency' => 'BLUD SMK Negeri 1 Cibadak',
            'account_code' => fake()->numerify('5.1.02.04.01.####'),
            'name' => 'Belanja Perjalanan Dinas Biasa',
        ];
    }
}
