<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A digital classroom: a subject taught in a specific period, campus and section.
 */
#[Fillable([
    'academic_period_id',
    'subject_id',
    'campus_id',
    'program_id',
    'teacher_id',
    'section',
    'enrolled_students',
    'moodle_course_id',
    'moodle_url',
])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use Auditable, HasFactory;

    /**
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<Campus, $this>
     */
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * @return BelongsTo<Teacher, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    /**
     * Courses a user can review: administrators see every course; reviewers the
     * courses of the campuses assigned to them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function reviewableBy(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $query->whereIn('campus_id', $user->campuses()->select('campuses.id'));
    }

    /**
     * The user is a reviewer of the campus of this course (administrators always are).
     */
    public function isReviewableBy(User $user): bool
    {
        return $user->isAdmin()
            || ($user->isReviewer() && $user->campuses()->whereKey($this->campus_id)->exists());
    }

    /**
     * Courses whose indicators and reports the user may see: all for administrators,
     * those of their campuses for reviewers and those of their program and campus for coordinators.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if ($user->isCoordinator()) {
            $query->where('campus_id', $user->coordinated_campus_id ?? 0)
                ->where('program_id', $user->coordinated_program_id ?? 0);

            return;
        }

        if ($user->isReviewer()) {
            $query->whereIn('campus_id', $user->campuses()->select('campuses.id'));

            return;
        }

        $query->whereRaw('1 = 0');
    }

    public function isVisibleTo(User $user): bool
    {
        if ($user->isCoordinator()) {
            return $user->coordinated_campus_id === $this->campus_id
                && $user->coordinated_program_id === $this->program_id;
        }

        return $this->isReviewableBy($user);
    }

    /**
     * @return HasMany<Syllabus, $this>
     */
    public function syllabi(): HasMany
    {
        return $this->hasMany(Syllabus::class)->orderByDesc('version');
    }

    /**
     * @return HasMany<MoodleSyncRun, $this>
     */
    public function moodleSyncRuns(): HasMany
    {
        return $this->hasMany(MoodleSyncRun::class)->latest('id');
    }

    /**
     * Moodle course id from the field or, if empty, from the "id" of the course URL.
     */
    public function resolveMoodleCourseId(): ?int
    {
        if (filled($this->moodle_course_id) && ctype_digit((string) $this->moodle_course_id)) {
            return (int) $this->moodle_course_id;
        }

        if (filled($this->moodle_url) && preg_match('/[?&]id=(\d+)/', (string) $this->moodle_url, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
     * @return HasOne<Syllabus, $this>
     */
    public function currentSyllabus(): HasOne
    {
        return $this->hasOne(Syllabus::class)->where('is_current', true);
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * @return HasMany<Observation, $this>
     */
    public function observations(): HasMany
    {
        return $this->hasMany(Observation::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['enrolled_students' => 'integer'];
    }
}
