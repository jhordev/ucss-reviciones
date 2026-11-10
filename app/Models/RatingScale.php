<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\RatingScaleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'is_active'])]
class RatingScale extends Model
{
    /** @use HasFactory<RatingScaleFactory> */
    use Auditable, HasFactory;

    /**
     * @return HasMany<RatingScaleOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(RatingScaleOption::class)->orderBy('sort_order')->orderBy('value');
    }

    /**
     * @return HasMany<Criterion, $this>
     */
    public function criteria(): HasMany
    {
        return $this->hasMany(Criterion::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
