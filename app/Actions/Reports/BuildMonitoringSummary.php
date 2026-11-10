<?php

namespace App\Actions\Reports;

use App\Enums\ObservationStatus;
use App\Enums\ReviewStatus;
use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\Observation;
use App\Models\Review;
use App\Models\ReviewItem;
use App\Models\ReviewStage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Monitoring indicators of a period, shared by the dashboard and the consolidated report.
 *
 * Administrators get every course; reviewers only the courses of their campuses.
 * Compliance averages only use closed reviews.
 */
class BuildMonitoringSummary
{
    /**
     * @return array{courses: EloquentCollection<int, Course>, stages: EloquentCollection<int, ReviewStage>, summary: array<string, mixed>}
     */
    public function handle(User $user, ?AcademicPeriod $period, ?int $campusId = null, ?int $programId = null): array
    {
        $courses = Course::query()
            ->where('academic_period_id', $period->id ?? 0)
            ->reviewableBy($user)
            ->when($campusId !== null, fn (Builder $query) => $query->where('campus_id', $campusId))
            ->when($programId !== null, fn (Builder $query) => $query->where('program_id', $programId))
            ->with([
                'subject:id,name',
                'campus:id,name',
                'program:id,name',
                'teacher:id,first_name,last_name',
                'campus.reviewers:id,name',
                'reviews:id,course_id,review_stage_id,reviewer_id,status,compliance_percentage',
            ])
            ->get();

        $stages = $period?->reviewStages()->orderBy('number')->get() ?? new EloquentCollection;
        $reviews = $courses->flatMap(fn (Course $course) => $course->reviews);
        $completed = $reviews->filter(fn (Review $review): bool => $review->isCompleted());
        $closedStageIds = $stages->filter(fn (ReviewStage $stage): bool => $stage->hasClosed())->modelKeys();

        $isOverdue = fn (Review $review): bool => $review->status === ReviewStatus::Pending
            && in_array($review->review_stage_id, $closedStageIds, true);

        $observations = Observation::query()->whereIn('course_id', $courses->modelKeys());

        return [
            'courses' => $courses,
            'stages' => $stages,
            'summary' => [
                'totals' => [
                    'courses' => $courses->count(),
                    'completed' => $completed->count(),
                    'in_progress' => $reviews->where('status', ReviewStatus::InProgress)->count(),
                    'pending' => $reviews->filter(fn (Review $review): bool => $review->status === ReviewStatus::Pending && ! $isOverdue($review))->count(),
                    'overdue' => $reviews->filter($isOverdue)->count(),
                    'average_compliance' => $this->average($completed),
                    'open_observations' => (clone $observations)->whereIn('status', ObservationStatus::openValues())->count(),
                    'resolved_observations' => (clone $observations)->where('status', ObservationStatus::Resolved)->count(),
                ],
                'stages' => $stages->map(function (ReviewStage $stage) use ($reviews, $isOverdue, $courses): array {
                    $stageReviews = $reviews->where('review_stage_id', $stage->id);

                    return [
                        'id' => $stage->id,
                        'number' => $stage->number,
                        'name' => $stage->name,
                        'opens_on' => $stage->opens_on?->toDateString(),
                        'closes_on' => $stage->closes_on?->toDateString(),
                        'is_open' => $stage->isOpen(),
                        'has_closed' => $stage->hasClosed(),
                        'courses' => $courses->count(),
                        'completed' => $stageReviews->where('status', ReviewStatus::Completed)->count(),
                        'in_progress' => $stageReviews->where('status', ReviewStatus::InProgress)->count(),
                        'pending' => $stageReviews->filter(fn (Review $review): bool => $review->status === ReviewStatus::Pending && ! $isOverdue($review))->count(),
                        'overdue' => $stageReviews->filter($isOverdue)->count(),
                        'average_compliance' => $this->average($stageReviews->where('status', ReviewStatus::Completed)),
                    ];
                })->all(),
                'byCampus' => $this->groupCompliance($courses, fn (Course $course): string => $course->campus->name),
                'byProgram' => $this->groupCompliance($courses, fn (Course $course): string => $course->program->name),
                'byTeacher' => $this->teacherEvolution($courses, $stages),
                'criteria' => $this->criteriaCompliance($completed->pluck('id')->all()),
                'reviewers' => $user->isAdmin() ? $this->reviewerWorkload($courses, $isOverdue) : [],
            ],
        ];
    }

    /**
     * @param  Collection<int, Review>  $reviews
     */
    public function average(Collection $reviews): ?float
    {
        $values = $reviews->pluck('compliance_percentage')->filter(fn ($value): bool => $value !== null);

        return $values->isEmpty() ? null : round((float) $values->avg(), 1);
    }

