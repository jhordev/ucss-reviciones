<?php

namespace App\Actions\Moodle;

use App\Enums\MoodleSyncStatus;
use App\Enums\ReviewItemSource;
use App\Enums\VerificationMode;
use App\Models\MoodleSyncRun;
use App\Models\Review;
use App\Models\ReviewItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Reads the Moodle course of a review and stores a preliminary (automatic)
 * result for every criterion that has a Moodle check.
 *
 * The course is read with the reviewer's own Aula Digital session (signed in
 * through /login/index.php) or, if the reviewer did not connect an account,
 * with the optional institutional web service token.
 *
 * - Automatic criteria: the result becomes the rating unless the reviewer already rated it.
 * - Mixed and manual criteria: the result is only a suggestion; the reviewer confirms it.
 *
 * Every run is recorded with its attempts and, when it fails, the error shown to the user.
 */
class SyncReviewWithMoodle
{
    public function __construct(
        private CallMoodleWebService $callMoodle,
        private MoodleWebSession $session,
        private ParseMoodlePages $parse,
        private AnalyzeMoodleCourse $analyze,
    ) {}

    public function handle(Review $review, ?User $user = null): MoodleSyncRun
    {
        $review->loadMissing(['course.academicPeriod', 'reviewStage', 'items.criterion']);
        $course = $review->course;

        $run = MoodleSyncRun::create([
            'course_id' => $course->id,
            'review_id' => $review->id,
            'triggered_by' => $user?->id,
            'status' => MoodleSyncStatus::Running,
            'started_at' => now(),
        ]);

        try {
            $moodleCourseId = $course->resolveMoodleCourseId()
                ?? throw new MoodleException('El aula no tiene el ID de curso de Moodle ni un enlace con "?id=". Complétalo en Aulas digitales → Editar.');

            $usesAccount = $user !== null && $user->hasMoodleAccount();

            ['sections' => $sections, 'course_name' => $courseName, 'participants' => $participants, 'attempts' => $attempts] = $usesAccount
                ? $this->readWithSession($user, $moodleCourseId)
                : $this->readWithToken($moodleCourseId);

            $analysis = $this->analyze->handle(
                $sections,
                $review->reviewStage,
                $course->academicPeriod->starts_on,
                $course->academicPeriod->total_weeks,
            );

            $proposed = DB::transaction(function () use ($review, $analysis, $participants): int {
                if (! $review->isCompleted() && ($participants['students'] ?? 0) > 0) {
                    $review->update(['enrolled_students' => $participants['students']]);
                }

                return $this->apply($review, $analysis['checks']);
            });

            $run->update([
                'status' => MoodleSyncStatus::Succeeded,
                'attempts' => $attempts,
                'finished_at' => now(),
                'summary' => [
                    'moodle_course_id' => $moodleCourseId,
                    'course_name' => $courseName,
                    'teachers' => $participants['teachers'] ?? [],
                    'students' => $participants['students'] ?? null,
                    'participants_note' => $participants['note'] ?? null,
                    'account' => $usesAccount ? $user->moodle_fullname : 'Token institucional',
                    'sections' => $analysis['sections'],
                    'modules' => $analysis['modules'],
                    'weeks_reached' => $analysis['weeks_reached'],
                    'weeks_pending' => $analysis['weeks_pending'],
                    'proposed' => $proposed,
                ],
            ]);
        } catch (MoodleException $exception) {
            if ($exception->errorCode === 'session_expired' && $user?->hasMoodleAccount()) {
                $user->disconnectMoodle();
            }

            $run->update([
                'status' => MoodleSyncStatus::Failed,
                'attempts' => $exception->attempts,
                'finished_at' => now(),
                'error' => $exception->getMessage(),
            ]);
        }

        return $run->refresh();
    }

    /**
     * @param  array<string, array{ratio: float|null, found: bool, weeks_found: list<int>, weeks_missing: list<int>, items: list<string>, note: string}>  $checks
     * @return int Number of criteria with a proposed value.
     */
    private function apply(Review $review, array $checks): int
    {
        $proposed = 0;

        $review->items->each(function (ReviewItem $item) use ($checks, &$proposed): void {
            $check = $item->criterion?->moodle_check;

            if ($check === null) {
                return;
            }

            $result = $checks[$check->value];
            $value = $result['ratio'] === null ? null : $this->valueFor($result['ratio'], $item);

            $attributes = [
                'automatic_value' => $value,
                'automatic_details' => [
                    'check' => $check->label(),
                    'note' => $result['note'],
                    'weeks_found' => $result['weeks_found'],
                    'weeks_missing' => $result['weeks_missing'],
                    'items' => $result['items'],
                    'synced_at' => now()->toIso8601String(),
                ],
            ];

            $ratedByReviewer = $item->final_value !== null && $item->source !== ReviewItemSource::Automatic;

            if ($item->criterion->verification_mode === VerificationMode::Automatic && ! $ratedByReviewer) {
                $attributes += [
                    'final_value' => $value,
                    'source' => $value === null ? null : ReviewItemSource::Automatic,
                    'evaluated_at' => $value === null ? null : now(),
                    'evaluated_by' => null,
                ];
            }

            $item->update($attributes);

            if ($value !== null) {
                $proposed++;
            }
        });

        $review->recalculateScore();

        return $proposed;
    }

