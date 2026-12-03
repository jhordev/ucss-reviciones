<?php

namespace App\Http\Requests\Admin;

use App\Concerns\PasswordValidationRules;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::enum(Role::class)],
            'coordinated_campus_id' => ['nullable', 'required_if:role,'.Role::Coordinator->value, 'integer', Rule::exists('campuses', 'id')],
            'coordinated_program_id' => [
                'nullable',
                'required_if:role,'.Role::Coordinator->value,
                'integer',
                // The program must be taught at the chosen campus.
                Rule::exists('campus_program', 'program_id')->where('campus_id', $this->integer('coordinated_campus_id')),
            ],
            'is_active' => ['boolean'],
            'password' => $user === null
                ? $this->passwordRules()
                : ['nullable', 'string', Password::default(), 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'email' => 'correo electrónico',
            'role' => 'rol',
            'password' => 'contraseña',
            'coordinated_campus_id' => 'sede',
            'coordinated_program_id' => 'programa de estudios',
        ];
    }

    /**
     * Coordinator assignments only apply to coordinators.
     */
    protected function prepareForValidation(): void
    {
        if ($this->input('role') !== Role::Coordinator->value) {
            $this->merge(['coordinated_campus_id' => null, 'coordinated_program_id' => null]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'coordinated_campus_id.required_if' => 'Elige la sede que coordina.',
            'coordinated_program_id.required_if' => 'Elige el programa que coordina.',
            'coordinated_program_id.exists' => 'Ese programa no se dicta en la sede elegida.',
        ];
    }
}
