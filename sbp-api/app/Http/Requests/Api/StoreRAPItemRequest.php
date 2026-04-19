<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRAPItemRequest extends FormRequest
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
            'parent_id' => ['nullable', 'uuid', 'exists:rap_items,id'],
            'code' => ['required', 'string', 'max:20'],
            'description' => ['nullable', 'string'],
            'unit' => ['nullable', 'string', 'max:20'],
            'volume_planned' => ['required', 'numeric', 'between:0,9999999999.9999'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'level' => ['required', 'integer', 'min:1'],
            'materials' => ['nullable', 'array'],
            'materials.*.material_id' => ['required_with:materials', 'uuid', 'exists:materials,id'],
            'materials.*.quantity_per_unit' => ['required_with:materials', 'numeric', 'between:0,99999999.999999'],
            'materials.*.unit_price' => ['required_with:materials', 'numeric', 'between:0,999999999999.99'],
            'materials.*.waste_factor' => ['nullable', 'numeric', 'between:0,999.99'],
            'equipment' => ['nullable', 'array'],
            'equipment.*.equipment_id' => ['required_with:equipment', 'uuid', 'exists:equipment,id'],
            'equipment.*.hours_per_unit' => ['required_with:equipment', 'numeric', 'between:0,999999.9999'],
            'equipment.*.hourly_rate' => ['required_with:equipment', 'numeric', 'between:0,9999999999.99'],
            'labor' => ['nullable', 'array'],
            'labor.*.labor_type_id' => ['required_with:labor', 'uuid', 'exists:labor_types,id'],
            'labor.*.rate_per_unit' => ['required_with:labor', 'numeric', 'between:0,999999999999.99'],
            'overheads' => ['nullable', 'array'],
            'overheads.*.description' => ['required_with:overheads', 'string', 'max:200'],
            'overheads.*.type' => ['required_with:overheads', Rule::in(['percentage', 'fixed'])],
            'overheads.*.value' => ['required_with:overheads', 'numeric', 'between:0,999999.9999'],
            'overheads.*.apply_to' => ['required_with:overheads', Rule::in(['material', 'labor', 'equipment', 'subtotal'])],
        ];
    }
}
