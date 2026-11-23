<?php

namespace App\Models;

use Database\Factories\BudgetAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $agency
 * @property string $account_code
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'agency',
    'account_code',
    'name',
])]
class BudgetAccount extends Model
{
    /** @use HasFactory<BudgetAccountFactory> */
    use HasFactory;

    /**
     * @return HasMany<Sppd, $this>
     */
    public function sppds(): HasMany
    {
        return $this->hasMany(Sppd::class);
    }
}
