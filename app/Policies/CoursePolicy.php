<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    /**
     * Administrators, the reviewers of the campus and the course teacher can see the course and its syllabus.
     */
    public function view(User $user, Course $course): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($course->isReviewableBy($user)) {
            return true;
        }

        return $course->teacher_id !== null
            && $course->teacher()->where('user_id', $user->id)->exists();
    }

    /**
     * Open the review of the course: administrators and the reviewers of its campus.
     */
    public function review(User $user, Course $course): bool
    {
        return $course->isReviewableBy($user);
    }

    /**
     * Only administrators manage courses and their syllabi.
     */
    public function manage(User $user, Course $course): bool
    {
        return $user->isAdmin();
    }
}
