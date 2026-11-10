<?php

namespace App\Http\Requests\Reviews;

use App\Models\Review;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ObservationRequest extends FormRequest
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
        $review = $this->review();

        return [
            'criterion_id' => [
                'nullable',
                'integer',
                Rule::exists('review_items', 'criterion_id')->where('review_id', $review->id),
            ],
            'week_number' => ['nullable', 'integer', 'min:1', "max:{$review->course->academicPeriod->total_weeks}"],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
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
            'criterion_id' => 'criterio',
            'week_number' => 'semana',
            'description' => 'descripción',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'criterion_id.exists' => 'El criterio no forma parte de esta revisión.',
        ];
    }
}
