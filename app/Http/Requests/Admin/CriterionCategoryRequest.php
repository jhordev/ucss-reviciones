<?php

namespace App\Http\Requests\Admin;

use App\Models\CriterionCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CriterionCategoryRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var CriterionCategory|null $category */
        $category = $this->route('criterion_category');

        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('criterion_categories')->ignore($category)],
            'name' => ['required', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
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
            'sort_order' => 'orden',
        ];
    }
}
