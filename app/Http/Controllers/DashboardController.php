<?php

namespace App\Http\Controllers;

use App\Actions\Reports\BuildMonitoringSummary;
use App\Enums\AcademicPeriodStatus;
use App\Enums\ReviewStatus;
use App\Models\AcademicPeriod;
use App\Models\Campus;
use App\Models\Course;
use App\Models\Program;
use App\Models\Review;
use App\Models\ReviewStage;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Monitoring indicators of a period plus the reviews to work on now.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, BuildMonitoringSummary $buildMonitoringSummary): Response
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->can('view-reports')) {
            return Inertia::render('dashboard', ['scope' => 'none']);
        }

        $periods = AcademicPeriod::query()->orderByDesc('starts_on')->get(['id', 'code', 'name', 'status']);
        $period = $periods->firstWhere('id', $request->integer('period'))
            ?? $periods->firstWhere('status', AcademicPeriodStatus::Active)
            ?? $periods->first();

        $campusId = $request->integer('campus') ?: null;
        $programId = $request->integer('program') ?: null;

        ['courses' => $courses, 'stages' => $stages, 'summary' => $summary] = $buildMonitoringSummary->handle($user, $period, $campusId, $programId);

        return Inertia::render('dashboard', [
            'scope' => match (true) {
                $user->isAdmin() => 'all',
                $user->isCoordinator() => 'program',
                default => 'mine',
            },
            'scopeLabel' => $user->isCoordinator() ? $user->coordinationLabel() : null,
            'periods' => $periods->map(fn (AcademicPeriod $item): array => ['value' => $item->id, 'label' => "{$item->code} · {$item->name}"]),
            'period' => $period?->only(['id', 'code', 'name']),
            'campuses' => $user->isAdmin()
                ? Campus::query()->orderBy('name')->get(['id', 'name'])->map(fn (Campus $campus): array => ['value' => $campus->id, 'label' => $campus->name])
                : [],
            'programs' => $user->isAdmin()
                ? Program::query()->orderBy('name')->get(['id', 'name'])->map(fn (Program $program): array => ['value' => $program->id, 'label' => $program->name])
                : [],
            'filters' => ['campus' => $campusId, 'program' => $programId],
            ...$summary,
            'upcoming' => $user->isCoordinator() ? [] : $this->upcoming($courses, $stages),
        ]);
    }

    /**
     * Reviews to work on now: started ones first, then pending ones of open stages.
     *
     * @param  EloquentCollection<int, Course>  $courses
     * @param  EloquentCollection<int, ReviewStage>  $stages
     * @return array<int, array{review_id: int, course_id: int, stage_id: int, course: string, stage: int, status: string, closes_on: string|null}>
     */
    private function upcoming(EloquentCollection $courses, EloquentCollection $stages): array
    {
        $openStages = $stages->filter(fn (ReviewStage $stage): bool => $stage->isOpen())->keyBy('id');

        return $courses
            ->flatMap(fn (Course $course) => $course->reviews
                ->filter(fn (Review $review): bool => $review->status === ReviewStatus::InProgress
                    || ($review->status === ReviewStatus::Pending && $openStages->has($review->review_stage_id)))
                ->map(fn (Review $review): array => [
                    'review_id' => $review->id,
                    'course_id' => $course->id,
                    'stage_id' => $review->review_stage_id,
                    'course' => "{$course->subject->name} · {$course->section}",
                    'stage' => $stages->firstWhere('id', $review->review_stage_id)->number ?? 0,
                    'status' => $review->status->value,
                    'closes_on' => $stages->firstWhere('id', $review->review_stage_id)?->closes_on?->toDateString(),
                ]))
            ->sortBy(fn (array $row): string => ($row['status'] === 'in_progress' ? '0' : '1').($row['closes_on'] ?? '9999'))
            ->take(8)
            ->values()
            ->all();
    }
}