    /**
     * Read the course like the reviewer's browser: course page (and each section
     * page for one-section-per-page formats) plus the participants page.
     *
     * @return array{sections: array<int, array<string, mixed>>, course_name: string|null, participants: array{teachers?: list<string>, students?: int, note?: string}, attempts: int}
     */
    private function readWithSession(User $user, int $moodleCourseId): array
    {
        $cookies = $user->moodle_session ?? [];

        ['html' => $html, 'cookies' => $cookies] = $this->session->page("/course/view.php?id={$moodleCourseId}", $cookies);
        $attempts = $this->session->attempts;
        $course = $this->parse->course($html);
        $sections = $course['sections'];

        $hasModules = array_sum(array_map(fn (array $section): int => count($section['modules']), $sections)) > 0;

        if (! $hasModules && $course['section_links'] !== []) {
            $sections = [];

            foreach (array_slice($course['section_links'], 0, 25) as $number) {
                ['html' => $sectionHtml, 'cookies' => $cookies] = $this->session->page("/course/view.php?id={$moodleCourseId}&section={$number}", $cookies);
                $sections = [...$sections, ...array_filter(
                    $this->parse->course($sectionHtml)['sections'],
                    fn (array $section): bool => $section['section'] === $number,
                )];
            }
        }

        ['html' => $participantsHtml, 'cookies' => $cookies] = $this->session->page("/user/index.php?id={$moodleCourseId}&perpage=5000", $cookies);
        $people = $this->parse->participants($participantsHtml);

        $user->forceFill(['moodle_session' => $cookies])->save();

        return [
            'sections' => $sections,
            'course_name' => $course['course_name'],
            'participants' => $people['readable']
                ? ['teachers' => $people['teachers'], 'students' => $people['students']]
                : ['note' => 'Tu cuenta no puede ver la lista de participantes de esta aula.'],
            'attempts' => $attempts,
        ];
    }

    /**
     * Read the course with the institutional web service token (MOODLE_TOKEN).
     *
     * @return array{sections: array<int, array<string, mixed>>, course_name: string|null, participants: array{teachers?: list<string>, students?: int, note?: string}, attempts: int}
     */
    private function readWithToken(int $moodleCourseId): array
    {
        /** @var array<int, array<string, mixed>> $sections */
        $sections = $this->callMoodle->handle('core_course_get_contents', ['courseid' => $moodleCourseId]);
        $attempts = $this->callMoodle->attempts;

        try {
            $users = $this->callMoodle->handle('core_enrol_get_enrolled_users', [
                'courseid' => $moodleCourseId,
                'options' => [['name' => 'userfields', 'value' => 'fullname,roles']],
            ]);

            $teachers = [];
            $students = 0;

            foreach ($users as $participant) {
                $roles = is_array($participant) ? array_column(is_array($participant['roles'] ?? null) ? $participant['roles'] : [], 'shortname') : [];

                if (array_intersect($roles, ['editingteacher', 'teacher']) !== []) {
                    $teachers[] = is_array($participant) && is_string($participant['fullname'] ?? null) ? $participant['fullname'] : '';
                } elseif (in_array('student', $roles, true)) {
                    $students++;
                }
            }

            $participants = ['teachers' => array_values(array_filter($teachers)), 'students' => $students];
        } catch (MoodleException $exception) {
            if ($exception->errorCode === 'unreachable') {
                throw $exception;
            }

            $participants = ['note' => 'No se pudieron leer los participantes: '.$exception->getMessage()];
        }

        try {
            $result = $this->callMoodle->handle('core_course_get_courses_by_field', ['field' => 'id', 'value' => $moodleCourseId]);
            $first = is_array($result['courses'] ?? null) ? ($result['courses'][0] ?? null) : null;
            $courseName = is_array($first) && is_string($first['fullname'] ?? null) ? $first['fullname'] : null;
        } catch (MoodleException $exception) {
            if ($exception->errorCode === 'unreachable') {
                throw $exception;
            }

            $courseName = null;
        }

        return ['sections' => $sections, 'course_name' => $courseName, 'participants' => $participants, 'attempts' => $attempts];
    }

    private function valueFor(float $ratio, ReviewItem $item): ?float
    {
        return $this->analyze->valueFor($ratio, $item->scale_snapshot);
    }
}
