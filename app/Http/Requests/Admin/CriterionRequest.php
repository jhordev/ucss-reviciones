<?php

namespace App\Http\Requests\Admin;

use App\Enums\MoodleCheck;
use App\Enums\VerificationMode;
use App\Models\Criterion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CriterionRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Criterion|null $criterion */
        $criterion = $this->route('criterion');

        return [
            'criterion_category_id' => ['required', 'integer', Rule::exists('criterion_categories', 'id')],
            'rating_scale_id' => [
                'required',
                'integer',
                Rule::exists('rating_scales', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->orWhere('id', $criterion->rating_scale_id ?? 0)),
            ],
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9_.-]+$/', Rule::unique('criteria')->ignore($criterion)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'weight' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'verification_mode' => ['required', Rule::enum(VerificationMode::class)],
            'moodle_check' => ['nullable', Rule::enum(MoodleCheck::class)],
            'compliance_conditions' => ['nullable', 'string', 'max:2000'],
            'required_evidence' => ['nullable', 'string', 'max:2000'],
            'is_required' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'criterion_category_id' => 'categoría',
            'rating_scale_id' => 'escala de calificación',
            'code' => 'código',
            'name' => 'nombre',
            'description' => 'pregunta o descripción',
            'weight' => 'peso',
            'verification_mode' => 'modo de verificación',
            'moodle_check' => 'verificación en Moodle',
            'compliance_conditions' => 'condiciones de cumplimiento',
            'required_evidence' => 'evidencia requerida',
            'is_required' => 'obligatorio',
            'is_active' => 'activo',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'El código solo puede tener letras, números, guion, punto o guion bajo.',
        ];
    }
}
