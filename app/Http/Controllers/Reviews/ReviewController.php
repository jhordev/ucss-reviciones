<?php

namespace App\Http\Controllers\Reviews;

use App\Actions\Reviews\OpenReview;
use App\Enums\AcademicPeriodStatus;
use App\Enums\ObservationStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reviews\ReviewRequest;
use App\Models\AcademicPeriod;
use App\Models\AuditLog;
use App\Models\Campus;
use App\Models\Course;
use App\Models\Evidence;
use App\Models\LearningUnit;
use App\Models\MoodleSyncRun;
use App\Models\Observation;
use App\Models\ObservationFollowUp;
use App\Models\Review;
use App\Models\ReviewItem;
use App\Models\ReviewStage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    /**
     * Courses to monitor in a period with the state of each stage review.
     */
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $periods = AcademicPeriod::query()->orderByDesc('starts_on')->get(['id', 'code', 'name', 'status']);
        $period = $periods->firstWhere('id', $request->integer('period'))
            ?? $periods->firstWhere('status', AcademicPeriodStatus::Active)
            ?? $periods->first();

        $search = $request->string('search')->trim()->toString();
        $campusId = $request->integer('campus') ?: null;

        $stages = $period?->reviewStages()->withCount('criteria')->orderBy('number')->get() ?? collect();

        $courses = Course::query()
            ->where('academic_period_id', $period->id ?? 0)
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->reviewableBy($user)
                ->orWhereHas('reviews', fn (Builder $query) => $query->where('reviewer_id', $user->id))))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('section', 'like', "%{$search}%")
                ->orWhereHas('subject', fn (Builder $query) => $query->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                ->orWhereHas('teacher', fn (Builder $query) => $query->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"))))
            ->when($campusId !== null, fn (Builder $query) => $query->where('campus_id', $campusId))
            ->with([
                'subject:id,code,name,cycle',
                'campus:id,name',
                'campus.reviewers:id,name',
                'teacher:id,first_name,last_name',
                'reviews:id,course_id,review_stage_id,status,compliance_percentage',
            ])
            ->join('subjects', 'subjects.id', '=', 'courses.subject_id')
            ->orderBy('subjects.name')
            ->orderBy('courses.section')
            ->select('courses.*')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Course $course): array => [
                'id' => $course->id,
                'section' => $course->section,
                'subject' => $course->subject->only(['id', 'code', 'name', 'cycle']),
                'campus' => $course->campus->name,
                'teacher' => $course->teacher?->full_name,
                'reviewer' => $course->campus->reviewers->pluck('name')->join(', ') ?: null,
                'can_review' => $user->can('review', $course),
                'reviews' => $course->reviews->mapWithKeys(fn (Review $review): array => [
                    $review->review_stage_id => [
                        'id' => $review->id,
                        'status' => $review->status->value,
                        'compliance_percentage' => $review->compliance_percentage,
                    ],
                ]),
            ]);

        return Inertia::render('reviews/index', [
            'periods' => $periods->map(fn (AcademicPeriod $item): array => ['value' => $item->id, 'label' => "{$item->code} · {$item->name}"]),
            'period' => $period?->only(['id', 'code', 'name']),
            'stages' => $stages->map(fn (ReviewStage $stage): array => [
                ...$stage->only(['id', 'number', 'name', 'start_week', 'end_week', 'criteria_count']),
                'is_open' => $stage->isOpen(),
                'has_closed' => $stage->hasClosed(),
                'opens_on' => $stage->opens_on?->toDateString(),
                'closes_on' => $stage->closes_on?->toDateString(),
            ]),
            'courses' => $courses,
            'campuses' => Campus::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (Campus $campus): array => ['value' => $campus->id, 'label' => $campus->name]),
            'filters' => ['search' => $search, 'campus' => $campusId],
            'statuses' => ReviewStatus::options(),
        ]);
    }

    /**
     * Open the review of a course for a stage, or go to the existing one.
     */
    public function store(Request $request, Course $course, ReviewStage $reviewStage, OpenReview $openReview): RedirectResponse
    {
        Gate::authorize('review', $course);
        abort_unless($reviewStage->academic_period_id === $course->academic_period_id, 404);

        /** @var User $user */
        $user = $request->user();

        $existing = $course->reviews()->where('review_stage_id', $reviewStage->id)->first();

        if ($existing !== null && $existing->status !== ReviewStatus::Pending) {
            return to_route('reviews.show', $existing);
        }

        if (! $reviewStage->criteria()->active()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'La etapa no tiene criterios asignados. Pide al administrador que los configure.']);

            return back();
        }

        if (! $user->isAdmin() && ! $reviewStage->isOpen()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $reviewStage->hasClosed()
                ? 'La etapa ya cerró. Solo un administrador puede iniciar esta revisión.'
                : "La etapa se habilita el {$reviewStage->opens_on?->format('d/m/Y')}."]);

            return back();
        }

        $review = $openReview->handle($course, $reviewStage, $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Revisión de la etapa {$reviewStage->number} iniciada."]);

        return to_route('reviews.show', $review);
    }

    public function show(Request $request, Review $review): Response|RedirectResponse
    {
        Gate::authorize('view', $review);

        if ($review->status === ReviewStatus::Pending) {
            Inertia::flash('toast', ['type' => 'info', 'message' => 'Esta revisión aún no ha comenzado. Usa el botón Comenzar.']);

            return to_route('reviews.index');
        }

        $review->load([
            'course.subject:id,code,name,cycle',
            'course.campus:id,name',
            'course.program:id,name',
            'course.academicPeriod:id,code,name,total_weeks',
            'course.teacher:id,first_name,last_name,email',
            'course.campus.reviewers:id,name',
            'course.currentSyllabus.learningUnits',
            'course.currentSyllabus.weeklyContents',
            'reviewStage',
            'reviewer:id,name',
            'items.criterion:id,is_required,compliance_conditions,required_evidence,moodle_check',
            'items.evaluator:id,name',
            'evidences.uploader:id,name',
        ]);

        $course = $review->course;
        $stage = $review->reviewStage;
        $syllabus = $course->currentSyllabus;

        /** @var User $user */
        $user = $request->user();

        return Inertia::render('reviews/show', [
            'review' => [
                ...$review->only([
                    'id', 'learning_unit_id', 'learning_unit_name', 'learning_outcome', 'enrolled_students',
                    'general_observation', 'score', 'compliance_percentage',
                ]),
                'status' => $review->status->value,
                'status_label' => $review->status->label(),
                'reviewed_at' => $review->reviewed_at?->format('Y-m-d\TH:i'),
                'started_at' => $review->started_at?->toIso8601String(),
                'completed_at' => $review->completed_at?->toIso8601String(),
                'reviewer' => $review->reviewer?->name,
            ],
            'course' => [
                'id' => $course->id,
                'section' => $course->section,
                'moodle_url' => $course->moodle_url,
                'subject' => $course->subject->only(['code', 'name', 'cycle']),
                'campus' => $course->campus->name,
                'program' => $course->program->name,
                'period' => $course->academicPeriod->only(['code', 'name']),
                'teacher' => $course->teacher?->only(['full_name', 'email']),
                'reviewer' => $course->campus->reviewers->pluck('name')->join(', ') ?: null,
            ],
            'stage' => $stage->only(['id', 'number', 'name', 'start_week', 'end_week']),
            'items' => $review->items->map(fn (ReviewItem $item): array => [
                ...$item->only([
                    'id', 'criterion_code', 'criterion_name', 'criterion_description', 'category_name', 'weight',
                    'scale_snapshot', 'automatic_value', 'automatic_details', 'manual_value', 'final_value', 'comment', 'justification',
                ]),
                'source' => $item->source?->value,
                'max_value' => $item->maxValue(),
                'is_required' => $item->criterion->is_required ?? true,
                'compliance_conditions' => $item->criterion?->compliance_conditions,
                'required_evidence' => $item->criterion?->required_evidence,
                'evaluated_by' => $item->evaluator?->name,
                'evaluated_at' => $item->evaluated_at?->toIso8601String(),
            ]),
            'learningUnits' => $syllabus?->learningUnits
                ->map(fn (LearningUnit $unit): array => $unit->only(['id', 'number', 'name', 'learning_outcome', 'start_week', 'end_week'])) ?? [],
            'weeklyContents' => $syllabus?->weeklyContents
                ->whereBetween('week_number', [$stage->start_week, $stage->end_week])
                ->values()
                ->map(fn ($content): array => $content->only(['id', 'week_number', 'topic', 'planned_activities', 'expected_resources'])) ?? [],
            'evidences' => $review->evidences->sortByDesc('id')->values()->map(fn (Evidence $evidence): array => [
                ...$evidence->only(['id', 'original_name', 'url', 'description', 'week_number', 'size']),
                'type' => $evidence->type->value,
                'preview' => $evidence->previewKind(),
                'uploaded_by' => $evidence->uploader?->name,
                'created_at' => $evidence->created_at?->toIso8601String(),
                'can_delete' => $user->can('update', $review) && ($user->isAdmin() || $evidence->uploaded_by === $user->id),
            ]),
            'otherReviews' => $course->reviews()
                ->whereKeyNot($review->id)
                ->with('reviewStage:id,number,name')
                ->get()
                ->sortBy('reviewStage.number')
                ->values()
                ->map(fn (Review $other): array => [
                    'id' => $other->id,
                    'stage' => "Etapa {$other->reviewStage->number}",
                    'status_label' => $other->status->label(),
                    'compliance_percentage' => $other->compliance_percentage,
                ]),
            'observations' => $review->observations()
                ->with(['criterion:id,code,name', 'author:id,name'])
                ->withCount('followUps')
                ->latest('id')
                ->get()
                ->map(fn (Observation $observation): array => [
                    ...$this->observationData($observation),
                    'can_edit' => $user->can('update', $review) && $observation->follow_ups_count === 0,
                ]),
            'observationsToVerify' => $review->observationsToVerify()
                ->with([
                    'criterion:id,code,name',
                    'author:id,name',
                    'review.reviewStage:id,number',
                    'followUps.verifier:id,name',
                    'followUps.review.reviewStage:id,number',
                ])
                ->oldest('id')
                ->get()
                ->map(fn (Observation $observation): array => [
                    ...$this->observationData($observation),
                    'stage' => $observation->review->reviewStage->number,
                    'history' => $observation->followUps->map(fn (ObservationFollowUp $followUp): array => [
                        'id' => $followUp->id,
                        'stage' => $followUp->review?->reviewStage->number,
                        'previous_status_label' => $followUp->previous_status->label(),
                        'new_status' => $followUp->new_status->value,
                        'new_status_label' => $followUp->new_status->label(),
                        'comment' => $followUp->comment,
                        'verified_by' => $followUp->verifier?->name,
                        'created_at' => $followUp->created_at?->toIso8601String(),
                        'is_current_review' => $followUp->review_id === $review->id,
                    ]),
                ]),
            'criterionOptions' => $review->items->map(fn (ReviewItem $item): array => [
                'value' => $item->criterion_id,
                'label' => "{$item->criterion_code} · {$item->criterion_name}",
            ]),
            'followUpStatuses' => array_values(array_filter(
                ObservationStatus::options(),
                fn (array $option): bool => $option['value'] !== ObservationStatus::Pending->value,
            )),
            'moodle' => [
                'configured' => $user->hasMoodleAccount() || filled(config('monitoring.moodle.token')),
                'account' => $user->hasMoodleAccount()
                    ? ['fullname' => $user->moodle_fullname, 'username' => $user->moodle_username, 'connected_at' => $user->moodle_connected_at?->toIso8601String()]
                    : null,
                'course_id' => $course->resolveMoodleCourseId(),
                'checks' => $review->items->filter(fn (ReviewItem $item): bool => $item->criterion?->moodle_check !== null)->count(),
                'runs' => $review->moodleSyncRuns()->with('triggeredBy:id,name')->limit(3)->get()
                    ->map(fn (MoodleSyncRun $run): array => [
                        'id' => $run->id,
                        'status' => $run->status->value,
                        'status_label' => $run->status->label(),
                        'attempts' => $run->attempts,
                        'error' => $run->error,
                        'summary' => $run->summary,
                        'started_at' => $run->started_at->toIso8601String(),
                        'triggered_by' => $run->triggeredBy?->name,
                    ]),
            ],
            'closingIssues' => $review->isCompleted() ? [] : $review->closingIssues(),
            'can' => [
                'update' => $user->can('update', $review),
                'reopen' => $user->can('reopen', $review),
            ],
            'evidenceRules' => [
                'max_kilobytes' => config('monitoring.uploads.max_kilobytes'),
                'mimes' => config('monitoring.uploads.evidence_mimes'),
                'total_weeks' => $course->academicPeriod->total_weeks,
            ],
        ]);
    }

    /**
     * Save the general data of the review (section I of the institutional form).
     */
    public function update(ReviewRequest $request, Review $review): RedirectResponse
    {
        $data = $request->validated();
        $unitId = $request->integer('learning_unit_id') ?: null;

        if ($unitId !== $review->learning_unit_id) {
            $unit = $unitId !== null ? LearningUnit::query()->find($unitId) : null;
            $data['learning_unit_name'] = $unit !== null ? "Unidad {$unit->number}: {$unit->name}" : null;

            if (blank($data['learning_outcome'] ?? null)) {
                $data['learning_outcome'] = $unit?->learning_outcome;
            }
        }

        $review->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Datos generales guardados.']);

        return back();
    }

    /**
     * Close the review. A closed review can no longer be edited.
     */
    public function complete(Review $review): RedirectResponse
    {
        Gate::authorize('update', $review);

        $issues = $review->closingIssues();

        if ($issues !== []) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Aún no se puede cerrar la revisión.']);

            return back()->withErrors(['complete' => implode(' ', $issues)]);
        }

        $review->recalculateScore();
        $review->update(['status' => ReviewStatus::Completed, 'completed_at' => now()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Revisión cerrada con {$review->compliance_percentage}% de cumplimiento."]);

        return back();
    }

    /**
     * Reopen a closed review. Only administrators, with an audited reason.
     */
    public function reopen(Request $request, Review $review): RedirectResponse
    {
        Gate::authorize('reopen', $review);

        $reason = $request->validate(
            ['reason' => ['required', 'string', 'min:10', 'max:1000']],
            [],
            ['reason' => 'motivo'],
        )['reason'];

        $review->update(['status' => ReviewStatus::InProgress, 'completed_at' => null]);
        AuditLog::record('reopened', $review, null, ['reason' => $reason]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Revisión reabierta. El revisor ya puede corregirla.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function observationData(Observation $observation): array
    {
        return [
            'id' => $observation->id,
            'criterion_id' => $observation->criterion_id,
            'criterion' => $observation->criterion?->only(['code', 'name']),
            'week_number' => $observation->week_number,
            'description' => $observation->description,
            'status' => $observation->status->value,
            'status_label' => $observation->status->label(),
            'author' => $observation->author?->name,
            'created_at' => $observation->created_at?->toIso8601String(),
        ];
    }
}
