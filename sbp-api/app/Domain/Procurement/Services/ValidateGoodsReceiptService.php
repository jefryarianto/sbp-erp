<?php

namespace App\Domain\Procurement\Services;

use App\Domain\Procurement\Models\PurchaseOrderItem;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ValidateGoodsReceiptService
{
    public function checkQuantityAllowed(string $purchaseOrderItemId, float|string $quantity, ?string $materialName = null): array
    {
        $poItem = PurchaseOrderItem::query()
            ->with('material')
            ->findOrFail($purchaseOrderItemId);

        $quantityOrdered = (string) $poItem->quantity_ordered;
        $quantityReceived = (string) $poItem->quantity_received;
        $remaining = bcsub($quantityOrdered, $quantityReceived, 4);
        $requestedQuantity = (string) $quantity;

        if (bccomp($requestedQuantity, '0', 4) <= 0) {
            throw ValidationException::withMessages([
                'quantity_received' => ['Quantity harus lebih dari 0.'],
            ]);
        }

        if (bccomp($requestedQuantity, $remaining, 4) > 0) {
            $materialDisplay = $materialName ?? $poItem->material?->name ?? $purchaseOrderItemId;
            throw ValidationException::withMessages([
                'quantity_received' => [
                    sprintf(
                        'Quantity received (%s) melebihi remaining quantity (%s) untuk material %s. Ordered: %s, Received: %s',
                        number_format((float) $requestedQuantity, 2),
                        number_format((float) $remaining, 2),
                        $materialDisplay,
                        number_format((float) $quantityOrdered, 2),
                        number_format((float) $quantityReceived, 2)
                    ),
                ],
            ]);
        }

        return [
            'valid' => true,
            'remaining' => $remaining,
            'message' => 'Quantity valid.',
        ];
    }

    public function validateNoDuplicatePurchaseOrderItems(array $items): void
    {
        $poItemIds = Collection::make($items)
            ->pluck('purchase_order_item_id')
            ->filter()
            ->map(fn ($id) => (string) $id);

        if ($poItemIds->count() !== $poItemIds->unique()->count()) {
            throw ValidationException::withMessages([
                'items' => ['Duplicate purchase order item pada goods receipt tidak diperbolehkan.'],
            ]);
        }
    }

    public function checkAllItemsValid(array $items): void
    {
        $this->validateNoDuplicatePurchaseOrderItems($items);

        foreach ($items as $index => $item) {
            $purchaseOrderItemId = (string) ($item['purchase_order_item_id'] ?? '');
            $quantityReceived = (string) ($item['quantity_received'] ?? '0');

            if ($purchaseOrderItemId === '') {
                throw ValidationException::withMessages([
                    "items.$index.purchase_order_item_id" => ['Purchase order item wajib diisi.'],
                ]);
            }

            try {
                $this->checkQuantityAllowed($purchaseOrderItemId, $quantityReceived);
            } catch (ValidationException $e) {
                $message = collect($e->errors())->flatten()->first() ?? 'Quantity receipt tidak valid.';
                throw ValidationException::withMessages([
                    "items.$index.quantity_received" => [$message],
                ]);
            }
        }
    }
}
