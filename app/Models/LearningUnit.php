<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\LearningUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['syllabus_id', 'number', 'name', 'learning_outcome', 'start_week', 'end_week'])]
class LearningUnit extends Model
{
    /** @use HasFactory<LearningUnitFactory> */
    use Auditable, HasFactory;

    /**
     * @return BelongsTo<Syllabus, $this>
     */
    public function syllabus(): BelongsTo
    {
        return $this->belongsTo(Syllabus::class);
    }

    /**
     * @return HasMany<WeeklyContent, $this>
     */
    public function weeklyContents(): HasMany
    {
        return $this->hasMany(WeeklyContent::class)->orderBy('week_number');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'start_week' => 'integer',
            'end_week' => 'integer',
        ];
    }
}
