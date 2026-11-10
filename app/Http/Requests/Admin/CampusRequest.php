<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\Campus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CampusRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Campus|null $campus */
        $campus = $this->route('campus');

        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('campuses')->ignore($campus)],
            'name' => ['required', 'string', 'max:255', Rule::unique('campuses')->ignore($campus)],
            'is_active' => ['boolean'],
            'program_ids' => ['required', 'array', 'min:1'],
            'program_ids.*' => ['integer', 'distinct', Rule::exists('programs', 'id')],
            'reviewer_ids' => ['nullable', 'array'],
            'reviewer_ids.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where('role', Role::Reviewer->value)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['code' => 'código', 'name' => 'nombre', 'program_ids' => 'programas de estudio', 'reviewer_ids' => 'revisores'];
    }
}
