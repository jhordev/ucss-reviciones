<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    /**
     * Administrators, the reviewer who started the review and every reviewer of the
     * course campus (they share one review per course and stage).
     */
    public function view(User $user, Review $review): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isCoordinator()) {
            return $review->course->isVisibleTo($user);
        }

        return $user->isReviewer()
            && ($review->reviewer_id === $user->id || $review->course->isReviewableBy($user));
    }

    /**
     * Rate, comment, attach evidence and close. Closed reviews are immutable.
     */
    public function update(User $user, Review $review): bool
    {
        return ! $review->isCompleted() && $this->view($user, $review);
    }

    /**
     * Only administrators reopen a closed review.
     */
    public function reopen(User $user, Review $review): bool
    {
        return $user->isAdmin() && $review->isCompleted();
    }
}
