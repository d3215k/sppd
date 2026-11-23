<?php

namespace App\Models;

use Database\Factories\ClassificationCodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'code',
    'name',
    'description',
])]
class ClassificationCode extends Model
{
    /** @use HasFactory<ClassificationCodeFactory> */
    use HasFactory;

    /**
     * @return HasMany<Sppd, $this>
     */
    public function sppds(): HasMany
    {
        return $this->hasMany(Sppd::class);
    }
}
