<?php

namespace App\Http\Requests\Admin;

use App\Models\AcademicPeriod;
use App\Models\ReviewStage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ReviewStageRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $period = $this->period();
        $stage = $this->stage();

        return [
            'number' => [
                'required',
                'integer',
                'min:1',
                'max:20',
                Rule::unique('review_stages')->where('academic_period_id', $period->id)->ignore($stage),
            ],
            'name' => ['required', 'string', 'max:255'],
            'start_week' => ['required', 'integer', 'min:1', "max:{$period->total_weeks}"],
            'end_week' => ['required', 'integer', 'gte:start_week', "max:{$period->total_weeks}"],
            'opens_on' => ['required', 'date', "after_or_equal:{$period->starts_on->toDateString()}", "before_or_equal:{$period->ends_on->toDateString()}"],
            'closes_on' => ['required', 'date', 'after_or_equal:opens_on', "before_or_equal:{$period->ends_on->toDateString()}"],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['start_week', 'end_week'])) {
                    return;
                }

                $overlapping = $this->period()->reviewStages()
                    ->when($this->stage(), fn ($query, ReviewStage $stage) => $query->whereKeyNot($stage->id))
                    ->where('start_week', '<=', $this->integer('end_week'))
                    ->where('end_week', '>=', $this->integer('start_week'))
                    ->first();

                if ($overlapping !== null) {
                    $validator->errors()->add(
                        'start_week',
                        "Las semanas se cruzan con la etapa {$overlapping->number} (semanas {$overlapping->start_week} a {$overlapping->end_week}).",
                    );
                }
            },
        ];
    }

    public function period(): AcademicPeriod
    {
        /** @var AcademicPeriod|null $period */
        $period = $this->route('academic_period');

        if ($period !== null) {
            return $period;
        }

        $stage = $this->stage();
        abort_if($stage === null, 404);

        return $stage->academicPeriod;
    }

    public function stage(): ?ReviewStage
    {
        /** @var ReviewStage|null $stage */
        $stage = $this->route('review_stage');

        return $stage;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'number' => 'número',
            'name' => 'nombre',
            'start_week' => 'semana de inicio',
            'end_week' => 'semana de fin',
            'opens_on' => 'fecha de apertura',
            'closes_on' => 'fecha de cierre',
        ];
    }
}
