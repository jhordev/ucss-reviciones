<?php

namespace App\Actions\Reports;

use App\Enums\EmailStatus;
use App\Mail\ReviewReportMail;
use App\Models\MailSetting;
use App\Models\Review;
use App\Models\ReviewReportEmail;
use App\Models\User;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Emails the PDF report of a finished review to its teacher with the configured
 * account and records the attempt, successful or not, in the sending history.
 */
class SendReviewReportEmail
{
    public const MAILER = 'teacher_reports';

    public function __construct(private RenderReviewReport $renderReviewReport) {}

    /**
     * Mailer that uses the account configured in the system.
     */
    public static function mailer(MailSetting $settings): Mailer
    {
        config(['mail.mailers.'.self::MAILER => $settings->mailerConfig()]);
        Mail::purge(self::MAILER);

        return Mail::mailer(self::MAILER);
    }

    public function handle(Review $review, MailSetting $settings, User $sender): ReviewReportEmail
    {
        $review->loadMissing(['course.subject', 'course.campus', 'course.program', 'course.academicPeriod', 'course.teacher', 'reviewStage', 'reviewer']);

        $course = $review->course;
        $teacher = $course->teacher;
        $stage = $review->reviewStage;
        $reviewer = $review->reviewer;
        $values = [
            '{docente}' => $teacher === null ? 'docente' : $teacher->full_name,
            '{curso}' => "{$course->subject->name} · {$course->section}",
            '{sede}' => $course->campus->name,
            '{programa}' => $course->program->name,
            '{semestre}' => $course->academicPeriod->code,
            '{etapa}' => (string) $stage->number,
            '{nombre_etapa}' => $stage->name,
            '{cumplimiento}' => $review->compliance_percentage !== null
                ? number_format($review->compliance_percentage, 2).' %'
                : 'sin calificar',
            '{revisor}' => $reviewer === null ? '' : $reviewer->name,
        ];

        $subject = MailSetting::render($settings->subject_template, $values);
        $body = MailSetting::render($settings->body_template, $values);
        $email = trim((string) $teacher?->email);

        $record = [
            'review_id' => $review->id,
            'review_stage_id' => $stage->id,
            'teacher_id' => $teacher?->id,
            'teacher_name' => $teacher === null ? 'Sin docente' : $teacher->full_name,
            'course_label' => $values['{curso}'],
            'recipient_email' => $email,
            'sender_email' => $settings->username,
            'subject' => $subject,
            'body' => $body,
            'attachment_name' => '',
            'sent_by' => $sender->id,
            'sent_at' => now(),
        ];

        $problem = match (true) {
            ! $review->isCompleted() => 'La revisión no está finalizada.',
            $teacher === null => 'El aula no tiene docente asignado.',
            ! filter_var($email, FILTER_VALIDATE_EMAIL) => 'El docente no tiene un correo válido.',
            default => null,
        };

        if ($problem !== null) {
            return ReviewReportEmail::create([...$record, 'status' => EmailStatus::Failed, 'error' => $problem]);
        }

        try {
            [$pdf, $fileName] = $this->renderReviewReport->handle($review);
            $record['attachment_name'] = $fileName;

            self::mailer($settings)->to([['email' => $email, 'name' => $teacher->full_name]])->send(new ReviewReportMail(
                subjectLine: $subject,
                bodyText: $body,
                fromAddress: $settings->username,
                fromName: $settings->from_name,
                replyToAddress: $settings->reply_to,
                pdfContent: $pdf->output(),
                pdfName: $fileName,
            ));
        } catch (Throwable $exception) {
            Log::warning('No se pudo enviar el informe de la revisión por correo.', [
                'review_id' => $review->id,
                'recipient' => $email,
                'error' => $exception->getMessage(),
            ]);

            return ReviewReportEmail::create([
                ...$record,
                'status' => EmailStatus::Failed,
                'error' => mb_substr($exception->getMessage(), 0, 2000),
            ]);
        }

        return ReviewReportEmail::create([...$record, 'status' => EmailStatus::Sent]);
    }
}
