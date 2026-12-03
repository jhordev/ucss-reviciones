<?php

namespace App\Http\Controllers\Reviews;

use App\Actions\Reports\SendReviewReportEmail;
use App\Enums\AcademicPeriodStatus;
use App\Enums\EmailStatus;
use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Settings\MailSettingController;
use App\Models\AcademicPeriod;
use App\Models\Campus;
use App\Models\MailSetting;
use App\Models\Program;
use App\Models\Review;
use App\Models\ReviewReportEmail;
use App\Models\ReviewStage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Bulk email of the teacher reports, one review stage at a time, and the sending history.
 * Each reviewer sends the reports of their own reviews with their own email account;
 * administrators see every review and every email.
 */
class ReportMailingController extends Controller
{
    /** The browser sends the selection in batches to show the progress. */
    public const BATCH_SIZE = 10;

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        [$period, $stage] = $this->periodAndStage($request, $user);
        $campus = $request->integer('campus') ?: null;
        $program = $request->integer('program') ?: null;
        $reviewer = $user->isAdmin() ? ($request->integer('reviewer') ?: null) : null;
        $search = $request->string('search')->trim()->toString();

        $reviews = $stage === null ? collect() : $this->reviewsOf($user)
            ->where('review_stage_id', $stage->id)
            ->where('status', ReviewStatus::Completed)
            ->when($reviewer, fn (Builder $query) => $query->where('reviewer_id', $reviewer))
            ->whereHas('course', fn (Builder $query) => $query
                ->when($campus, fn (Builder $query) => $query->where('campus_id', $campus))
                ->when($program, fn (Builder $query) => $query->where('program_id', $program))
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->whereHas('subject', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('teacher', fn (Builder $query) => $query
                        ->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")))))
            ->with(['course.subject', 'course.campus', 'course.teacher', 'reviewer'])
            ->get();

        $emailsByReview = ReviewReportEmail::query()
            ->whereIn('review_id', $reviews->pluck('id'))
            ->with('sender:id,name')
            ->orderBy('id')
            ->get()
            ->groupBy('review_id');

        $rows = $reviews
            ->map(function (Review $review) use ($emailsByReview): array {
                $emails = $emailsByReview->get($review->id, collect());
                $last = $emails->last();
                $email = trim((string) $review->course->teacher?->email);

                return [
                    'id' => $review->id,
                    'course' => "{$review->course->subject->name} · {$review->course->section}",
                    'campus' => $review->course->campus->name,
                    'teacher' => $review->course->teacher?->full_name,
                    'email' => $email !== '' ? $email : null,
                    'email_valid' => filter_var($email, FILTER_VALIDATE_EMAIL) !== false,
                    'reviewer' => $review->reviewer?->name,
                    'compliance_percentage' => $review->compliance_percentage,
                    'sent_count' => $emails->where('status', EmailStatus::Sent)->count(),
                    'last_email' => $last ? [
                        'status' => $last->status->value,
                        'sent_at' => $last->sent_at->toIso8601String(),
                        'recipient' => $last->recipient_email,
                        'sent_by' => $last->sender?->name,
                        'error' => $last->error ? MailSettingController::explain($last->error) : null,
                    ] : null,
                ];
            })
            ->sortBy(fn (array $row): string => mb_strtolower(($row['teacher'] ?? '~').' '.$row['course']))
            ->values();

        $settings = MailSetting::forUser($user);

        return Inertia::render('report-emails/index', [
            'periods' => AcademicPeriod::query()->orderByDesc('starts_on')->get(['id', 'code', 'name'])
                ->map(fn (AcademicPeriod $item): array => ['value' => $item->id, 'label' => "{$item->code} · {$item->name}"]),
            'stages' => $period?->reviewStages()->orderBy('number')->get(['id', 'number', 'name'])
                ->map(fn (ReviewStage $item): array => ['value' => $item->id, 'label' => "Etapa {$item->number} · {$item->name}"]) ?? [],
            'campuses' => $user->isAdmin()
                ? Campus::query()->orderBy('name')->get(['id', 'name'])->map(fn (Campus $item): array => ['value' => $item->id, 'label' => $item->name])
                : $user->campuses()->orderBy('name')->get(['campuses.id', 'campuses.name'])->map(fn (Campus $item): array => ['value' => $item->id, 'label' => $item->name]),
            'programs' => Program::query()->orderBy('name')->get(['id', 'name'])->map(fn (Program $item): array => ['value' => $item->id, 'label' => $item->name]),
            'reviewers' => $user->isAdmin() ? $this->reviewerOptions() : [],
            'filters' => [
                'period' => $period?->id,
                'stage' => $stage?->id,
                'campus' => $campus,
                'program' => $program,
                'reviewer' => $reviewer,
                'search' => $search,
            ],
            'stage' => $stage ? ['id' => $stage->id, 'number' => $stage->number, 'name' => $stage->name] : null,
            'pendingReviews' => $stage
                ? $this->reviewsOf($user)->where('review_stage_id', $stage->id)->where('status', '!=', ReviewStatus::Completed)->count()
                : 0,
            'reviews' => $rows,
            'mail' => [
                'configured' => $settings?->isReady() ?? false,
                'active' => (bool) $settings?->is_active,
                'sender' => $settings ? "{$settings->from_name} <{$settings->username}>" : null,
            ],
            'isAdmin' => $user->isAdmin(),
            'batchSize' => self::BATCH_SIZE,
        ]);
    }

    /**
     * Sends the report of each given review to its teacher with the account of the
     * signed-in user. Returns one result per review.
     */
    public function send(Request $request, SendReviewReportEmail $sendReviewReportEmail): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $request->validate([
            'reviews' => ['required', 'array', 'min:1', 'max:'.self::BATCH_SIZE],
            'reviews.*' => ['integer', 'distinct'],
        ]);

        $settings = MailSetting::forUser($user);

        if ($settings === null || ! $settings->is_active || ! $settings->isReady()) {
            return response()->json(['message' => 'Configura y activa tu correo de envío antes de enviar los informes.'], 422);
        }

        set_time_limit(300);

        $ids = $request->collect('reviews')->map(fn (mixed $id): int => intval($id));
        $allowed = $this->reviewsOf($user)->whereIn('id', $ids)->get()->keyBy('id');

        $results = $ids
            ->map(function (int $id) use ($allowed, $sendReviewReportEmail, $settings, $user): array {
                $review = $allowed->get($id);

                if ($review === null) {
                    return ['review_id' => $id, 'ok' => false, 'recipient' => '', 'error' => 'No tienes permiso para enviar el informe de esta revisión.', 'sent_at' => now()->toIso8601String()];
                }

                $email = $sendReviewReportEmail->handle($review, $settings, $user);

                return [
                    'review_id' => $review->id,
                    'ok' => $email->status === EmailStatus::Sent,
                    'recipient' => $email->recipient_email,
                    'error' => $email->error ? MailSettingController::explain($email->error) : null,
                    'sent_at' => $email->sent_at->toIso8601String(),
                ];
            })
            ->values();

        return response()->json(['results' => $results]);
    }

    public function history(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $search = $request->string('search')->trim()->toString();
        $status = EmailStatus::tryFrom($request->string('status')->toString());
        $stage = $request->integer('stage') ?: null;
        $period = $request->integer('period') ?: null;
        $sender = $user->isAdmin() ? ($request->integer('sender') ?: null) : $user->id;

        $scoped = ReviewReportEmail::query()->when($sender, fn (Builder $query) => $query->where('sent_by', $sender));

        $emails = (clone $scoped)
            ->with(['reviewStage.academicPeriod', 'sender'])
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($stage, fn (Builder $query) => $query->where('review_stage_id', $stage))
            ->when($period && ! $stage, fn (Builder $query) => $query->whereHas('reviewStage', fn (Builder $query) => $query->where('academic_period_id', $period)))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('teacher_name', 'like', "%{$search}%")
                ->orWhere('recipient_email', 'like', "%{$search}%")
                ->orWhere('course_label', 'like', "%{$search}%")))
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (ReviewReportEmail $email): array => [
                'id' => $email->id,
                'review_id' => $email->review_id,
                'sent_at' => $email->sent_at->toIso8601String(),
                'teacher' => $email->teacher_name,
                'recipient' => $email->recipient_email,
                'course' => $email->course_label,
                'stage' => $email->reviewStage
                    ? "{$email->reviewStage->academicPeriod->code} · Etapa {$email->reviewStage->number}"
                    : null,
                'sender_email' => $email->sender_email,
                'sent_by' => $email->sender?->name,
                'subject' => $email->subject,
                'body' => $email->body,
                'attachment' => $email->attachment_name,
                'status' => $email->status->value,
                'error' => $email->error ? MailSettingController::explain($email->error) : null,
            ]);

        return Inertia::render('report-emails/history', [
            'emails' => $emails,
            'periods' => AcademicPeriod::query()->orderByDesc('starts_on')->get(['id', 'code', 'name'])
                ->map(fn (AcademicPeriod $item): array => ['value' => $item->id, 'label' => "{$item->code} · {$item->name}"]),
            'stages' => $period
                ? ReviewStage::query()->where('academic_period_id', $period)->orderBy('number')->get(['id', 'number', 'name'])
                    ->map(fn (ReviewStage $item): array => ['value' => $item->id, 'label' => "Etapa {$item->number} · {$item->name}"])
                : [],
            'statuses' => EmailStatus::options(),
            'senders' => $user->isAdmin() ? $this->reviewerOptions() : [],
            'filters' => [
                'search' => $search,
                'status' => $status?->value,
                'period' => $period,
                'stage' => $stage,
                'sender' => $user->isAdmin() ? $sender : null,
            ],
            'totals' => [
                'sent' => (clone $scoped)->where('status', EmailStatus::Sent)->count(),
                'failed' => (clone $scoped)->where('status', EmailStatus::Failed)->count(),
            ],
            'isAdmin' => $user->isAdmin(),
        ]);
    }

    /**
     * Reviews whose report the user may email: their own as reviewer, or all for administrators.
     *
     * @return Builder<Review>
     */
    private function reviewsOf(User $user): Builder
    {
        return Review::query()->when(! $user->isAdmin(), fn (Builder $query) => $query->where('reviewer_id', $user->id));
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    private function reviewerOptions(): array
    {
        return array_values(User::query()
            ->whereIn('role', [Role::Reviewer, Role::Admin])
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $item): array => ['value' => $item->id, 'label' => $item->name])
            ->all());
    }

    /**
     * @return array{0: AcademicPeriod|null, 1: ReviewStage|null}
     */
    private function periodAndStage(Request $request, User $user): array
    {
        $period = AcademicPeriod::query()->find($request->integer('period'))
            ?? AcademicPeriod::query()->where('status', AcademicPeriodStatus::Active)->orderByDesc('starts_on')->first()
            ?? AcademicPeriod::query()->orderByDesc('starts_on')->first();

        if ($period === null) {
            return [null, null];
        }

        $stages = $period->reviewStages()->orderBy('number')->get();

        $stage = $stages->firstWhere('id', $request->integer('stage'))
            ?? $stages->reverse()->first(fn (ReviewStage $stage): bool => $this->reviewsOf($user)
                ->where('review_stage_id', $stage->id)
                ->where('status', ReviewStatus::Completed)
                ->exists())
            ?? $stages->first();

        return [$period, $stage];
    }
}