    /**
     * Average compliance of closed reviews grouped by a course attribute.
     *
     * @param  EloquentCollection<int, Course>  $courses
     * @param  callable(Course): string  $groupBy
     * @return array<int, array{label: string, average: float|null, reviews: int, courses: int}>
     */
    private function groupCompliance(EloquentCollection $courses, callable $groupBy): array
    {
        return $courses->groupBy($groupBy)
            ->map(function (Collection $group, string $label): array {
                $completed = $group->flatMap(fn (Course $course) => $course->reviews)
                    ->filter(fn (Review $review): bool => $review->isCompleted());

                return [
                    'label' => $label,
                    'average' => $this->average($completed),
                    'reviews' => $completed->count(),
                    'courses' => $group->count(),
                ];
            })
            ->sortBy('label')
            ->values()
            ->all();
    }

    /**
     * Compliance of each teacher per stage, to follow the evolution between reviews.
     *
     * @param  EloquentCollection<int, Course>  $courses
     * @param  EloquentCollection<int, ReviewStage>  $stages
     * @return array<int, array{teacher: string, courses: int, stages: array<int, float|null>, average: float|null}>
     */
    private function teacherEvolution(EloquentCollection $courses, EloquentCollection $stages): array
    {
        return $courses->groupBy(fn (Course $course): string => $course->teacher->full_name ?? 'Sin docente')
            ->map(function (Collection $group, string $teacher) use ($stages): array {
                $completed = $group->flatMap(fn (Course $course) => $course->reviews)
                    ->filter(fn (Review $review): bool => $review->isCompleted());

                return [
                    'teacher' => $teacher,
                    'courses' => $group->count(),
                    'stages' => $stages->mapWithKeys(fn (ReviewStage $stage): array => [
                        $stage->id => $this->average($completed->where('review_stage_id', $stage->id)),
                    ])->all(),
                    'average' => $this->average($completed),
                ];
            })
            ->sortBy(fn (array $row): float => $row['average'] ?? 101)
            ->values()
            ->all();
    }

    /**
     * Criteria ordered from the least to the most complied, over closed reviews.
     *
     * @param  array<int, int>  $reviewIds
     * @return array<int, array{code: string, name: string, average: float, below_max: int, rated: int}>
     */
    private function criteriaCompliance(array $reviewIds): array
    {
        if ($reviewIds === []) {
            return [];
        }

        return ReviewItem::query()
            ->whereIn('review_id', $reviewIds)
            ->whereNotNull('final_value')
            ->get(['id', 'criterion_code', 'criterion_name', 'final_value', 'scale_snapshot'])
            ->groupBy('criterion_code')
            ->map(function (Collection $items, string $code): array {
                $ratios = $items->map(fn (ReviewItem $item): float => $item->maxValue() > 0
                    ? (float) $item->final_value / $item->maxValue()
                    : 0.0);

                return [
                    'code' => $code,
                    'name' => $items->last()->criterion_name,
                    'average' => round((float) $ratios->avg() * 100, 1),
                    'below_max' => $ratios->filter(fn (float $ratio): bool => $ratio < 1)->count(),
                    'rated' => $items->count(),
                ];
            })
            ->sortBy('average')
            ->values()
            ->all();
    }

    /**
     * Review progress of each campus and the reviewers assigned to it.
     *
     * @param  EloquentCollection<int, Course>  $courses
     * @param  callable(Review): bool  $isOverdue
     * @return array<int, array{reviewer: string, courses: int, completed: int, in_progress: int, pending: int, overdue: int}>
     */
    private function reviewerWorkload(EloquentCollection $courses, callable $isOverdue): array
    {
        return $courses->groupBy(function (Course $course): string {
            $reviewers = $course->campus->reviewers->pluck('name')->sort()->join(', ');

            return $course->campus->name.' · '.($reviewers !== '' ? $reviewers : 'Sin revisores');
        })
            ->map(function (Collection $group, string $reviewer) use ($isOverdue): array {
                $reviews = $group->flatMap(fn (Course $course) => $course->reviews);

                return [
                    'reviewer' => $reviewer,
                    'courses' => $group->count(),
                    'completed' => $reviews->where('status', ReviewStatus::Completed)->count(),
                    'in_progress' => $reviews->where('status', ReviewStatus::InProgress)->count(),
                    'pending' => $reviews->filter(fn (Review $review): bool => $review->status === ReviewStatus::Pending && ! $isOverdue($review))->count(),
                    'overdue' => $reviews->filter($isOverdue)->count(),
                ];
            })
            ->sortByDesc('overdue')
            ->values()
            ->all();
    }
}
