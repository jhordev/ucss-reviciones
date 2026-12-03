<?php

namespace App\Http\Controllers\Reviews;

use App\Actions\Reports\BuildAnalysisRows;
use App\Actions\Reports\BuildFormResponseRows;
use App\Actions\Reports\BuildMonitoringSummary;
use App\Enums\AcademicPeriodStatus;
use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Exports\FormResponsesSheet;
use App\Exports\MonitoringWorkbook;
use App\Exports\ReportSheet;
use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\Campus;
use App\Models\Course;
use App\Models\Program;
use App\Models\Review;
use App\Models\ReviewStage;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Analysis reports of a period for reviewers and administrators, plus the list
 * of teacher reports (one PDF per review).
 */
class ReportController extends Controller
{
    public function index(Request $request, BuildAnalysisRows $rows): Response
    {
        /** @var User $user */
        $user = $request->user();
        [$period, $filters] = $this->filters($request);

        $reviews = $period !== null
            ? $rows->reviews($user, $period, $filters['stage'], $filters['campus'], $filters['program'], $filters['reviewer'])
                ->filter(fn (Review $review): bool => $review->status !== ReviewStatus::Pending)
                ->values()
            : collect();

        return Inertia::render('reports/index', [
            'periods' => AcademicPeriod::query()->orderByDesc('starts_on')->get(['id', 'code', 'name'])
                ->map(fn (AcademicPeriod $item): array => ['value' => $item->id, 'label' => "{$item->code} · {$item->name}"]),
            'period' => $period?->only(['id', 'code', 'name']),
            'stages' => $period?->reviewStages()->orderBy('number')->get(['id', 'number', 'name'])
                ->map(fn (ReviewStage $stage): array => ['value' => $stage->id, 'label' => "Etapa {$stage->number} · {$stage->name}"]) ?? [],
            'campuses' => $user->isAdmin()
                ? Campus::query()->orderBy('name')->get(['id', 'name'])->map(fn (Campus $campus): array => ['value' => $campus->id, 'label' => $campus->name])
                : [],
            'programs' => $user->isAdmin()
                ? Program::query()->orderBy('name')->get(['id', 'name'])->map(fn (Program $program): array => ['value' => $program->id, 'label' => $program->name])
                : [],
            'reviewers' => $this->reviewerOptions($user),
            'filters' => $filters,
            'reviews' => $reviews->map(fn (Review $review): array => [
                'id' => $review->id,
                'stage' => $review->reviewStage->number,
                'course' => "{$review->course->subject->name} · {$review->course->section}",
                'campus' => $review->course->campus->name,
                'teacher' => $review->course->teacher?->full_name,
                'reviewer' => $review->reviewer?->name,
                'status' => $review->status->value,
                'compliance_percentage' => $review->compliance_percentage,
            ]),
        ]);
    }

    /**
     * Excel workbook with the reviews, every rating, the observations, teachers and criteria.
     */
    public function excel(Request $request, BuildAnalysisRows $rows, BuildMonitoringSummary $buildMonitoringSummary): BinaryFileResponse
    {
        /** @var User $user */
        $user = $request->user();
        [$period, $filters] = $this->filters($request);
        abort_if($period === null, 404);

        $reviews = $rows->reviews($user, $period, $filters['stage'], $filters['campus'], $filters['program'], $filters['reviewer']);
        ['stages' => $stages, 'summary' => $summary] = $buildMonitoringSummary->handle($user, $period, $filters['campus'], $filters['program']);

        /** @var list<array{teacher: string, courses: int, stages: array<int, float|null>, average: float|null}> $teachers */
        $teachers = $summary['byTeacher'];
        /** @var list<array{code: string, name: string, average: float, below_max: int, rated: int}> $criteria */
        $criteria = $summary['criteria'];

        $workbook = new MonitoringWorkbook([
            new ReportSheet('Revisiones', $rows->reviewHeadings(), $rows->reviewRows($reviews)),
            new ReportSheet('Calificaciones', $rows->itemHeadings(), $rows->itemRows($reviews)),
            new ReportSheet('Observaciones', $rows->observationHeadings(), $rows->observationRows($reviews)),
            new ReportSheet(
                'Docentes',
                ['Docente', 'Aulas', ...$stages->map(fn (ReviewStage $stage): string => "Etapa {$stage->number} (%)")->all(), 'Promedio (%)'],
                array_map(fn (array $row): array => [
                    $row['teacher'],
                    $row['courses'],
                    ...$stages->map(fn (ReviewStage $stage) => $row['stages'][$stage->id] ?? null)->all(),
                    $row['average'],
                ], $teachers),
            ),
            new ReportSheet(
                'Criterios',
                ['Código', 'Criterio', 'Logro promedio (%)', 'Aulas bajo el máximo', 'Aulas calificadas'],
                array_map(fn (array $row): array => [$row['code'], $row['name'], $row['average'], $row['below_max'], $row['rated']], $criteria),
            ),
        ]);

        return Excel::download($workbook, $this->fileName('analisis', $period, 'xlsx'));
    }

