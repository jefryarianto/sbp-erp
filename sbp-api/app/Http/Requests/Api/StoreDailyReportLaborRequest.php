<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreDailyReportLaborRequest extends FormRequest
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
            'labor_type_id' => ['required', 'uuid', 'exists:labor_types,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ];
    }
}
