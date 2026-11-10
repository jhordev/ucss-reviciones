<?php

namespace App\Http\Requests\Reviews;

use App\Models\Review;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class ReviewEvidenceRequest extends FormRequest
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
        /** @var list<string> $mimes */
        $mimes = config('monitoring.uploads.evidence_mimes');
        $totalWeeks = $this->review()->course->academicPeriod->total_weeks;

        return [
            'file' => [
                'nullable',
                'required_without:url',
                File::types($mimes)->max((int) config('monitoring.uploads.max_kilobytes')),
            ],
            'url' => ['nullable', 'required_without:file', 'url:http,https', 'max:2048'],
            'description' => ['nullable', 'string', 'max:1000'],
            'week_number' => ['nullable', 'integer', 'min:1', "max:{$totalWeeks}"],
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
            'file' => 'archivo',
            'url' => 'enlace',
            'description' => 'descripción',
            'week_number' => 'semana',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required_without' => 'Adjunta un archivo o escribe un enlace.',
            'url.required_without' => 'Adjunta un archivo o escribe un enlace.',
        ];
    }
}
