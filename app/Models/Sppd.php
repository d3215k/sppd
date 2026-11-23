<?php

namespace App\Models;

use App\Enums\SppdStatus;
use Carbon\CarbonInterface;
use Database\Factories\SppdFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $sequence_number
 * @property int|null $classification_code_id
 * @property string $classification_code
 * @property string $letter_number
 * @property string|null $sheet_number
 * @property CarbonInterface $issued_date
 * @property string|null $bku_date_label
 * @property string|null $payment_date_label
 * @property string|null $basis_sender
 * @property string|null $basis_number
 * @property CarbonInterface|null $basis_date
 * @property string|null $basis_subject
 * @property string $activity_name
 * @property string|null $academic_year
 * @property string|null $purpose_override
 * @property string $departure_place
 * @property int|null $destination_id
 * @property string $destination_name
 * @property string|null $destination_address
 * @property string $destination_city
 * @property string|null $destination_regency
 * @property int|null $travel_rate_id
 * @property string $transport_mode
 * @property CarbonInterface $departure_date
 * @property CarbonInterface $return_date
 * @property int $duration_days
 * @property string|null $event_time
 * @property bool $show_arrival_box
 * @property int|null $budget_account_id
 * @property string|null $budget_agency
 * @property string|null $budget_account
 * @property string|null $other_notes
 * @property string|null $result_notes
 * @property array<int, array<string, mixed>>|null $transit_stops
 * @property int|null $initial_paid_amount
 * @property string|null $daily_allowance_note
 * @property string|null $accommodation_note
 * @property string|null $transport_note
 * @property array<string, string|null>|null $signer_snapshot
 * @property SppdStatus $status
 * @property int|null $created_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Collection<int, SppdParticipant> $participants
 * @property-read TravelRate|null $travelRate
 * @property-read int $total_daily_allowance
 * @property-read int $total_pocket_money
 * @property-read int $total_accommodation
 * @property-read int $total_transport
 * @property-read int $total_representation
 * @property-read int $grand_total
 * @property-read int $effective_initial_paid
 * @property-read int $remaining_amount
 * @property-read SppdParticipant|null $coordinator
 */
#[Fillable([
    'sequence_number',
    'classification_code_id',
    'classification_code',
    'letter_number',
    'sheet_number',
    'issued_date',
    'bku_date_label',
    'payment_date_label',
    'basis_sender',
    'basis_number',
    'basis_date',
    'basis_subject',
    'activity_name',
    'academic_year',
    'purpose_override',
    'departure_place',
    'destination_id',
    'destination_name',
    'destination_address',
    'destination_city',
    'destination_regency',
    'travel_rate_id',
    'transport_mode',
    'departure_date',
    'return_date',
    'duration_days',
    'event_time',
    'show_arrival_box',
    'budget_account_id',
    'budget_agency',
    'budget_account',
    'other_notes',
    'result_notes',
    'transit_stops',
    'initial_paid_amount',
    'daily_allowance_note',
    'accommodation_note',
    'transport_note',
    'signer_snapshot',
    'status',
    'created_by',
])]
class Sppd extends Model
{
    /** @use HasFactory<SppdFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(static function (self $sppd): void {
            if ($sppd->getAttribute('departure_date') !== null && $sppd->getAttribute('return_date') !== null) {
                $days = (int) $sppd->departure_date->diffInDays($sppd->return_date, false) + 1;
                $sppd->duration_days = max(1, $days);
            }

            if (blank($sppd->letter_number) && filled($sppd->sequence_number) && filled($sppd->classification_code)) {
                $sppd->letter_number = self::composeLetterNumber(
                    $sppd->sequence_number,
                    $sppd->classification_code,
                    SchoolSetting::current()->school_code,
                );
            }

            if (empty($sppd->signer_snapshot)) {
                $sppd->signer_snapshot = SchoolSetting::current()->toSignerSnapshot();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'basis_date' => 'date',
            'departure_date' => 'date',
            'return_date' => 'date',
            'duration_days' => 'integer',
            'show_arrival_box' => 'boolean',
            'initial_paid_amount' => 'integer',
            'transit_stops' => 'array',
            'signer_snapshot' => 'array',
            'status' => SppdStatus::class,
        ];
    }

    public static function composeLetterNumber(string $sequenceNumber, string $classificationCode, string $schoolCode): string
    {
        return trim($sequenceNumber).'/'.trim($classificationCode).'/'.trim($schoolCode);
    }

    public static function nextSequenceNumber(): string
    {
        $latest = self::query()
            ->orderByDesc('id')
            ->value('sequence_number');

        if (is_string($latest) && is_numeric($latest)) {
            return (string) ((int) $latest + 1);
        }

        return '1';
    }

    /**
     * @return HasMany<SppdParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(SppdParticipant::class)->orderBy('sort_order');
    }

    /**
     * @return BelongsTo<ClassificationCode, $this>
     */
    public function classificationCode(): BelongsTo
    {
        return $this->belongsTo(ClassificationCode::class);
    }