    /**
     * Closed reviews in the layout of the institutional Google Form responses
     * sheet: one row per review with the general data and the answer of each criterion.
     */
    public function responses(Request $request, BuildAnalysisRows $rows, BuildFormResponseRows $formRows): BinaryFileResponse
    {
        /** @var User $user */
        $user = $request->user();
        [$period, $filters] = $this->filters($request);
        abort_if($period === null, 404);

        $reviews = $rows->reviews($user, $period, $filters['stage'], $filters['campus'], $filters['program'], $filters['reviewer'])
            ->filter(fn (Review $review): bool => $review->isCompleted())
            ->values();

        ['headings' => $headings, 'rows' => $data] = $formRows->handle($reviews, $period);

        $reviewer = $filters['reviewer'] !== null ? User::query()->find($filters['reviewer'])?->name : null;

        return Excel::download(
            new FormResponsesSheet($headings, $data),
            $this->fileName(trim("respuestas {$reviewer}"), $period, 'xlsx'),
        );
    }

    /**
     * Printable consolidated report with the same indicators as the dashboard.
     * With ?inline=1 it is shown inside the in-app viewer.
     */
    public function pdf(Request $request, BuildAnalysisRows $rows, BuildMonitoringSummary $buildMonitoringSummary): HttpResponse
    {
        /** @var User $user */
        $user = $request->user();
        [$period, $filters] = $this->filters($request);
        abort_if($period === null, 404);

        ['courses' => $courses, 'stages' => $stages, 'summary' => $summary] = $buildMonitoringSummary->handle($user, $period, $filters['campus'], $filters['program']);

        $pdf = Pdf::loadView('reports.consolidated', [
            'period' => $period,
            'scope' => $this->scopeLabel($user),
            'filterLabels' => array_filter([
                $filters['campus'] !== null ? 'Sede: '.Campus::query()->find($filters['campus'])?->name : null,
                $filters['program'] !== null ? 'Programa: '.Program::query()->find($filters['program'])?->name : null,
            ]),
            'summary' => $summary,
            'stages' => $stages,
            'courses' => $courses->sortBy(fn (Course $course): string => $course->subject->name.$course->section)->values(),
            'statusLabel' => fn (Review $review): string => $rows->statusLabel($review->setRelation('reviewStage', $stages->firstWhere('id', $review->review_stage_id))),
            'generatedAt' => now(),
        ])
            ->setPaper('a4', 'landscape');

        $fileName = $this->fileName('consolidado', $period, 'pdf');

        return $request->boolean('inline') ? $pdf->stream($fileName) : $pdf->download($fileName);
    }

    /**
     * @return array{0: AcademicPeriod|null, 1: array{period: int|null, stage: int|null, campus: int|null, program: int|null, reviewer: int|null}}
     */
    private function filters(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();

        $period = AcademicPeriod::query()->find($request->integer('period'))
            ?? AcademicPeriod::query()->where('status', AcademicPeriodStatus::Active)->orderByDesc('starts_on')->first()
            ?? AcademicPeriod::query()->orderByDesc('starts_on')->first();

        $stageId = $request->integer('stage') ?: null;

        if ($stageId !== null && ! ReviewStage::query()->whereKey($stageId)->where('academic_period_id', $period->id ?? 0)->exists()) {
            $stageId = null;
        }

        return [$period, [
            'period' => $period?->id,
            'stage' => $stageId,
            'campus' => $user->isAdmin() ? ($request->integer('campus') ?: null) : null,
            'program' => $user->isAdmin() ? ($request->integer('program') ?: null) : null,
            'reviewer' => $request->integer('reviewer') ?: null,
        ]];
    }

    private function scopeLabel(User $user): string
    {
        return match (true) {
            $user->isAdmin() => 'Todas las aulas',
            $user->isCoordinator() => 'Aulas de '.$user->coordinationLabel(),
            default => "Aulas de las sedes de {$user->name}",
        };
    }

    /**
     * Reviewers to filter by: all of them for administrators; for a reviewer or a
     * coordinator, the reviewers of their campuses.
     *
     * @return Collection<int, array{value: int, label: string}>
     */
    private function reviewerOptions(User $user): Collection
    {
        return User::query()
            ->where('role', Role::Reviewer)
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->whereHas(
                'campuses',
                fn (Builder $query) => $user->isCoordinator()
                    ? $query->whereKey($user->coordinated_campus_id ?? 0)
                    : $query->whereIn('campuses.id', $user->campuses()->select('campuses.id')),
            ))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $reviewer): array => ['value' => $reviewer->id, 'label' => $reviewer->name]);
    }

    private function fileName(string $kind, AcademicPeriod $period, string $extension): string
    {
        return Str::slug("{$kind} monitoreo {$period->code} ".now()->format('Y-m-d')).".{$extension}";
    }
}
