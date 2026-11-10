<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\SyllabusFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['course_id', 'version', 'file_path', 'original_name', 'notes', 'is_current', 'uploaded_by'])]
class Syllabus extends Model
{
    /** @use HasFactory<SyllabusFactory> */
    use Auditable, HasFactory;

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @return HasMany<LearningUnit, $this>
     */
    public function learningUnits(): HasMany
    {
        return $this->hasMany(LearningUnit::class)->orderBy('number');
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
            'version' => 'integer',
            'is_current' => 'boolean',
        ];
    }
}
