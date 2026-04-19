<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', 'unique:materials,code'],
            'name' => ['required', 'string', 'max:100'],
            'category_id' => ['required', 'uuid', 'exists:material_categories,id'],
            'unit' => ['required', 'string', 'max:20'],
            'cost_method' => ['nullable', Rule::in(['fifo', 'average'])],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
