<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\ObservationStatus;
use App\Enums\ReviewStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Monitoring of one course during one review stage.
 *
 * @property int $id
 * @property int $course_id
 * @property int $review_stage_id
 * @property int|null $reviewer_id
 * @property int|null $learning_unit_id
 * @property string|null $learning_unit_name
 * @property string|null $learning_outcome
 * @property int|null $enrolled_students
 * @property string|null $general_observation
 * @property ReviewStatus $status
 * @property CarbonImmutable|null $reviewed_at
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $completed_at
 * @property float|null $score
 * @property float|null $compliance_percentage
 */
#[Fillable([
    'course_id',
    'review_stage_id',
    'reviewer_id',
    'learning_unit_id',
    'learning_unit_name',
    'learning_outcome',
    'reviewed_at',
    'enrolled_students',
    'general_observation',
    'status',
    'started_at',
    'completed_at',
    'score',
    'compliance_percentage',
])]
class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use Auditable, HasFactory;

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<ReviewStage, $this>
     */
    public function reviewStage(): BelongsTo
    {
        return $this->belongsTo(ReviewStage::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /**
     * @return BelongsTo<LearningUnit, $this>
     */
    public function learningUnit(): BelongsTo
    {
        return $this->belongsTo(LearningUnit::class);
    }

    /**
     * @return HasMany<ReviewItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ReviewItem::class);
    }

    /**
     * Observations created during this review.
     *
     * @return HasMany<Observation, $this>
     */
    public function observations(): HasMany
    {
        return $this->hasMany(Observation::class);
    }

    /**
     * Files attached to the review as a whole.
     *
     * @return MorphMany<Evidence, $this>
     */
    public function evidences(): MorphMany
    {
        return $this->morphMany(Evidence::class, 'evidenceable');
    }

    /**
     * Observations of earlier stages of the same course that this review must verify:
     * the ones still open plus those already followed up in this review.
     *
     * @return Builder<Observation>
     */
    public function observationsToVerify(): Builder
    {
        $stageNumber = $this->reviewStage->number;

        return Observation::query()
            ->where('course_id', $this->course_id)
            ->whereHas('review.reviewStage', fn (Builder $query) => $query->where('number', '<', $stageNumber))
            ->where(fn (Builder $query) => $query
                ->whereIn('status', ObservationStatus::openValues())
                ->orWhereHas('followUps', fn (Builder $query) => $query->where('review_id', $this->id)));
    }

    /**
     * @return HasMany<MoodleSyncRun, $this>
     */
    public function moodleSyncRuns(): HasMany
    {
        return $this->hasMany(MoodleSyncRun::class)->latest('id');
    }

    public function isCompleted(): bool
    {
        return $this->status === ReviewStatus::Completed;
    }

    /**
     * Recompute the weighted score and compliance percentage from the rated items.
     *
     * Compliance = Σ(weight × value) / Σ(weight × highest scale value) of the rated items.
     */
    public function recalculateScore(): void
    {
        $rated = $this->items()->whereNotNull('final_value')->get();

        $score = $rated->sum(fn (ReviewItem $item): float => $item->weight * (float) $item->final_value);
        $maximum = $rated->sum(fn (ReviewItem $item): float => $item->weight * $item->maxValue());

        $this->update([
            'score' => $rated->isEmpty() ? null : round($score, 2),
            'compliance_percentage' => $maximum > 0 ? round($score / $maximum * 100, 2) : null,
        ]);
    }

    /**
     * Reasons why the review cannot be closed yet. Empty when it can be closed.
     *
     * @return list<string>
     */
    public function closingIssues(): array
    {
        if ($this->status === ReviewStatus::Pending) {
            return ['La revisión aún no ha comenzado.'];
        }

        $issues = [];

        $pending = $this->items()
            ->whereNull('final_value')
            ->whereHas('criterion', fn ($query) => $query->where('is_required', true))
            ->pluck('criterion_code');

        if ($pending->isNotEmpty()) {
            $issues[] = 'Faltan calificar los criterios obligatorios: '.$pending->implode(', ').'.';
        }

        $unverified = $this->observationsToVerify()
            ->whereDoesntHave('followUps', fn (Builder $query) => $query->where('review_id', $this->id))
            ->count();

        if ($unverified > 0) {
            $issues[] = "Registra el seguimiento de {$unverified} observación(es) de etapas anteriores.";
        }

        if ($this->reviewed_at === null) {
            $issues[] = 'Indica la fecha y hora de la revisión.';
        }

        if (blank($this->general_observation)) {
            $issues[] = 'Escribe las observaciones para el docente.';
        }

        return $issues;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReviewStatus::class,
            'reviewed_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'enrolled_students' => 'integer',
            'score' => 'float',
            'compliance_percentage' => 'float',
        ];
    }
}
