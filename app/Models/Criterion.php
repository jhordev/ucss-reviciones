<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\MoodleCheck;
use App\Enums\VerificationMode;
use Database\Factories\CriterionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A question of the monitoring instrument.
 *
 * @property int $id
 * @property int $criterion_category_id
 * @property int $rating_scale_id
 * @property string $code
 * @property string $name
 * @property string $description
 * @property float $weight
 * @property VerificationMode $verification_mode
 * @property MoodleCheck|null $moodle_check
 * @property bool $is_required
 * @property bool $is_active
 * @property int $sort_order
 */
#[Fillable([
    'criterion_category_id',
    'rating_scale_id',
    'code',
    'name',
    'description',
    'weight',
    'verification_mode',
    'moodle_check',
    'compliance_conditions',
    'required_evidence',
    'is_required',
    'sort_order',
    'is_active',
])]
class Criterion extends Model
{
    /** @use HasFactory<CriterionFactory> */
    use Auditable, HasFactory, SoftDeletes;

    /**
     * @return BelongsTo<CriterionCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CriterionCategory::class, 'criterion_category_id');
    }

    /**
     * @return BelongsTo<RatingScale, $this>
     */
    public function ratingScale(): BelongsTo
    {
        return $this->belongsTo(RatingScale::class);
    }

    /**
     * Stages where this criterion is fully evaluated.
     *
     * @return BelongsToMany<ReviewStage, $this>
     */
    public function reviewStages(): BelongsToMany
    {
        return $this->belongsToMany(ReviewStage::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight' => 'float',
            'verification_mode' => VerificationMode::class,
            'moodle_check' => MoodleCheck::class,
            'is_required' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
