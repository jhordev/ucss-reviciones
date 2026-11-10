<?php

namespace App\Models;

use App\Enums\MoodleSyncStatus;
use Carbon\CarbonImmutable;
use Database\Factories\MoodleSyncRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One reading of a Moodle course to propose ratings for a review.
 *
 * @property int $id
 * @property int $course_id
 * @property int|null $review_id
 * @property int|null $triggered_by
 * @property MoodleSyncStatus $status
 * @property int $attempts
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $finished_at
 * @property array<string, mixed>|null $summary
 * @property string|null $error
 */
#[Fillable(['course_id', 'review_id', 'triggered_by', 'status', 'attempts', 'started_at', 'finished_at', 'summary', 'error'])]
class MoodleSyncRun extends Model
{
    /** @use HasFactory<MoodleSyncRunFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<Review, $this>
     */
    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MoodleSyncStatus::class,
            'attempts' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'summary' => 'array',
        ];
    }
}
