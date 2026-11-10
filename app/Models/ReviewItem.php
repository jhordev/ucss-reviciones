<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\ComplianceLevel;
use App\Enums\ReviewItemSource;
use Carbon\CarbonImmutable;
use Database\Factories\ReviewItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Rating of one criterion inside a review. Keeps a snapshot of the criterion.
 *
 * @property int $id
 * @property int $review_id
 * @property int $criterion_id
 * @property float $weight
 * @property list<array{label: string, value: float|int}> $scale_snapshot
 * @property float|null $automatic_value
 * @property float|null $manual_value
 * @property float|null $final_value
 * @property ReviewItemSource|null $source
 * @property string $criterion_code
 * @property string|null $comment
 * @property string|null $justification
 * @property int|null $evaluated_by
 * @property CarbonImmutable|null $evaluated_at
 */
#[Fillable([
    'review_id',
    'criterion_id',
    'criterion_code',
    'criterion_name',
    'criterion_description',
    'category_name',
    'weight',
    'scale_snapshot',
    'automatic_value',
    'automatic_details',
    'manual_value',
    'final_value',
    'source',
    'comment',
    'justification',
    'evaluated_by',
    'evaluated_at',
])]
class ReviewItem extends Model
{
    /** @use HasFactory<ReviewItemFactory> */
    use Auditable, HasFactory;

    /**
     * @return BelongsTo<Review, $this>
     */
    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    /**
     * @return BelongsTo<Criterion, $this>
     */
    public function criterion(): BelongsTo
    {
        return $this->belongsTo(Criterion::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }

    /**
     * @return MorphMany<Evidence, $this>
     */
    public function evidences(): MorphMany
    {
        return $this->morphMany(Evidence::class, 'evidenceable');
    }

    /**
     * Complies, partial or not complies according to the snapshotted scale. Null while unrated.
     */
    public function complianceLevel(): ?ComplianceLevel
    {
        if ($this->final_value === null) {
            return null;
        }

        $values = array_map('floatval', array_column($this->scale_snapshot, 'value'));
        $lowest = $values === [] ? 0.0 : min($values);

        return match (true) {
            $this->final_value >= $this->maxValue() => ComplianceLevel::Complies,
            $this->final_value <= $lowest => ComplianceLevel::NotComplies,
            default => ComplianceLevel::Partial,
        };
    }

    /**
     * Label of the chosen scale option, e.g. "Casi siempre".
     */
    public function valueLabel(): ?string
    {
        if ($this->final_value === null) {
            return null;
        }

        foreach ($this->scale_snapshot as $option) {
            if ((float) $option['value'] === $this->final_value) {
                return $option['label'];
            }
        }

        return null;
    }

    /**
     * Highest value available in the snapshotted scale.
     */
    public function maxValue(): float
    {
        $values = array_column($this->scale_snapshot, 'value');

        return $values === [] ? 0.0 : (float) max($values);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight' => 'float',
            'scale_snapshot' => 'array',
            'automatic_value' => 'float',
            'automatic_details' => 'array',
            'manual_value' => 'float',
            'final_value' => 'float',
            'source' => ReviewItemSource::class,
            'evaluated_at' => 'datetime',
        ];
    }
}
