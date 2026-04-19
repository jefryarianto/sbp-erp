<?php

namespace App\Http\Requests\Api;

use App\Domain\Procurement\Models\PurchaseOrder;
use App\Domain\Procurement\Models\PurchaseOrderItem;
use App\Domain\Procurement\Services\ValidateGoodsReceiptService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
            'items.required' => 'At least one item is required.',
            'items.*.quantity_received.gt' => 'Quantity received must be greater than 0.',
            'items.*.condition.in' => 'Condition must be one of: good, damaged, partial.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $purchaseOrder = $this->route('purchaseOrder');

            if (! $purchaseOrder instanceof PurchaseOrder) {
                return;
            }

            $items = $this->input('items', []);
            $validateService = app(ValidateGoodsReceiptService::class);

            try {
                $validateService->validateNoDuplicatePurchaseOrderItems($items);
            } catch (ValidationException $e) {
                foreach (collect($e->errors())->flatten() as $message) {
                    $validator->errors()->add('items', $message);
                }

                return;
            }

            foreach ($items as $index => $item) {
                $poItemId = (string) ($item['purchase_order_item_id'] ?? '');
                $quantity = (string) ($item['quantity_received'] ?? '0');

                if ($poItemId === '') {
                    continue;
                }

                $poItem = PurchaseOrderItem::query()
                    ->with('material')
                    ->whereKey($poItemId)
                    ->first();

                if ($poItem === null || (string) $poItem->purchase_order_id !== (string) $purchaseOrder->getKey()) {
                    $validator->errors()->add("items.$index.purchase_order_item_id", 'Purchase order item tidak valid untuk purchase order ini.');

                    continue;
                }

                try {
                    $validateService->checkQuantityAllowed($poItemId, $quantity, $poItem->material?->name);
                } catch (ValidationException $e) {
                    $message = collect($e->errors())->flatten()->first() ?? 'Quantity receipt tidak valid.';
                    $validator->errors()->add("items.$index.quantity_received", $message);
                }
            }
        });
    }
}
