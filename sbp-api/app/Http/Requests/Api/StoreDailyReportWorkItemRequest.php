<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreDailyReportWorkItemRequest extends FormRequest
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
            'rap_item_id' => ['required', 'uuid', 'exists:rap_items,id'],
            'volume_planned' => ['nullable', 'numeric', 'between:0,9999999999.9999'],
            'volume_actual' => ['nullable', 'numeric', 'between:0,9999999999.9999'],
            'deviation' => ['nullable', 'numeric', 'between:-9999999999.9999,9999999999.9999'],
            'cumulative_volume' => ['nullable', 'numeric', 'between:0,9999999999.9999'],
            'labor_count' => ['nullable', 'array'],
            'calculation_result' => ['nullable', 'array'],
        ];
    }
}
