<?php

namespace App\Models;

use Database\Factories\SppdParticipantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $sppd_id
 * @property int|null $employee_id
 * @property int $sort_order
 * @property bool $is_coordinator
 * @property string $employee_name
 * @property string|null $employee_nip
 * @property string|null $employee_rank_grade
 * @property string|null $employee_position
 * @property string|null $travel_cost_level
 * @property int $daily_rate
 * @property int $daily_days
 * @property int $daily_total
 * @property int $pocket_money_rate
 * @property int $pocket_money_days
 * @property int $pocket_money_total
 * @property int $accommodation_rate
 * @property int $accommodation_days
 * @property int $accommodation_total
 * @property string|null $hotel_name
 * @property int $transport_cost
 * @property int $bbm_cost
 * @property int $toll_cost
 * @property int $ticket_cost
 * @property string|null $airline_name
 * @property string|null $booking_code
 * @property string|null $ticket_number
 * @property int $representation_cost
 * @property int $total_cost
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Sppd $sppd
 * @property-read Employee|null $employee
 */
#[Fillable([
    'sppd_id',
    'employee_id',
    'sort_order',
    'is_coordinator',
    'employee_name',
    'employee_nip',
    'employee_rank_grade',
    'employee_position',
    'travel_cost_level',
    'daily_rate',
    'daily_days',
    'daily_total',
    'pocket_money_rate',
    'pocket_money_days',
    'pocket_money_total',
    'accommodation_rate',
    'accommodation_days',
    'accommodation_total',
    'hotel_name',
    'transport_cost',
    'bbm_cost',
    'toll_cost',
    'ticket_cost',
    'airline_name',
    'booking_code',
    'ticket_number',
    'representation_cost',
    'total_cost',
])]
class SppdParticipant extends Model
{
    /** @use HasFactory<SppdParticipantFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(static function (self $participant): void {
            $participant->daily_rate = max(0, (int) $participant->daily_rate);
            $participant->daily_days = max(0, (int) $participant->daily_days);
            $participant->daily_total = $participant->daily_rate * $participant->daily_days;

            $participant->pocket_money_rate = max(0, (int) $participant->pocket_money_rate);
            $participant->pocket_money_days = max(0, (int) $participant->pocket_money_days);
            $participant->pocket_money_total = $participant->pocket_money_rate * $participant->pocket_money_days;

            $participant->accommodation_rate = max(0, (int) $participant->accommodation_rate);
            $participant->accommodation_days = max(0, (int) $participant->accommodation_days);
            $participant->accommodation_total = $participant->accommodation_rate * $participant->accommodation_days;

            $participant->bbm_cost = max(0, (int) $participant->bbm_cost);
            $participant->toll_cost = max(0, (int) $participant->toll_cost);
            $participant->ticket_cost = max(0, (int) $participant->ticket_cost);
            $transportBreakdown = $participant->bbm_cost + $participant->toll_cost + $participant->ticket_cost;

            if ($transportBreakdown > 0) {
                $participant->transport_cost = $transportBreakdown;
            } else {
                $participant->transport_cost = max(0, (int) $participant->transport_cost);
            }

            $participant->representation_cost = max(0, (int) $participant->representation_cost);

            $participant->total_cost = $participant->daily_total
                + $participant->pocket_money_total
                + $participant->accommodation_total
                + $participant->transport_cost
                + $participant->representation_cost;
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_coordinator' => 'boolean',
            'daily_rate' => 'integer',
            'daily_days' => 'integer',
            'daily_total' => 'integer',
            'pocket_money_rate' => 'integer',
            'pocket_money_days' => 'integer',
            'pocket_money_total' => 'integer',
            'accommodation_rate' => 'integer',
            'accommodation_days' => 'integer',
            'accommodation_total' => 'integer',
            'transport_cost' => 'integer',
            'bbm_cost' => 'integer',
            'toll_cost' => 'integer',
            'ticket_cost' => 'integer',
            'representation_cost' => 'integer',
            'total_cost' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Sppd, $this>
     */
    public function sppd(): BelongsTo
    {
        return $this->belongsTo(Sppd::class);
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
