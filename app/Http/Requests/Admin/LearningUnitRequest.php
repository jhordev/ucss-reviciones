<?php

namespace App\Http\Requests\Admin;

use App\Models\LearningUnit;
use App\Models\Syllabus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LearningUnitRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $syllabus = $this->syllabus();
        $totalWeeks = $syllabus->course->academicPeriod->total_weeks;

        /** @var LearningUnit|null $unit */
        $unit = $this->route('learning_unit');

        return [
            'number' => [
                'required', 'integer', 'min:1', 'max:50',
                Rule::unique('learning_units')->where('syllabus_id', $syllabus->id)->ignore($unit),
            ],
            'name' => ['required', 'string', 'max:255'],
            'learning_outcome' => ['nullable', 'string', 'max:2000'],
            'start_week' => ['required', 'integer', 'min:1', "max:{$totalWeeks}"],
            'end_week' => ['required', 'integer', 'gte:start_week', "max:{$totalWeeks}"],
        ];
    }

    /**
     * Syllabus the unit belongs to (route parameter on store, parent on update).
     */
    public function syllabus(): Syllabus
    {
        /** @var Syllabus|null $syllabus */
        $syllabus = $this->route('syllabus');

        if ($syllabus === null) {
            /** @var LearningUnit $unit */
            $unit = $this->route('learning_unit');
            $syllabus = $unit->syllabus;
        }

        return $syllabus->loadMissing('course.academicPeriod');
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'number' => 'número de unidad',
            'name' => 'nombre de la unidad',
            'learning_outcome' => 'resultado de aprendizaje',
            'start_week' => 'semana de inicio',
            'end_week' => 'semana de fin',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'number.unique' => 'Ya existe una unidad con ese número en el sílabo.',
            'end_week.gte' => 'La semana de fin debe ser igual o posterior a la semana de inicio.',
        ];
    }
}
