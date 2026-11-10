<?php

namespace App\Models;

use App\Enums\ObservationStatus;
use Database\Factories\ObservationFollowUpFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property int $id
 * @property int $observation_id
 * @property int|null $review_id
 * @property ObservationStatus $previous_status
 * @property ObservationStatus $new_status
 * @property string|null $comment
 * @property int|null $verified_by
 */
#[Fillable(['observation_id', 'review_id', 'previous_status', 'new_status', 'comment', 'verified_by'])]
class ObservationFollowUp extends Model
{
    /** @use HasFactory<ObservationFollowUpFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Observation, $this>
     */
    public function observation(): BelongsTo
    {
        return $this->belongsTo(Observation::class);
    }

    /**
     * @return BelongsTo<Review, $this>
     */
    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return MorphMany<Evidence, $this>
     */
    public function evidences(): MorphMany
    {
        return $this->morphMany(Evidence::class, 'evidenceable');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'previous_status' => ObservationStatus::class,
            'new_status' => ObservationStatus::class,
        ];
    }
}
