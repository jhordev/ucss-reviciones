<?php

use App\Actions\Reports\SendReviewReportEmail;
use App\Enums\AcademicPeriodStatus;
use App\Enums\EmailStatus;
use App\Enums\ReviewStatus;
use App\Mail\ReviewReportMail;
use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\MailSetting;
use App\Models\Review;
use App\Models\ReviewReportEmail;
use App\Models\ReviewStage;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->reviewer = User::factory()->reviewer()->create(['name' => 'Ana Revisora']);
    $this->period = AcademicPeriod::factory()->create(['status' => AcademicPeriodStatus::Active]);
    $this->stage = ReviewStage::factory()->create(['academic_period_id' => $this->period->id, 'number' => 1]);
    $this->teacher = Teacher::factory()->create(['email' => 'docente@ucss.edu.pe']);
    $this->review = Review::factory()->create([
        'course_id' => Course::factory()->reviewedBy($this->reviewer)->create(['academic_period_id' => $this->period->id, 'teacher_id' => $this->teacher->id])->id,
        'review_stage_id' => $this->stage->id,
        'reviewer_id' => $this->reviewer->id,
        'status' => ReviewStatus::Completed,
        'compliance_percentage' => 75,
    ]);
});

function mailSettingsFor(User $user, array $overrides = []): MailSetting
{
    return MailSetting::create([
        'user_id' => $user->id,
        'username' => "envios{$user->id}@gmail.com",
        'password' => 'abcdefghijklmnop',
        'from_name' => $user->name,
        'subject_template' => MailSetting::DEFAULT_SUBJECT,
        'body_template' => MailSetting::DEFAULT_BODY,
        ...$overrides,
    ]);
}

test('teachers cannot use the mailing pages', function () {
    $teacher = User::factory()->coordinator()->create();

    $this->actingAs($teacher)->get(route('report-emails.index'))->assertForbidden();
    $this->actingAs($teacher)->get(route('mail-settings.edit'))->assertForbidden();
    $this->actingAs($teacher)->postJson(route('report-emails.send'), ['reviews' => [$this->review->id]])->assertForbidden();
});

test('each reviewer stores their own account with the app password encrypted', function () {
    $data = [
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'encryption' => 'tls',
        'username' => 'ana@gmail.com',
        'password' => 'abcd efgh ijkl mnop',
        'from_name' => 'Ana Revisora',
        'subject_template' => 'Informe {curso}',
        'body_template' => 'Hola {docente}',
        'is_active' => 1,
    ];

    $this->actingAs($this->reviewer)->put(route('mail-settings.update'), $data)->assertRedirect(route('mail-settings.edit'));
    $this->actingAs($this->admin)->put(route('mail-settings.update'), [...$data, 'username' => 'admin@gmail.com'])->assertRedirect();

    $settings = MailSetting::forUser($this->reviewer);
    expect($settings->username)->toBe('ana@gmail.com')
        ->and($settings->password)->toBe('abcdefghijklmnop')
        ->and($settings->getRawOriginal('password'))->not->toContain('abcdefghijklmnop')
        ->and(MailSetting::forUser($this->admin)->username)->toBe('admin@gmail.com');

    // Leaving the password empty keeps the saved one.
    $this->actingAs($this->reviewer)->put(route('mail-settings.update'), [...$data, 'password' => '', 'from_name' => 'Ana R.'])->assertRedirect();

    expect(MailSetting::forUser($this->reviewer)->password)->toBe('abcdefghijklmnop')
        ->and(MailSetting::forUser($this->reviewer)->from_name)->toBe('Ana R.')
        ->and(MailSetting::query()->count())->toBe(2);
});

