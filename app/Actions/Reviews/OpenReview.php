<?php

namespace App\Actions\Reviews;

use App\Enums\ReviewStatus;
use App\Models\Course;
use App\Models\Criterion;
use App\Models\LearningUnit;
use App\Models\Review;
use App\Models\ReviewStage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Starts the review of a course for one stage: creates it, or starts the
 * pending one generated when the stage opened.
 *
 * Every criterion assigned to the stage is copied into a review item (code,
 * question, category, weight and scale options) so later changes to the
 * instrument never alter this review.
 */
class OpenReview
{
    public function handle(Course $course, ReviewStage $stage, User $reviewer): Review
    {
        return DB::transaction(function () use ($course, $stage, $reviewer): Review {
            $existing = Review::query()
                ->where('course_id', $course->id)
                ->where('review_stage_id', $stage->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null && $existing->status !== ReviewStatus::Pending) {
                return $existing;
            }

            $unit = $this->learningUnitFor($course, $stage);

            $review = $existing ?? new Review([
                'course_id' => $course->id,
                'review_stage_id' => $stage->id,
            ]);

            $review->fill([
                'reviewer_id' => $reviewer->id,
                'learning_unit_id' => $unit?->id,
                'learning_unit_name' => $unit !== null ? "Unidad {$unit->number}: {$unit->name}" : null,
                'learning_outcome' => $unit?->learning_outcome,
                'reviewed_at' => now(),
                'enrolled_students' => $course->enrolled_students,
                'status' => ReviewStatus::InProgress,
                'started_at' => now(),
            ])->save();

            $stage->criteria()
                ->active()
                ->with(['category', 'ratingScale.options'])
                ->orderBy('sort_order')
                ->orderBy('criteria.id')
                ->get()
                ->each(fn (Criterion $criterion) => $review->items()->create([
                    'criterion_id' => $criterion->id,
                    'criterion_code' => $criterion->code,
                    'criterion_name' => $criterion->name,
                    'criterion_description' => $criterion->description,
                    'category_name' => trim("{$criterion->category->code} {$criterion->category->name}"),
                    'weight' => $criterion->weight,
                    'scale_snapshot' => $criterion->ratingScale->options
                        ->map(fn ($option): array => ['label' => $option->label, 'value' => $option->value])
                        ->values()
                        ->all(),
                ]));

            return $review;
        });
    }

    /**
     * Learning unit of the current syllabus that covers the first week of the stage.
     */
    private function learningUnitFor(Course $course, ReviewStage $stage): ?LearningUnit
    {
        $syllabus = $course->currentSyllabus;

        if ($syllabus === null) {
            return null;
        }

        return $syllabus->learningUnits()
            ->where('start_week', '<=', $stage->end_week)
            ->where('end_week', '>=', $stage->start_week)
            ->orderBy('start_week')
            ->first();
    }
}
