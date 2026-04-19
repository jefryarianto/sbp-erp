<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDailyReportEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'equipment_id' => ['required', 'uuid', 'exists:equipment,id'],
            'hm_start' => ['required', 'numeric', 'between:0,99999999.99'],
            'hm_end' => ['required', 'numeric', 'between:0,99999999.99', 'gte:hm_start'],
            'condition' => ['nullable', Rule::in(['normal', 'warning', 'critical'])],
            'operator_name' => ['nullable', 'string', 'max:100'],
            'fuel_filled' => ['nullable', 'numeric', 'between:0,99999999.99'],
        ];
    }
}
