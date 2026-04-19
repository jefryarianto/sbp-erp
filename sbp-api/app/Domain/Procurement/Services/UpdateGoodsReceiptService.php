<?php

namespace App\Domain\Procurement\Services;

use App\Domain\Inventory\Services\ApplyGoodsReceiptToStockService;
use App\Domain\Procurement\Models\GoodsReceipt;
use App\Domain\Procurement\Models\PurchaseOrderItem;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateGoodsReceiptService
{
    public function __construct(
        private ValidateGoodsReceiptService $validateService,
        private ApplyGoodsReceiptToStockService $applyStockService
    ) {}

    public function updateReceipt(GoodsReceipt $goodsReceipt, array $data): GoodsReceipt
    {
        return DB::transaction(function () use ($goodsReceipt, $data): GoodsReceipt {
            $receipt = GoodsReceipt::query()
                ->with(['items', 'purchaseOrder.items.material'])
                ->lockForUpdate()
                ->findOrFail($goodsReceipt->getKey());

            if (! $receipt->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => ['Hanya goods receipt draft yang dapat diubah.'],
                ]);
            }

            $items = Collection::make(Arr::get($data, 'items', []));
            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => ['Goods receipt membutuhkan minimal satu item.'],
                ]);
            }

            $this->validateService->validateNoDuplicatePurchaseOrderItems($items->all());

            $poItems = $receipt->purchaseOrder->items->keyBy(fn (PurchaseOrderItem $item) => (string) $item->getKey());

            $normalized = $items->map(function (array $item, int $index) use ($poItems): array {
                $poItemId = (string) Arr::get($item, 'purchase_order_item_id', '');
                $quantity = (string) Arr::get($item, 'quantity_received', '0');
                $condition = (string) Arr::get($item, 'condition', 'good');

                /** @var PurchaseOrderItem|null $poItem */
                $poItem = $poItems->get($poItemId);
                if (! $poItem instanceof PurchaseOrderItem) {
                    throw ValidationException::withMessages([
                        "items.$index.purchase_order_item_id" => ['Purchase order item tidak valid untuk goods receipt ini.'],
                    ]);
                }

                $this->validateService->checkQuantityAllowed($poItemId, $quantity, $poItem->material?->name);

                if (! in_array($condition, ['good', 'damaged', 'partial'], true)) {
                    throw ValidationException::withMessages([
                        "items.$index.condition" => ['Condition harus salah satu: good, damaged, partial.'],
                    ]);
                }

                return [
                    'purchase_order_item_id' => $poItem->getKey(),
                    'material_id' => $poItem->material_id,
                    'unit' => $poItem->material?->unit ?? 'unit',
                    'quantity_received' => $quantity,
                    'condition' => $condition,
                    'notes' => Arr::get($item, 'notes'),
                ];
            });

            $receipt->update([
                'receipt_date' => Arr::get($data, 'receipt_date', $receipt->receipt_date?->toDateString() ?? now()->toDateString()),
                'notes' => Arr::has($data, 'notes') ? Arr::get($data, 'notes') : $receipt->notes,
            ]);

            $receipt->items()->delete();
            foreach ($normalized as $item) {
                $receipt->items()->create($item);
            }

            return $receipt->fresh([
                'purchaseOrder',
                'project',
                'receiver',
                'items.purchaseOrderItem',
                'items.material',
            ]);
        });
    }

    public function applyReceiptWithRollback(GoodsReceipt $goodsReceipt, ?string $actorUserId = null): GoodsReceipt
    {
        return $this->applyStockService->execute((string) $goodsReceipt->getKey(), $actorUserId);
    }

    public function cancelReceipt(GoodsReceipt $goodsReceipt, ?string $reason = null): GoodsReceipt
    {
        return DB::transaction(function () use ($goodsReceipt, $reason): GoodsReceipt {
            $receipt = GoodsReceipt::query()
                ->lockForUpdate()
                ->findOrFail($goodsReceipt->getKey());

            if (! $receipt->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => ['Hanya goods receipt draft yang dapat dibatalkan.'],
                ]);
            }

            $receipt->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'notes' => $this->appendCancelReason((string) $receipt->notes, $reason),
            ]);

            return $receipt->fresh([
                'purchaseOrder',
                'project',
                'receiver',
                'items.purchaseOrderItem',
                'items.material',
            ]);
        });
    }

    private function appendCancelReason(string $notes, ?string $reason): ?string
    {
        if ($reason === null || trim($reason) === '') {
            return $notes === '' ? null : $notes;
        }

        $cancelNote = 'Cancelled: '.$reason;

        if ($notes === '') {
            return $cancelNote;
        }

        return $notes.PHP_EOL.$cancelNote;
    }
}
