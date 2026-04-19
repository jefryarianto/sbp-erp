<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRAPHeaderRequest extends FormRequest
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
            'project_id' => ['required', 'uuid', 'exists:projects,id'],
            'version' => ['nullable', 'integer', 'min:1'],
            'revision_number' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', Rule::in(['draft', 'pending_approval', 'approved', 'revised'])],
            'created_by' => ['nullable', 'uuid', 'exists:users,id'],
        ];
    }
}
