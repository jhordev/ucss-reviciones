<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\WeeklyContentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['syllabus_id', 'learning_unit_id', 'week_number', 'topic', 'planned_activities', 'expected_resources'])]
class WeeklyContent extends Model
{
    /** @use HasFactory<WeeklyContentFactory> */
    use Auditable, HasFactory;

    /**
     * @return BelongsTo<Syllabus, $this>
     */
    public function syllabus(): BelongsTo
    {
        return $this->belongsTo(Syllabus::class);
    }

    /**
     * @return BelongsTo<LearningUnit, $this>
     */
    public function learningUnit(): BelongsTo
    {
        return $this->belongsTo(LearningUnit::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['week_number' => 'integer'];
    }
}
