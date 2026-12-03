<?php

namespace App\Models;

use App\Enums\EmailStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One teacher report sent (or attempted) by email. Rows are never edited: they are the history.
 *
 * @property int $id
 * @property int|null $review_id
 * @property int|null $review_stage_id
 * @property int|null $teacher_id
 * @property string $teacher_name
 * @property string $course_label
 * @property string $recipient_email
 * @property string $sender_email
 * @property string $subject
 * @property string $body
 * @property string $attachment_name
 * @property EmailStatus $status
 * @property string|null $error
 * @property int|null $sent_by
 * @property CarbonImmutable $sent_at
 */
#[Fillable([
    'review_id',
    'review_stage_id',
    'teacher_id',
    'teacher_name',
    'course_label',
    'recipient_email',
    'sender_email',
    'subject',
    'body',
    'attachment_name',
    'status',
    'error',
    'sent_by',
    'sent_at',
])]
class ReviewReportEmail extends Model
{
    /**
     * @return BelongsTo<Review, $this>
     */
    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    /**
     * @return BelongsTo<ReviewStage, $this>
     */
    public function reviewStage(): BelongsTo
    {
        return $this->belongsTo(ReviewStage::class);
    }

    /**
     * @return BelongsTo<Teacher, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EmailStatus::class,
            'sent_at' => 'datetime',
        ];
    }
}
