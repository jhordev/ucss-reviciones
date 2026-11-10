<?php

namespace App\Http\Requests\Reviews;

use App\Enums\ObservationStatus;
use App\Models\Review;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ObservationFollowUpRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Review $review */
        $review = $this->route('review');

        return $this->user()?->can('update', $review) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'new_status' => ['required', Rule::enum(ObservationStatus::class)->except([ObservationStatus::Pending])],
            'comment' => [
                Rule::requiredIf(fn (): bool => $this->input('new_status') !== ObservationStatus::Resolved->value),
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'new_status' => 'estado',
            'comment' => 'comentario',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'comment.required' => 'Explica qué falta subsanar.',
        ];
    }
}
