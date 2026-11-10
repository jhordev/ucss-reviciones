<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\AcademicPeriodStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ReviewStageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $academic_period_id
 * @property int $number
 * @property string $name
 * @property int $start_week
 * @property int $end_week
 * @property CarbonImmutable|null $opens_on
 * @property CarbonImmutable|null $closes_on
 */
#[Fillable(['academic_period_id', 'number', 'name', 'start_week', 'end_week', 'opens_on', 'closes_on'])]
class ReviewStage extends Model
{
    /** @use HasFactory<ReviewStageFactory> */
    use Auditable, HasFactory;

    /**
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class);
    }

    /**
     * Criteria fully evaluated in this stage.
     *
     * @return BelongsToMany<Criterion, $this>
     */
    public function criteria(): BelongsToMany
    {
        return $this->belongsToMany(Criterion::class);
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Reviewers can start reviews while today is inside the stage dates.
     */
    public function isOpen(): bool
    {
        $today = today();

        return ($this->opens_on === null || $this->opens_on->lte($today))
            && ($this->closes_on === null || $this->closes_on->gte($today));
    }

    /**
     * The stage closing date has passed.
     */
    public function hasClosed(): bool
    {
        return $this->closes_on !== null && $this->closes_on->lt(today());
    }

    /**
     * Stages whose opening date has arrived, in periods that are not closed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function opened(Builder $query): void
    {
        $query->whereNotNull('opens_on')
            ->whereDate('opens_on', '<=', today())
            ->whereHas('academicPeriod', fn (Builder $query) => $query->where('status', '!=', AcademicPeriodStatus::Closed));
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
            'opens_on' => 'date',
            'closes_on' => 'date',
        ];
    }
}
