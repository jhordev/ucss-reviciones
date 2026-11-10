<?php

namespace App\Http\Controllers\Reviews;

use App\Enums\ReviewItemSource;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reviews\ReviewItemRequest;
use App\Models\Review;
use App\Models\ReviewItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ReviewItemController extends Controller
{
    /**
     * Rate one criterion of the review. Every change is audited by the model.
     */
    public function update(ReviewItemRequest $request, Review $review, ReviewItem $item): RedirectResponse
    {
        $value = (float) $request->validated('value');

        $source = match (true) {
            $item->automatic_value === null => ReviewItemSource::Manual,
            $item->automatic_value === $value => ReviewItemSource::Validated,
            default => ReviewItemSource::Manual,
        };

        DB::transaction(function () use ($request, $review, $item, $value, $source): void {
            $item->update([
                'manual_value' => $value,
                'final_value' => $value,
                'source' => $source,
                'comment' => $request->validated('comment'),
                'justification' => $request->validated('justification'),
                'evaluated_by' => $request->user()?->id,
                'evaluated_at' => now(),
            ]);

            $review->recalculateScore();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "Criterio {$item->criterion_code} calificado."]);

        return back();
    }
}
