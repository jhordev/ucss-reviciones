<?php

namespace App\Http\Requests\Admin;

use App\Models\Subject;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubjectRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Subject|null $subject */
        $subject = $this->route('subject');

        return [
            'program_id' => ['required', 'integer', Rule::exists('programs', 'id')],
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('subjects')->where('program_id', $this->integer('program_id'))->ignore($subject),
            ],
            'name' => ['required', 'string', 'max:255'],
            'cycle' => ['required', 'string', 'max:10'],
            'credits' => ['nullable', 'integer', 'min:0', 'max:30'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'program_id' => 'programa de estudios',
            'code' => 'código',
            'name' => 'nombre',
            'cycle' => 'ciclo',
            'credits' => 'créditos',
        ];
    }
}
