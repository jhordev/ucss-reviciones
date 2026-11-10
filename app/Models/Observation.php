<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\ObservationStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ObservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property int $id
 * @property int $course_id
 * @property int $review_id
 * @property int|null $criterion_id
 * @property int|null $week_number
 * @property string $description
 * @property ObservationStatus $status
 * @property int|null $created_by
 * @property CarbonImmutable|null $resolved_at
 * @property int|null $resolved_in_review_id
 */
#[Fillable([
    'course_id',
    'review_id',
    'criterion_id',
    'week_number',
    'description',
    'status',
    'created_by',
    'resolved_at',
    'resolved_in_review_id',
])]
class Observation extends Model
{
    /** @use HasFactory<ObservationFactory> */
    use Auditable, HasFactory;

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Review where the observation was raised.
     *
     * @return BelongsTo<Review, $this>
     */
    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    /**
     * @return BelongsTo<Criterion, $this>
     */
    public function criterion(): BelongsTo
    {
        return $this->belongsTo(Criterion::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<Review, $this>
     */
    public function resolvedInReview(): BelongsTo
    {
        return $this->belongsTo(Review::class, 'resolved_in_review_id');
    }

    /**
     * @return HasMany<ObservationFollowUp, $this>
     */
    public function followUps(): HasMany
    {
        return $this->hasMany(ObservationFollowUp::class)->latest('id');
    }

    /**
     * @return MorphMany<Evidence, $this>
     */
    public function evidences(): MorphMany
    {
        return $this->morphMany(Evidence::class, 'evidenceable');
    }

    /**
     * Observations that still need verification in later reviews.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereIn('status', ObservationStatus::openValues());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ObservationStatus::class,
            'week_number' => 'integer',
            'resolved_at' => 'datetime',
        ];
    }
}
