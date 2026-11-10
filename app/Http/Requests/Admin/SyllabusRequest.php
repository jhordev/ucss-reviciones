<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class SyllabusRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var list<string> $extensions */
        $extensions = config('monitoring.uploads.syllabus_mimes');

        return [
            'file' => [
                'required',
                File::types($extensions)->max((int) config('monitoring.uploads.max_kilobytes')),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['file' => 'archivo del sílabo', 'notes' => 'motivo del cambio'];
    }
}
