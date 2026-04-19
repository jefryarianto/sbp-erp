<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEquipmentRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:20', 'unique:equipment,code'],
            'name' => ['required', 'string', 'max:100'],
            'category_id' => ['required', 'uuid', 'exists:equipment_categories,id'],
            'type' => ['required', 'string', 'max:50'],
            'ownership' => ['nullable', Rule::in(['own', 'rent'])],
            'hourly_rate' => ['required', 'numeric', 'between:0,9999999999.99'],
            'fuel_rate' => ['required', 'numeric', 'between:0,99999999.99'],
            'status' => ['required', Rule::in(['available', 'in-use', 'maintenance', 'broken'])],
        ];
    }
}
