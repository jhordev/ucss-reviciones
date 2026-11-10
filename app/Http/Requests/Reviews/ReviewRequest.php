<?php

namespace App\Http\Requests\Reviews;

use App\Models\Review;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->review()) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $syllabusId = $this->review()->course->currentSyllabus->id ?? 0;

        return [
            'learning_unit_id' => ['nullable', 'integer', Rule::exists('learning_units', 'id')->where('syllabus_id', $syllabusId)],
            'learning_outcome' => ['nullable', 'string', 'max:2000'],
            'reviewed_at' => ['required', 'date', 'before_or_equal:now'],
            'enrolled_students' => ['required', 'integer', 'min:0', 'max:2000'],
            'general_observation' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function review(): Review
    {
        /** @var Review $review */
        $review = $this->route('review');

        return $review;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'learning_unit_id' => 'unidad didáctica',
            'learning_outcome' => 'resultado de aprendizaje',
            'reviewed_at' => 'fecha y hora de revisión',
            'enrolled_students' => 'total de matriculados',
            'general_observation' => 'observaciones para el docente',
        ];
    }
}