test('a reviewer only lists the finished reviews they performed', function () {
    $other = User::factory()->reviewer()->create();
    Review::factory()->create(['review_stage_id' => $this->stage->id, 'reviewer_id' => $other->id, 'status' => ReviewStatus::Completed]);
    Review::factory()->create(['review_stage_id' => $this->stage->id, 'reviewer_id' => $this->reviewer->id, 'status' => ReviewStatus::InProgress]);
    mailSettingsFor($this->reviewer);

    $this->actingAs($this->reviewer)
        ->get(route('report-emails.index', ['period' => $this->period->id, 'stage' => $this->stage->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('report-emails/index')
            ->has('reviews', 1)
            ->where('reviews.0.id', $this->review->id)
            ->where('reviews.0.email', 'docente@ucss.edu.pe')
            ->where('reviews.0.last_email', null)
            ->where('pendingReviews', 1)
            ->where('mail.configured', true)
            ->where('reviewers', []));

    $this->actingAs($this->admin)
        ->get(route('report-emails.index', ['period' => $this->period->id, 'stage' => $this->stage->id]))
        ->assertInertia(fn ($page) => $page->has('reviews', 2)->where('mail.configured', false));
});

test('the reviewer emails the pdf report from their own account and it is recorded', function () {
    Mail::fake();
    mailSettingsFor($this->reviewer);
    mailSettingsFor($this->admin);

    $this->actingAs($this->reviewer)
        ->postJson(route('report-emails.send'), ['reviews' => [$this->review->id]])
        ->assertOk()
        ->assertJsonPath('results.0.ok', true)
        ->assertJsonPath('results.0.recipient', 'docente@ucss.edu.pe');

    Mail::mailer(SendReviewReportEmail::MAILER)->assertSent(ReviewReportMail::class, function (ReviewReportMail $mail): bool {
        return $mail->hasTo('docente@ucss.edu.pe')
            && $mail->hasFrom("envios{$this->reviewer->id}@gmail.com", 'Ana Revisora')
            && str_contains($mail->bodyText, $this->teacher->full_name)
            && str_contains($mail->bodyText, '75.00 %')
            && str_contains($mail->bodyText, 'Ana Revisora')
            && str_ends_with($mail->pdfName, '.pdf')
            && str_starts_with($mail->pdfContent, '%PDF');
    });

    $email = ReviewReportEmail::sole();
    expect($email->status)->toBe(EmailStatus::Sent)
        ->and($email->review_id)->toBe($this->review->id)
        ->and($email->teacher_id)->toBe($this->teacher->id)
        ->and($email->sent_by)->toBe($this->reviewer->id)
        ->and($email->sender_email)->toBe("envios{$this->reviewer->id}@gmail.com");
});

test('a reviewer cannot send the report of a review performed by someone else', function () {
    Mail::fake();
    $other = User::factory()->reviewer()->create();
    mailSettingsFor($other);

    $this->actingAs($other)
        ->postJson(route('report-emails.send'), ['reviews' => [$this->review->id]])
        ->assertOk()
        ->assertJsonPath('results.0.ok', false);

    Mail::mailer(SendReviewReportEmail::MAILER)->assertNothingSent();
    expect(ReviewReportEmail::query()->count())->toBe(0);
});

test('reviews that cannot be emailed are recorded as failed without sending', function () {
    Mail::fake();
    mailSettingsFor($this->reviewer);
    $this->teacher->update(['email' => 'correo-invalido']);
    $unfinished = Review::factory()->create(['review_stage_id' => $this->stage->id, 'reviewer_id' => $this->reviewer->id, 'status' => ReviewStatus::InProgress]);

    $this->actingAs($this->reviewer)
        ->postJson(route('report-emails.send'), ['reviews' => [$this->review->id, $unfinished->id]])
        ->assertOk()
        ->assertJsonPath('results.0.ok', false)
        ->assertJsonPath('results.1.ok', false);

    Mail::mailer(SendReviewReportEmail::MAILER)->assertNothingSent();
    expect(ReviewReportEmail::query()->where('status', EmailStatus::Failed)->pluck('error')->sort()->values()->all())
        ->toBe(['El docente no tiene un correo válido.', 'La revisión no está finalizada.']);
});

test('sending is refused when the reviewer has no active account', function () {
    mailSettingsFor($this->admin);

    $this->actingAs($this->reviewer)
        ->postJson(route('report-emails.send'), ['reviews' => [$this->review->id]])
        ->assertUnprocessable();

    mailSettingsFor($this->reviewer, ['is_active' => false]);

    $this->actingAs($this->reviewer)
        ->postJson(route('report-emails.send'), ['reviews' => [$this->review->id]])
        ->assertUnprocessable();

    expect(ReviewReportEmail::query()->count())->toBe(0);
});

test('reviewers see only their own history and administrators see everything', function () {
    Mail::fake();
    mailSettingsFor($this->reviewer);
    mailSettingsFor($this->admin);
    $this->actingAs($this->reviewer)->postJson(route('report-emails.send'), ['reviews' => [$this->review->id]]);
    $this->teacher->update(['email' => null]);
    $this->actingAs($this->admin)->postJson(route('report-emails.send'), ['reviews' => [$this->review->id]]);

    $this->actingAs($this->reviewer)
        ->get(route('report-emails.history'))
        ->assertInertia(fn ($page) => $page
            ->component('report-emails/history')
            ->has('emails.data', 1)
            ->where('emails.data.0.status', 'sent')
            ->where('totals', ['sent' => 1, 'failed' => 0]));

    $this->actingAs($this->admin)
        ->get(route('report-emails.history'))
        ->assertInertia(fn ($page) => $page->has('emails.data', 2)->where('totals', ['sent' => 1, 'failed' => 1]));

    $this->actingAs($this->admin)
        ->get(route('report-emails.history', ['status' => 'failed']))
        ->assertInertia(fn ($page) => $page->has('emails.data', 1)->where('emails.data.0.status', 'failed'));
});
