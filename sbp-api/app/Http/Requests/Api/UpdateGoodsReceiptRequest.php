<?php

namespace App\Http\Requests\Api;

use App\Domain\Procurement\Models\GoodsReceipt;
use App\Domain\Procurement\Models\PurchaseOrderItem;
use App\Domain\Procurement\Services\ValidateGoodsReceiptService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UpdateGoodsReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'receipt_date' => ['sometimes', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_order_item_id' => ['required', 'uuid', Rule::exists('purchase_order_items', 'id')],
            'items.*.quantity_received' => ['required', 'numeric', 'gt:0'],
            'items.*.condition' => ['required', Rule::in(['good', 'damaged', 'partial'])],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $goodsReceipt = $this->route('goodsReceipt');
            if (! $goodsReceipt instanceof GoodsReceipt) {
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

                if ($poItem === null || (string) $poItem->purchase_order_id !== (string) $goodsReceipt->purchase_order_id) {
                    $validator->errors()->add("items.{$index}.purchase_order_item_id", 'Purchase order item tidak valid untuk goods receipt ini.');

                    continue;
                }

                try {
                    $materialName = $poItem->material?->name ?? 'Unknown Material';
                    $validateService->checkQuantityAllowed($poItemId, $quantity, $materialName);
                } catch (ValidationException $e) {
                    $message = collect($e->errors())->flatten()->first() ?? 'Quantity receipt tidak valid.';
                    $validator->errors()->add("items.{$index}.quantity_received", $message);
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Item-item receipt wajib diisi.',
            'items.array' => 'Format items tidak valid.',
            'items.min' => 'Minimal harus ada 1 item.',
            'items.*.purchase_order_item_id.required' => 'Purchase Order Item ID wajib diisi.',
            'items.*.purchase_order_item_id.uuid' => 'Purchase Order Item ID harus UUID yang valid.',
            'items.*.purchase_order_item_id.exists' => 'Purchase Order Item tidak ditemukan.',
            'items.*.quantity_received.required' => 'Quantity received wajib diisi.',
            'items.*.quantity_received.numeric' => 'Quantity harus berupa angka.',
            'items.*.quantity_received.gt' => 'Quantity harus lebih dari 0.',
            'items.*.condition.required' => 'Kondisi barang wajib diisi.',
            'items.*.condition.in' => 'Kondisi harus salah satu: good, damaged, partial.',
            'items.*.notes.max' => 'Notes maksimal 1000 karakter.',
        ];
    }
}
