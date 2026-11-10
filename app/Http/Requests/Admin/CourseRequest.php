<?php

namespace App\Http\Requests\Admin;

use App\Models\Course;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CourseRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Course|null $course */
        $course = $this->route('course');

        return [
            'academic_period_id' => ['required', 'integer', Rule::exists('academic_periods', 'id')],
            'campus_id' => ['required', 'integer', Rule::exists('campuses', 'id')],
            'program_id' => ['required', 'integer', Rule::exists('programs', 'id')],
            'subject_id' => [
                'required', 'integer',
                Rule::exists('subjects', 'id')->where('program_id', $this->integer('program_id')),
            ],
            'section' => [
                'required', 'string', 'max:20',
                Rule::unique('courses')
                    ->where('academic_period_id', $this->integer('academic_period_id'))
                    ->where('subject_id', $this->integer('subject_id'))
                    ->where('campus_id', $this->integer('campus_id'))
                    ->ignore($course),
            ],
            'teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')],
            'enrolled_students' => ['required', 'integer', 'min:0', 'max:1000'],
            'moodle_course_id' => ['nullable', 'string', 'max:50'],
            'moodle_url' => ['nullable', 'url:http,https', 'max:255'],
        ];
    }

    /**
     * Ensure the program is offered at the selected campus.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['campus_id', 'program_id'])) {
                    return;
                }

                $offered = DB::table('campus_program')
                    ->where('campus_id', $this->integer('campus_id'))
                    ->where('program_id', $this->integer('program_id'))
                    ->exists();

                if (! $offered) {
                    $validator->errors()->add('program_id', 'El programa seleccionado no se dicta en esta sede.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'academic_period_id' => 'semestre',
            'campus_id' => 'sede',
            'program_id' => 'programa de estudios',
            'subject_id' => 'asignatura',
            'section' => 'sección',
            'teacher_id' => 'docente',
            'enrolled_students' => 'estudiantes matriculados',
            'moodle_course_id' => 'ID del curso en Moodle',
            'moodle_url' => 'enlace del aula',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'section.unique' => 'Ya existe un aula para esta asignatura, sede y sección en el semestre.',
            'subject_id.exists' => 'La asignatura no pertenece al programa seleccionado.',
        ];
    }
}
