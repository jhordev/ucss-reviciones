<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\AcademicPeriodStatus;
use Carbon\CarbonImmutable;
use Database\Factories\AcademicPeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property int $total_weeks
 * @property AcademicPeriodStatus $status
 */
#[Fillable(['code', 'name', 'starts_on', 'ends_on', 'total_weeks', 'status'])]
class AcademicPeriod extends Model
{
    /** @use HasFactory<AcademicPeriodFactory> */
    use Auditable, HasFactory;

    /**
     * @return HasMany<Course, $this>
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    /**
     * @return HasMany<ReviewStage, $this>
     */
    public function reviewStages(): HasMany
    {
        return $this->hasMany(ReviewStage::class)->orderBy('number');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'total_weeks' => 'integer',
            'status' => AcademicPeriodStatus::class,
        ];
    }
}
