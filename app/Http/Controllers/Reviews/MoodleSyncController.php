<?php

namespace App\Http\Controllers\Reviews;

use App\Actions\Moodle\SyncReviewWithMoodle;
use App\Enums\MoodleSyncStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class MoodleSyncController extends Controller
{
    /**
     * Read the Moodle course and propose the automatic results of the review.
     */
    public function __invoke(Request $request, Review $review, SyncReviewWithMoodle $syncReviewWithMoodle): RedirectResponse
    {
        Gate::authorize('update', $review);
        abort_if($review->status === ReviewStatus::Pending, 404);

        $run = $syncReviewWithMoodle->handle($review, $request->user());

        if ($run->status === MoodleSyncStatus::Failed) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => "No se pudo leer el aula en Moodle ({$run->attempts} ".($run->attempts === 1 ? 'intento' : 'intentos')."): {$run->error}",
            ]);

            return back();
        }

        $proposed = (int) ($run->summary['proposed'] ?? 0);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Aula analizada en Moodle: {$proposed} criterio(s) con resultado preliminar. Revísalos y confirma la calificación.",
        ]);

        return back();
    }
}
