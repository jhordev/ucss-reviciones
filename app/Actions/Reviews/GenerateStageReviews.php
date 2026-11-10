<?php

namespace App\Actions\Reviews;

use App\Enums\ReviewStatus;
use App\Models\Course;
use App\Models\Review;
use App\Models\ReviewStage;

/**
 * Creates a pending review for every course of the period that does not have
 * one for the stage yet. Criteria are copied later, when the reviewer starts it.
 */
class GenerateStageReviews
{
    /**
     * @return int Number of reviews created.
     */
    public function handle(ReviewStage $stage): int
    {
        $created = 0;

        Course::query()
            ->where('academic_period_id', $stage->academic_period_id)
            ->whereDoesntHave('reviews', fn ($query) => $query->where('review_stage_id', $stage->id))
            ->each(function (Course $course) use ($stage, &$created): void {
                $review = Review::query()->firstOrCreate(
                    ['course_id' => $course->id, 'review_stage_id' => $stage->id],
                    [
                        'enrolled_students' => $course->enrolled_students,
                        'status' => ReviewStatus::Pending,
                    ],
                );

                if ($review->wasRecentlyCreated) {
                    $created++;
                }
            });

        return $created;
    }
}
