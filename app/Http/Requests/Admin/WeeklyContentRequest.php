<?php

namespace App\Http\Requests\Admin;

use App\Models\LearningUnit;
use App\Models\Syllabus;
use App\Models\WeeklyContent;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class WeeklyContentRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $syllabus = $this->syllabus();
        $totalWeeks = $syllabus->course->academicPeriod->total_weeks;

        /** @var WeeklyContent|null $content */
        $content = $this->route('weekly_content');

        return [
            'week_number' => [
                'required', 'integer', 'min:1', "max:{$totalWeeks}",
                Rule::unique('weekly_contents')->where('syllabus_id', $syllabus->id)->ignore($content),
            ],
            'learning_unit_id' => [
                'nullable', 'integer',
                Rule::exists('learning_units', 'id')->where('syllabus_id', $syllabus->id),
            ],
            'topic' => ['required', 'string', 'max:255'],
            'planned_activities' => ['nullable', 'string', 'max:2000'],
            'expected_resources' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * The week must fall inside the selected learning unit.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['week_number', 'learning_unit_id']) || ! $this->filled('learning_unit_id')) {
                    return;
                }

                $unit = LearningUnit::find($this->integer('learning_unit_id'));
                $week = $this->integer('week_number');

                if ($unit !== null && ($week < $unit->start_week || $week > $unit->end_week)) {
                    $validator->errors()->add(
                        'week_number',
                        "La semana {$week} no está dentro de la unidad {$unit->number} (semanas {$unit->start_week} a {$unit->end_week}).",
                    );
                }
            },
        ];
    }

    /**
     * Syllabus the content belongs to (route parameter on store, parent on update).
     */
    public function syllabus(): Syllabus
    {
        /** @var Syllabus|null $syllabus */
        $syllabus = $this->route('syllabus');

        if ($syllabus === null) {
            /** @var WeeklyContent $content */
            $content = $this->route('weekly_content');
            $syllabus = $content->syllabus;
        }

        return $syllabus->loadMissing('course.academicPeriod');
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'week_number' => 'semana',
            'learning_unit_id' => 'unidad didáctica',
            'topic' => 'tema',
            'planned_activities' => 'actividades planificadas',
            'expected_resources' => 'recursos esperados',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'week_number.unique' => 'Esa semana ya tiene un contenido registrado en el sílabo.',
            'learning_unit_id.exists' => 'La unidad seleccionada no pertenece a este sílabo.',
        ];
    }
}
