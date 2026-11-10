<?php

namespace App\Http\Requests\Reviews;

use App\Models\Review;
use App\Models\ReviewItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewItemRequest extends FormRequest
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
        /** @var ReviewItem $item */
        $item = $this->route('item');

        $allowedValues = array_map(
            fn (int|float $value): string => (string) (float) $value,
            array_column($item->scale_snapshot, 'value'),
        );

        return [
            'value' => ['required', 'numeric', Rule::in($allowedValues)],
            'comment' => ['nullable', 'string', 'max:2000'],
            'justification' => [
                Rule::requiredIf(fn (): bool => $item->automatic_value !== null
                    && is_numeric($this->input('value'))
                    && (float) $this->input('value') !== $item->automatic_value),
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_numeric($this->input('value'))) {
            $this->merge(['value' => (string) (float) $this->input('value')]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'value' => 'calificación',
            'comment' => 'comentario',
            'justification' => 'justificación',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'value.in' => 'Elige una de las opciones de la escala.',
            'justification.required' => 'Justifica por qué la calificación difiere del resultado automático.',
        ];
    }
}
