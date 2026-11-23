<?php

namespace App\Models;

use App\Enums\EmploymentStatus;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $nip
 * @property EmploymentStatus|null $employment_status
 * @property string|null $rank
 * @property string|null $grade
 * @property string|null $position
 * @property string|null $travel_cost_level
 * @property string|null $signature_image
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $rank_grade
 */
#[Fillable([
    'name',
    'nip',
    'employment_status',
    'rank',
    'grade',
    'position',
    'travel_cost_level',
    'signature_image',
    'is_active',
])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'employment_status' => EmploymentStatus::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return Attribute<string, never>
     */
    protected function rankGrade(): Attribute
    {
        return Attribute::get(function (): string {
            $parts = array_filter([
                $this->rank,
                $this->grade,
            ], static fn (?string $value): bool => filled($value));

            return implode(', ', $parts);
        });
    }

    /**
     * @return HasMany<SppdParticipant, $this>
     */
    public function sppdParticipants(): HasMany
    {
        return $this->hasMany(SppdParticipant::class);
    }
}
