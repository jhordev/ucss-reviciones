<?php

namespace App\Http\Controllers\Reviews;

use App\Actions\Reports\RenderReviewReport;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
    public function __invoke(Request $request, Review $review, RenderReviewReport $renderReviewReport): Response
    {
        Gate::authorize('view', $review);
        abort_if($review->status === ReviewStatus::Pending, 404, 'La revisión aún no ha comenzado.');

        [$pdf, $fileName] = $renderReviewReport->handle($review);

        return $request->boolean('inline') ? $pdf->stream($fileName) : $pdf->download($fileName);
    }
}
