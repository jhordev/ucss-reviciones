<?php

namespace App\Actions\Reports;

use App\Enums\ComplianceLevel;
use App\Enums\ObservationStatus;
use App\Enums\ReviewStatus;
use App\Models\AcademicPeriod;
use App\Models\Observation;
use App\Models\Review;
use App\Models\ReviewItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Flat rows of reviews, ratings and observations for the analysis reports.
 *
 * Administrators get every course; reviewers only the courses of their campuses.
 */
class BuildAnalysisRows
{
    /**
     * Reviews of the period (optionally one stage, campus, program or reviewer), ordered for reading.
     *
     * @return Collection<int, Review>
     */
    public function reviews(User $user, AcademicPeriod $period, ?int $stageId = null, ?int $campusId = null, ?int $programId = null, ?int $reviewerId = null): Collection
    {
        return Review::query()
            ->whereHas('course', fn (Builder $query) => $query
                ->where('academic_period_id', $period->id)
                ->reviewableBy($user)
                ->when($campusId !== null, fn (Builder $query) => $query->where('campus_id', $campusId))
                ->when($programId !== null, fn (Builder $query) => $query->where('program_id', $programId)))
            ->when($stageId !== null, fn (Builder $query) => $query->where('review_stage_id', $stageId))
            ->when($reviewerId !== null, fn (Builder $query) => $query->where('reviewer_id', $reviewerId))
            ->with([
                'course.subject:id,code,name,cycle',
                'course.campus:id,name',
                'course.program:id,name',
                'course.teacher:id,first_name,last_name',
                'reviewer:id,name,email',
                'reviewStage',
                'items',
                'observations.criterion:id,code',
                'observations.followUps.review.reviewStage:id,number',
                'observations.resolvedInReview.reviewStage:id,number',
                'observations.author:id,name',
            ])
            ->get()
            ->sortBy(fn (Review $review): string => sprintf(
                '%02d|%s|%s',
                $review->reviewStage->number,
                $review->course->subject->name,
                $review->course->section,
            ))
            ->values();
    }

    /**
     * One row per review: state, compliance and the count of each result.
     *
     * @param  Collection<int, Review>  $reviews
     * @return array<int, array<int, mixed>>
     */
    public function reviewRows(Collection $reviews): array
    {
        return $reviews->map(function (Review $review): array {
            $levels = $review->items->map(fn (ReviewItem $item): ?ComplianceLevel => $item->complianceLevel());
            $course = $review->course;

            return [
                "Etapa {$review->reviewStage->number}",
                $course->program->name,
                $course->campus->name,
                $course->subject->name,
                $course->subject->cycle,
                $course->section,
                $course->teacher?->full_name,
                $review->reviewer?->name,
                $this->statusLabel($review),
                $review->reviewed_at?->format('d/m/Y H:i'),
                $review->completed_at?->format('d/m/Y H:i'),
                $review->compliance_percentage,
                $levels->filter(fn (?ComplianceLevel $level): bool => $level === ComplianceLevel::Complies)->count(),
                $levels->filter(fn (?ComplianceLevel $level): bool => $level === ComplianceLevel::Partial)->count(),
                $levels->filter(fn (?ComplianceLevel $level): bool => $level === ComplianceLevel::NotComplies)->count(),
                $review->observations->count(),
                $review->observations->filter(fn (Observation $observation): bool => $observation->status->isOpen())->count(),
                $review->general_observation,
            ];
        })->all();
    }

    /**
     * @return list<string>
     */
    public function reviewHeadings(): array
    {
        return [
            'Etapa', 'Programa', 'Sede', 'Asignatura', 'Ciclo', 'Sección', 'Docente', 'Revisor', 'Estado',
            'Fecha de revisión', 'Fecha de cierre', 'Cumplimiento (%)', 'Cumple', 'Cumple parcialmente',
            'No cumple', 'Observaciones', 'Observaciones abiertas', 'Observaciones para el docente',
        ];
    }

    /**
     * One row per rated criterion, for pivot tables by criterion, teacher or campus.
     *
     * @param  Collection<int, Review>  $reviews
     * @return array<int, array<int, mixed>>
     */
    public function itemRows(Collection $reviews): array
    {
        return $reviews
            ->filter(fn (Review $review): bool => $review->status !== ReviewStatus::Pending)
            ->flatMap(fn (Review $review) => $review->items->map(fn (ReviewItem $item): array => [
                "Etapa {$review->reviewStage->number}",
                $review->course->program->name,
                $review->course->campus->name,
                $review->course->subject->name,
                $review->course->section,
                $review->course->teacher?->full_name,
                $review->reviewer?->name,
                $review->status->label(),
                $item->category_name,
                $item->criterion_code,
                $item->criterion_name,
                $item->valueLabel(),
                $item->final_value,
                $item->maxValue(),
                $item->final_value !== null && $item->maxValue() > 0
                    ? round($item->final_value / $item->maxValue() * 100, 1)
                    : null,
                $item->complianceLevel()?->label() ?? 'Sin calificar',
                $item->comment,
            ]))
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    public function itemHeadings(): array
    {
        return [
            'Etapa', 'Programa', 'Sede', 'Asignatura', 'Sección', 'Docente', 'Revisor', 'Estado de la revisión',
            'Categoría', 'Código', 'Criterio', 'Respuesta', 'Valor', 'Máximo', 'Logro (%)', 'Resultado', 'Comentario',
        ];
    }

    /**
     * One row per observation with its current state and last follow-up.
     *
     * @param  Collection<int, Review>  $reviews
     * @return array<int, array<int, mixed>>
     */
    public function observationRows(Collection $reviews): array
    {
        return $reviews
            ->flatMap(fn (Review $review) => $review->observations->map(function (Observation $observation) use ($review): array {
                $lastFollowUp = $observation->followUps->first();

                return [
                    "Etapa {$review->reviewStage->number}",
                    $review->course->campus->name,
                    $review->course->subject->name,
                    $review->course->section,
                    $review->course->teacher?->full_name,
                    $observation->criterion->code ?? 'General',
                    $observation->week_number,
                    $observation->description,
                    $observation->status->label(),
                    $observation->status === ObservationStatus::Resolved && $observation->resolvedInReview !== null
                        ? "Etapa {$observation->resolvedInReview->reviewStage->number}"
                        : null,
                    $lastFollowUp?->comment,
                    $observation->author?->name,
                    $observation->created_at?->format('d/m/Y'),
                ];
            }))
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    public function observationHeadings(): array
    {
        return [
            'Etapa de origen', 'Sede', 'Asignatura', 'Sección', 'Docente', 'Criterio', 'Semana', 'Observación',
            'Estado', 'Subsanada en', 'Último seguimiento', 'Registrada por', 'Fecha',
        ];
    }

    /**
     * A pending review is "Vencida" once its stage closed.
     */
    public function statusLabel(Review $review): string
    {
        if ($review->status === ReviewStatus::Pending && $review->reviewStage->hasClosed()) {
            return 'Vencida';
        }

        return $review->status->label();
    }
}
