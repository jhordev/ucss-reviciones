<?php

namespace App\Http\Controllers\Reviews;

use App\Enums\AcademicPeriodStatus;
use App\Enums\ObservationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reviews\ObservationFollowUpRequest;
use App\Http\Requests\Reviews\ObservationRequest;
use App\Models\AcademicPeriod;
use App\Models\Campus;
use App\Models\Observation;
use App\Models\ObservationFollowUp;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Non-compliances raised during a review and their follow-up in later stages.
 */
class ObservationController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $periods = AcademicPeriod::query()->orderByDesc('starts_on')->get(['id', 'code', 'name', 'status']);
        $period = $periods->firstWhere('id', $request->integer('period'))
            ?? $periods->firstWhere('status', AcademicPeriodStatus::Active)
            ?? $periods->first();

        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->toString();
        $campusId = $request->integer('campus') ?: null;

        $observations = Observation::query()
            ->whereHas('course', fn (Builder $query) => $query
                ->where('academic_period_id', $period->id ?? 0)
                ->reviewableBy($user)
                ->when($campusId !== null, fn (Builder $query) => $query->where('campus_id', $campusId))
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('section', 'like', "%{$search}%")
                    ->orWhereHas('subject', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('teacher', fn (Builder $query) => $query->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%")))))
            ->when($status === 'open', fn (Builder $query) => $query->whereIn('status', ObservationStatus::openValues()))
            ->when($status !== '' && $status !== 'open' && ObservationStatus::tryFrom($status) !== null, fn (Builder $query) => $query->where('status', $status))
            ->with([
                'course:id,subject_id,campus_id,teacher_id,section',
                'course.subject:id,name',
                'course.campus:id,name',
                'course.teacher:id,first_name,last_name',
                'review:id,review_stage_id',
                'review.reviewStage:id,number',
                'criterion:id,code,name',
                'resolvedInReview.reviewStage:id,number',
                'followUps' => fn ($query) => $query->limit(1),
            ])
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Observation $observation): array => [
                'id' => $observation->id,
                'description' => $observation->description,
                'week_number' => $observation->week_number,
                'status' => $observation->status->value,
                'status_label' => $observation->status->label(),
                'criterion' => $observation->criterion?->only(['code', 'name']),
                'course' => "{$observation->course->subject->name} · {$observation->course->section}",
                'campus' => $observation->course->campus->name,
                'teacher' => $observation->course->teacher?->full_name,
                'review_id' => $observation->review_id,
                'stage' => $observation->review->reviewStage->number,
                'resolved_stage' => $observation->resolvedInReview?->reviewStage->number,
                'last_comment' => $observation->followUps->first()?->comment,
                'created_at' => $observation->created_at?->toIso8601String(),
            ]);

        return Inertia::render('observations/index', [
            'observations' => $observations,
            'periods' => $periods->map(fn (AcademicPeriod $item): array => ['value' => $item->id, 'label' => "{$item->code} · {$item->name}"]),
            'period' => $period?->only(['id', 'code', 'name']),
            'campuses' => Campus::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (Campus $campus): array => ['value' => $campus->id, 'label' => $campus->name]),
            'statuses' => [
                ['value' => 'open', 'label' => 'Por verificar'],
                ...ObservationStatus::options(),
            ],
            'filters' => ['search' => $search, 'status' => $status ?: null, 'campus' => $campusId],
        ]);
    }

    public function store(ObservationRequest $request, Review $review): RedirectResponse
    {
        $review->observations()->create([
            ...$request->validated(),
            'course_id' => $review->course_id,
            'status' => ObservationStatus::Pending,
            'created_by' => $request->user()?->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Observación registrada.']);

        return back();
    }

    public function update(ObservationRequest $request, Review $review, Observation $observation): RedirectResponse
    {
        $this->ensureEditable($observation);

        $observation->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Observación actualizada.']);

        return back();
    }

    public function destroy(Review $review, Observation $observation): RedirectResponse
    {
        Gate::authorize('update', $review);
        $this->ensureEditable($observation);

        $observation->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Observación eliminada.']);

        return back();
    }

    /**
     * Verify, during the current review, an observation raised in an earlier stage.
     *
     * A second verification in the same review corrects the first one instead of
     * adding another history entry.
     */
    public function followUp(ObservationFollowUpRequest $request, Review $review, Observation $observation): RedirectResponse
    {
        abort_unless($observation->course_id === $review->course_id, 404);
        abort_unless($observation->review->reviewStage->number < $review->reviewStage->number, 404);

        $newStatus = ObservationStatus::from($request->string('new_status')->toString());

        DB::transaction(function () use ($request, $review, $observation, $newStatus): void {
            $followUp = ObservationFollowUp::query()->firstOrNew([
                'observation_id' => $observation->id,
                'review_id' => $review->id,
            ]);

            if (! $followUp->exists) {
                $followUp->previous_status = $observation->status;
            }

            $followUp->fill([
                'new_status' => $newStatus,
                'comment' => $request->validated('comment'),
                'verified_by' => $request->user()?->id,
            ])->save();

            $observation->update([
                'status' => $newStatus,
                'resolved_at' => $newStatus === ObservationStatus::Resolved ? now() : null,
                'resolved_in_review_id' => $newStatus === ObservationStatus::Resolved ? $review->id : null,
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "Seguimiento registrado: {$newStatus->label()}."]);

        return back();
    }

    /**
     * An observation can be corrected only before it has been followed up.
     */
    private function ensureEditable(Observation $observation): void
    {
        if ($observation->followUps()->exists()) {
            abort(403, 'La observación ya tiene seguimiento y no se puede modificar.');
        }
    }
}
