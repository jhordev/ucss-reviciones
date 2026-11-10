<?php

namespace App\Http\Requests\Admin;

use App\Models\AcademicPeriod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ReviewStageCriteriaRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'stages' => ['nullable', 'array'],
            'stages.*' => ['array'],
            'stages.*.*' => ['integer', 'distinct', Rule::exists('criteria', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $stageIds = $this->period()->reviewStages()->pluck('id')->all();
                $submitted = array_map('intval', array_keys((array) $this->input('stages', [])));

                if (array_diff($submitted, $stageIds) !== []) {
                    $validator->errors()->add('stages', 'Una de las etapas no pertenece a este semestre.');
                }
            },
        ];
    }

    /**
     * Criterion ids keyed by stage id.
     *
     * @return array<int, list<int>>
     */
    public function assignments(): array
    {
        /** @var array<int|string, array<int, int|string>> $stages */
        $stages = $this->validated('stages') ?? [];

        $assignments = [];

        foreach ($stages as $stageId => $criterionIds) {
            $assignments[(int) $stageId] = array_values(array_unique(array_map('intval', $criterionIds)));
        }

        return $assignments;
    }

    private function period(): AcademicPeriod
    {
        /** @var AcademicPeriod $period */
        $period = $this->route('academic_period');

        return $period;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'stages.*.*.exists' => 'Uno de los criterios seleccionados no existe.',
        ];
    }
}
