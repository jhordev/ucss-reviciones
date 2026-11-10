<?php

namespace App\Http\Requests\Admin;

use App\Models\RatingScale;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RatingScaleRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var RatingScale|null $scale */
        $scale = $this->route('rating_scale');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('rating_scales')->ignore($scale)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
            'options' => ['required', 'array', 'min:2', 'max:20'],
            'options.*.id' => [
                'nullable',
                'integer',
                Rule::exists('rating_scale_options', 'id')->where('rating_scale_id', $scale->id ?? 0),
            ],
            'options.*.label' => ['required', 'string', 'max:100'],
            'options.*.value' => ['required', 'numeric', 'min:0', 'max:100', 'distinct'],
        ];
    }

    /**
     * Validated options in the order they were submitted.
     *
     * @return list<array{id: int|null, label: string, value: float}>
     */
    public function options(): array
    {
        /** @var array<int, array{id?: int|string|null, label: string, value: int|float|string}> $options */
        $options = $this->validated('options');

        return array_values(array_map(fn (array $option): array => [
            'id' => isset($option['id']) ? (int) $option['id'] : null,
            'label' => $option['label'],
            'value' => (float) $option['value'],
        ], $options));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'description' => 'descripción',
            'is_active' => 'activa',
            'options' => 'opciones',
            'options.*.label' => 'etiqueta',
            'options.*.value' => 'valor',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'options.min' => 'La escala debe tener al menos :min opciones.',
            'options.*.value.distinct' => 'Cada opción debe tener un valor distinto.',
        ];
    }
}
