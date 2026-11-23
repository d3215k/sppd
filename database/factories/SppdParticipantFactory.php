<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\Sppd;
use App\Models\SppdParticipant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SppdParticipant>
 */
class SppdParticipantFactory extends Factory
{
    protected $model = SppdParticipant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sppd_id' => Sppd::factory(),
            'employee_id' => Employee::factory(),
            'sort_order' => 1,
            'is_coordinator' => true,
            'employee_name' => 'Ani Rani, S.Pt., M.P',
            'employee_nip' => '198007142011012002',
            'employee_rank_grade' => 'Penata, III/d',
            'employee_position' => 'Guru Ahli Muda',
            'travel_cost_level' => null,
            'daily_rate' => 350_000,
            'daily_days' => 1,
            'daily_total' => 350_000,
            'accommodation_rate' => 0,
            'accommodation_days' => 0,
            'accommodation_total' => 0,
            'transport_cost' => 0,
            'total_cost' => 350_000,
        ];
    }
}
