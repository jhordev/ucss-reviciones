<?php

namespace App\Http\Controllers\Reviews;

use App\Enums\ComplianceLevel;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Observation;
use App\Models\ObservationFollowUp;
use App\Models\Review;
use App\Models\ReviewItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Report for the teacher: what complies, what partially complies and what does
 * not, with the observations to correct and the follow-up of earlier ones.
 */
class ReviewReportController extends Controller
{
    /**
     * With ?inline=1 the PDF is shown inside the in-app viewer instead of downloaded.
     */
    public function __invoke(Request $request, Review $review): Response
    {
        Gate::authorize('view', $review);
        abort_if($review->status === ReviewStatus::Pending, 404, 'La revisión aún no ha comenzado.');

        $review->load([
            'course.subject',
            'course.campus',
            'course.program',
            'course.academicPeriod',
            'course.teacher',
            'reviewStage',
            'reviewer',
            'items',
            'observations.criterion',
            'evidences',
        ]);

        $items = $review->items->map(fn (ReviewItem $item): array => [
            'code' => $item->criterion_code,
            'name' => $item->criterion_name,
            'description' => $item->criterion_description,
            'category' => $item->category_name,
            'value' => $item->final_value,
            'max' => $item->maxValue(),
            'value_label' => $item->valueLabel(),
            'level' => $item->complianceLevel(),
            'comment' => $item->comment,
        ]);

        $followUps = $review->observationsToVerify()
            ->with(['criterion', 'review.reviewStage', 'followUps' => fn ($query) => $query->where('review_id', $review->id)])
            ->get()
            ->map(fn (Observation $observation): array => [
                'stage' => $observation->review->reviewStage->number,
                'criterion' => $observation->criterion?->code,
                'description' => $observation->description,
                'follow_up' => $observation->followUps->first(),
            ]);

        $counts = collect(ComplianceLevel::cases())->mapWithKeys(fn (ComplianceLevel $level): array => [
            $level->value => $items->filter(fn (array $item): bool => $item['level'] === $level)->count(),
        ]);

        $course = $review->course;
        $fileName = Str::slug("informe {$course->subject->name} {$course->section} etapa {$review->reviewStage->number}").'.pdf';

        $pdf = Pdf::loadView('reports.review', [
            'review' => $review,
            'course' => $course,
            'items' => $items,
            'categories' => $items->groupBy('category'),
            'counts' => $counts,
            'followUps' => $followUps,
            'isDraft' => ! $review->isCompleted(),
            'generatedAt' => now(),
            'pendingStatusLabel' => fn (?ObservationFollowUp $followUp): string => $followUp?->new_status->label() ?? 'Sin verificar',
        ])
            ->setPaper('a4');

        return $request->boolean('inline') ? $pdf->stream($fileName) : $pdf->download($fileName);
    }
}