    /**
     * @return BelongsTo<Destination, $this>
     */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    /**
     * @return BelongsTo<TravelRate, $this>
     */
    public function travelRate(): BelongsTo
    {
        return $this->belongsTo(TravelRate::class);
    }

    /**
     * @return BelongsTo<BudgetAccount, $this>
     */
    public function budgetAccount(): BelongsTo
    {
        return $this->belongsTo(BudgetAccount::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return Attribute<int, never>
     */
    protected function totalDailyAllowance(): Attribute
    {
        return Attribute::get(fn (): int => (int) $this->participants->sum('daily_total'));
    }

    /**
     * @return Attribute<int, never>
     */
    protected function totalPocketMoney(): Attribute
    {
        return Attribute::get(fn (): int => (int) $this->participants->sum('pocket_money_total'));
    }

    /**
     * @return Attribute<int, never>
     */
    protected function totalAccommodation(): Attribute
    {
        return Attribute::get(fn (): int => (int) $this->participants->sum('accommodation_total'));
    }

    /**
     * @return Attribute<int, never>
     */
    protected function totalTransport(): Attribute
    {
        return Attribute::get(fn (): int => (int) $this->participants->sum('transport_cost'));
    }

    /**
     * @return Attribute<int, never>
     */
    protected function totalRepresentation(): Attribute
    {
        return Attribute::get(fn (): int => (int) $this->participants->sum('representation_cost'));
    }

    /**
     * @return Attribute<int, never>
     */
    protected function grandTotal(): Attribute
    {
        return Attribute::get(fn (): int => (int) $this->participants->sum('total_cost'));
    }

    /**
     * @return Attribute<int, never>
     */
    protected function effectiveInitialPaid(): Attribute
    {
        return Attribute::get(fn (): int => $this->initial_paid_amount ?? $this->grand_total);
    }

    /**
     * @return Attribute<int, never>
     */
    protected function remainingAmount(): Attribute
    {
        return Attribute::get(fn (): int => $this->grand_total - $this->effective_initial_paid);
    }

    /**
     * @return Attribute<SppdParticipant|null, never>
     */
    protected function coordinator(): Attribute
    {
        return Attribute::get(function (): ?SppdParticipant {
            return $this->participants->firstWhere('is_coordinator', true)
                ?? $this->participants->first();
        });
    }

    public function signer(string $key, ?string $fallback = null): ?string
    {
        $snapshot = $this->signer_snapshot ?? [];

        if (array_key_exists($key, $snapshot) && filled($snapshot[$key])) {
            return (string) $snapshot[$key];
        }

        return $fallback;
    }

    public function formattedActivityClause(): string
    {
        if (filled($this->purpose_override)) {
            return $this->purpose_override;
        }

        $text = 'kegiatan '.lcfirst(trim($this->activity_name));

        if (filled($this->academic_year)) {
            $text .= ' tahun pelajaran '.$this->academic_year;
        }

        return $text;
    }

    public function formattedActivityHeading(): string
    {
        $text = 'Kegiatan '.ucfirst(trim($this->activity_name));

        if (filled($this->academic_year)) {
            $text .= ' tahun Pelajaran '.$this->academic_year;
        }

        return $text;
    }

    public function formattedScheduleLabel(): string
    {
        $start = $this->departure_date->copy()->locale('id');
        $end = $this->return_date->copy()->locale('id');

        if ($start->isSameDay($end)) {
            return $start->translatedFormat('l, d F Y');
        }

        return $start->translatedFormat('l, d F Y').' s.d. '.$end->translatedFormat('l, d F Y');
    }

    public function formattedDestinationRegion(): string
    {
        return filled($this->destination_regency)
            ? $this->destination_regency
            : $this->destination_city;
    }

    public function formattedBkuPeriod(): string
    {
        if (filled($this->bku_date_label)) {
            return $this->bku_date_label;
        }

        return $this->departure_date->copy()->locale('id')->translatedFormat('F Y');
    }

    public function hasBasis(): bool
    {
        return filled($this->basis_sender)
            || filled($this->basis_number)
            || $this->getAttribute('basis_date') !== null
            || filled($this->basis_subject);
    }

    public function formattedBasisText(): string
    {
        if (! $this->hasBasis()) {
            return '';
        }

        $parts = [];

        if (filled($this->basis_sender)) {
            $sender = trim($this->basis_sender);
            $parts[] = str_starts_with(mb_strtolower($sender), 'surat') ? $sender : 'Surat '.$sender;
        } else {
            $parts[] = 'Surat';
        }

        if (filled($this->basis_number)) {
            $parts[] = 'Nomor '.trim($this->basis_number);
        }

        if ($this->getAttribute('basis_date') !== null) {
            $parts[] = 'tanggal '.$this->basis_date->copy()->locale('id')->translatedFormat('d F Y');
        }

        if (filled($this->basis_subject)) {
            $parts[] = 'perihal '.trim($this->basis_subject);
        }

        return implode(' ', $parts).'.';
    }

    public function formattedPaymentPeriod(): string
    {
        if (filled($this->payment_date_label)) {
            return $this->payment_date_label;
        }

        return $this->formattedBkuPeriod();
    }
}
