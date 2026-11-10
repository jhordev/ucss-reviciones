<?php

namespace App\Models;

use Database\Factories\RatingScaleOptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['rating_scale_id', 'label', 'value', 'sort_order'])]
class RatingScaleOption extends Model
{
    /** @use HasFactory<RatingScaleOptionFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<RatingScale, $this>
     */
    public function ratingScale(): BelongsTo
    {
        return $this->belongsTo(RatingScale::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'float',
            'sort_order' => 'integer',
        ];
    }
}
