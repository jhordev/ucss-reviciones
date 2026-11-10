<?php

namespace App\Http\Requests\Admin;

use App\Models\Program;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgramRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Program|null $program */
        $program = $this->route('program');

        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('programs')->ignore($program)],
            'name' => ['required', 'string', 'max:255', Rule::unique('programs')->ignore($program)],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['code' => 'código', 'name' => 'nombre'];
    }
}
