<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDailyReportRequest extends FormRequest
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
            'report_date' => ['required', 'date'],
            'shift' => ['nullable', Rule::in(['day', 'night'])],
            'weather' => ['required', Rule::in(['clear', 'cloudy', 'rain', 'heavy_rain'])],
            'weather_impact' => ['nullable', Rule::in(['none', 'minor', 'major'])],
            'created_by' => ['required', 'uuid', 'exists:users,id'],
            'approval_level' => ['nullable', 'integer', 'between:0,4'],
        ];
    }
}
