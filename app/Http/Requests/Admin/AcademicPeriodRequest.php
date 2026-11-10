<?php

namespace App\Http\Requests\Admin;

use App\Enums\AcademicPeriodStatus;
use App\Models\AcademicPeriod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcademicPeriodRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var AcademicPeriod|null $period */
        $period = $this->route('academic_period');

        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('academic_periods')->ignore($period)],
            'name' => ['required', 'string', 'max:255'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'total_weeks' => ['required', 'integer', 'min:1', 'max:30'],
            'status' => ['required', Rule::enum(AcademicPeriodStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'código',
            'name' => 'nombre',
            'starts_on' => 'fecha de inicio',
            'ends_on' => 'fecha de fin',
            'total_weeks' => 'total de semanas',
            'status' => 'estado',
        ];
    }
}
