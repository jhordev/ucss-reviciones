<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Reviews\GenerateStageReviews;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewStageCriteriaRequest;
use App\Http\Requests\Admin\ReviewStageRequest;
use App\Models\AcademicPeriod;
use App\Models\AuditLog;
use App\Models\Criterion;
use App\Models\CriterionCategory;
use App\Models\ReviewStage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Review stages of an academic period and the criteria evaluated in each one.
 */
class ReviewStageController extends Controller
{
    public function index(AcademicPeriod $academicPeriod): Response
    {
        $stages = $academicPeriod->reviewStages()
            ->with('criteria:criteria.id')
            ->withCount([
                'reviews',
                'reviews as pending_reviews_count' => fn ($query) => $query->where('status', ReviewStatus::Pending),
                'reviews as in_progress_reviews_count' => fn ($query) => $query->where('status', ReviewStatus::InProgress),
                'reviews as completed_reviews_count' => fn ($query) => $query->where('status', ReviewStatus::Completed),
            ])
            ->orderBy('number')
            ->get();

        $coursesCount = $academicPeriod->courses()->count();

        $assignedIds = $stages->flatMap(fn (ReviewStage $stage) => $stage->criteria->modelKeys())->unique();

        return Inertia::render('admin/review-stages/index', [
            'period' => [
                ...$academicPeriod->only(['id', 'code', 'name', 'total_weeks']),
                'starts_on' => $academicPeriod->starts_on->toDateString(),
                'ends_on' => $academicPeriod->ends_on->toDateString(),
                'courses_count' => $coursesCount,
            ],
            'stages' => $stages->map(fn (ReviewStage $stage): array => [
                ...$stage->only([
                    'id', 'number', 'name', 'start_week', 'end_week', 'reviews_count',
                    'pending_reviews_count', 'in_progress_reviews_count', 'completed_reviews_count',
                ]),
                'is_open' => $stage->isOpen(),
                'has_closed' => $stage->hasClosed(),
                'opens_on' => $stage->opens_on?->toDateString(),
                'closes_on' => $stage->closes_on?->toDateString(),
                'criterion_ids' => $stage->criteria->modelKeys(),
            ]),
            'categories' => CriterionCategory::query()->orderBy('sort_order')->orderBy('code')->get(['id', 'code', 'name']),
            'criteria' => Criterion::query()
                ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $assignedIds))
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'criterion_category_id', 'code', 'name', 'is_active']),
        ]);
    }

    public function store(ReviewStageRequest $request, AcademicPeriod $academicPeriod): RedirectResponse
    {
        $academicPeriod->reviewStages()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Etapa registrada.']);

        return to_route('admin.academic-periods.review-stages.index', $academicPeriod);
    }

    public function update(ReviewStageRequest $request, ReviewStage $reviewStage): RedirectResponse
    {
        $reviewStage->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Etapa actualizada.']);

        return to_route('admin.academic-periods.review-stages.index', $reviewStage->academic_period_id);
    }

    public function destroy(ReviewStage $reviewStage): RedirectResponse
    {
        if ($reviewStage->reviews()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede eliminar: la etapa ya tiene revisiones registradas.']);

            return back();
        }

        DB::transaction(function () use ($reviewStage): void {
            $reviewStage->criteria()->detach();
            $reviewStage->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Etapa eliminada.']);

        return to_route('admin.academic-periods.review-stages.index', $reviewStage->academic_period_id);
    }

    /**
     * Create the institutional template: three stages splitting the semester weeks.
     *
     * Criteria are copied from the latest period that has stages; otherwise every
     * active criterion is evaluated in every stage.
     */
    public function generate(AcademicPeriod $academicPeriod): RedirectResponse
    {
        if ($academicPeriod->reviewStages()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'El semestre ya tiene etapas registradas.']);

            return back();
        }

        $source = AcademicPeriod::query()
            ->whereKeyNot($academicPeriod->id)
            ->whereHas('reviewStages')
            ->with('reviewStages.criteria:criteria.id')
            ->orderByDesc('starts_on')
            ->first();

        $activeCriterionIds = Criterion::query()->active()->pluck('id')->all();

        DB::transaction(function () use ($academicPeriod, $source, $activeCriterionIds): void {
            foreach ($this->templateStages($academicPeriod) as $data) {
                $stage = $academicPeriod->reviewStages()->create($data);

                $criterionIds = $source === null
                    ? $activeCriterionIds
                    : $source->reviewStages->firstWhere('number', $data['number'])?->criteria->modelKeys() ?? [];

                $stage->criteria()->sync(array_values(array_intersect($criterionIds, $activeCriterionIds)));
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $source === null
                ? 'Etapas generadas con todos los criterios activos.'
                : "Etapas generadas con los criterios del semestre {$source->code}.",
        ]);

        return to_route('admin.academic-periods.review-stages.index', $academicPeriod);
    }

    /**
     * Create now the pending reviews of the stage for every course of the period.
     *
     * The daily scheduled task does the same automatically when the stage opens.
     */
    public function generateReviews(ReviewStage $reviewStage, GenerateStageReviews $generateStageReviews): RedirectResponse
    {
        if (! $reviewStage->criteria()->active()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Asigna criterios a la etapa antes de generar sus revisiones.']);

            return back();
        }

        $created = $generateStageReviews->handle($reviewStage);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $created > 0
                ? "Se generaron {$created} revisiones pendientes de la etapa {$reviewStage->number}."
                : 'Todas las aulas ya tenían su revisión de esta etapa.',
        ]);

        return back();
    }

    /**
     * Save which criteria are evaluated in each stage of the period.
     */
    public function updateCriteria(ReviewStageCriteriaRequest $request, AcademicPeriod $academicPeriod): RedirectResponse
    {
        $assignments = $request->assignments();

        DB::transaction(function () use ($academicPeriod, $assignments): void {
            $academicPeriod->reviewStages()->with('criteria:criteria.id')->get()
                ->each(function (ReviewStage $stage) use ($assignments): void {
                    $before = $stage->criteria->modelKeys();
                    $after = $assignments[$stage->id] ?? [];
                    sort($before);
                    sort($after);

                    if ($before === $after) {
                        return;
                    }

                    $stage->criteria()->sync($after);

                    AuditLog::record('criteria_synced', $stage, ['criterion_ids' => $before], ['criterion_ids' => $after]);
                });
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Criterios por etapa guardados.']);

        return to_route('admin.academic-periods.review-stages.index', $academicPeriod);
    }

    /**
     * Three stages splitting the weeks. Each one opens on the first day of its first
     * week and closes on the last day of its last week.
     *
     * @return list<array{number: int, name: string, start_week: int, end_week: int, opens_on: string, closes_on: string}>
     */
    private function templateStages(AcademicPeriod $period): array
    {
        $totalWeeks = $period->total_weeks;
        $names = ['Primera revisión', 'Segunda revisión', 'Tercera revisión'];
        $count = min(3, $totalWeeks);
        $size = (int) ceil($totalWeeks / $count);
        $stages = [];

        for ($index = 0; $index < $count; $index++) {
            $start = ($index * $size) + 1;

            if ($start > $totalWeeks) {
                break;
            }

            $end = $index === $count - 1 ? $totalWeeks : min($totalWeeks, $start + $size - 1);

            $stages[] = [
                'number' => $index + 1,
                'name' => $names[$index],
                'start_week' => $start,
                'end_week' => $end,
                'opens_on' => $period->starts_on->addWeeks($start - 1)->toDateString(),
                'closes_on' => $period->starts_on->addWeeks($end)->subDay()->min($period->ends_on)->toDateString(),
            ];
        }

        return $stages;
    }
}
