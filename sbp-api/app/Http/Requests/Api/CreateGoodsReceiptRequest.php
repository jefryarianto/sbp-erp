<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Request validation for creating goods receipt.
 * 
 * Validates goods receipt creation against purchase order.
 */
class CreateGoodsReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'purchase_order_id' => [
                'required',
                'uuid',
                Rule::exists('purchase_orders', 'id')->where(function ($query): void {
                    $query->whereIn('status', ['issued', 'partially_received']);
                }),
            ],
            'receipt_date' => ['required', 'date'],
            'received_by' => ['nullable', 'uuid', Rule::exists('users', 'id')],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_order_item_id' => [
                'required',
                'uuid',
                Rule::exists('purchase_order_items', 'id'),
            ],
            'items.*.quantity_received' => ['required', 'numeric', 'gt:0'],
            'items.*.condition' => ['required', Rule::in(['good', 'damaged', 'partial'])],
            'items.*.notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'purchase_order_id.required' => 'Purchase order ID is required.',
            'purchase_order_id.exists' => 'Purchase order must exist and be in issued or partially_received status.',
            'items.required' => 'At least one item is required.',
            'items.*.quantity_received.gt' => 'Quantity received must be greater than 0.',
            'items.*.condition.in' => 'Condition must be one of: good, damaged, partial.',
        ];
    }
}