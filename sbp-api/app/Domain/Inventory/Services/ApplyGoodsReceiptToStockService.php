<?php

namespace App\Domain\Inventory\Services;

use App\Domain\Inventory\Models\Stock;
use App\Domain\Inventory\Models\StockMutation;
use App\Domain\Procurement\Models\GoodsReceipt;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Domain\Procurement\Models\PurchaseOrderItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Service untuk apply goods receipt ke stock dengan transactional guarantee.
 *
 * Menggunakan weighted average cost calculation untuk update unit cost.
 */
class ApplyGoodsReceiptToStockService
{
    /**
     * Apply goods receipt ke stock dan update PO status.
     */
    public function execute(string $goodsReceiptId, ?string $actorUserId = null): GoodsReceipt
    {
        return DB::transaction(function () use ($goodsReceiptId, $actorUserId): GoodsReceipt {
            $receipt = GoodsReceipt::query()
                ->with([
                    'purchaseOrder',
                    'purchaseOrder.items',
                    'items.purchaseOrderItem',
                    'items.material',
                ])
                ->lockForUpdate()
                ->findOrFail($goodsReceiptId);

            $this->ensureCanApplyToStock($receipt);

            $this->ensureNotAlreadyApplied($receipt);

            $purchaseOrder = $this->lockPurchaseOrder($receipt->purchaseOrder);

            $receipt->update([
                'status' => 'received',
                'received_at' => now(),
            ]);

            foreach ($receipt->items as $receiptItem) {
                $this->applyItemToStock($receiptItem, $actorUserId);

                $this->updatePurchaseOrderItemQuantity($receiptItem->purchaseOrderItem);
            }

            $this->updatePurchaseOrderStatus($purchaseOrder);

            return $this->loadWithRelations($receipt);
        });
    }

    /**
     * Apply satu receipt item ke stock dengan weighted average cost.
     */
    private function applyItemToStock($receiptItem, ?string $actorUserId): void
    {
        $poItem = $receiptItem->purchaseOrderItem;
        $receipt = $receiptItem->goodsReceipt;

        $stock = Stock::query()
            ->where('location_type', 'project')
            ->where('location_id', (string) $receipt->project_id)
            ->where('material_id', (string) $receiptItem->material_id)
            ->lockForUpdate()
            ->first();

        $quantityToAdd = $receiptItem->quantity_received;
        $unitCostFromPO = $poItem->unit_price ?? '0';

        if ($stock === null) {
            Stock::query()->create([
                'location_type' => 'project',
                'location_id' => (string) $receipt->project_id,
                'material_id' => (string) $receiptItem->material_id,
                'quantity' => $quantityToAdd,
                'unit_cost_avg' => $unitCostFromPO,
            ]);
        } else {
            $newQuantity = bcadd((string) $stock->quantity, $quantityToAdd, 4);

            $newWeightedCost = $this->calculateWeightedAverageCost(
                (string) $stock->quantity,
                (string) $stock->unit_cost_avg,
                $quantityToAdd,
                $unitCostFromPO
            );

            $stock->update([
                'quantity' => $newQuantity,
                'unit_cost_avg' => $newWeightedCost,
            ]);
        }

        StockMutation::query()->create([
            'mutation_code' => $this->generateMutationCode(),
            'mutation_date' => Carbon::now(),
            'source_type' => 'vendor',
            'destination_type' => 'stock',
            'material_id' => $receiptItem->material_id,
            'quantity' => $quantityToAdd,
            'reference_type' => 'goods_receipt',
            'reference_id' => (string) $receiptItem->goods_receipt_id,
            'unit_cost' => $unitCostFromPO,
            'created_by' => $actorUserId ?? $receipt->received_by,
        ]);
    }

    /**
     * Hitung weighted average cost.
     * Formula: ((current_qty * current_cost) + (new_qty * new_cost)) / (current_qty + new_qty)
     */
    private function calculateWeightedAverageCost(
        string $currentQuantity,
        string $currentUnitCost,
        string $newQuantity,
        string $newUnitCost
    ): string {
        $totalQuantity = bcadd($currentQuantity, $newQuantity, 4);

        if (bccomp($totalQuantity, '0', 4) === 0) {
            return $newUnitCost;
        }

        $currentTotal = bcmul($currentQuantity, $currentUnitCost, 4);
        $newTotal = bcmul($newQuantity, $newUnitCost, 4);
        $combinedTotal = bcadd($currentTotal, $newTotal, 4);

        $weightedAverage = bcdiv($combinedTotal, $totalQuantity, 2);

        return $weightedAverage;
    }

    /**
     * Update quantity_received di PO item.
     */
    private function updatePurchaseOrderItemQuantity(PurchaseOrderItem $poItem): void
    {
        $receiptItemTotal = $poItem->goodsReceiptItems()
            ->whereHas('goodsReceipt', function ($query): void {
                $query->where('status', 'received');
            })
            ->sum('quantity_received');

        $poItem->update([
            'quantity_received' => $receiptItemTotal,
        ]);
    }

    /**
     * Update PO status berdasarkan receipt.
     */
    private function updatePurchaseOrderStatus(PurchaseOrder $purchaseOrder): void
    {
        $purchaseOrder->load('items');

        $allItemsReceived = $purchaseOrder->items->every(function (PurchaseOrderItem $item): bool {
            return bccomp((string) $item->quantity_received, (string) $item->quantity_ordered, 4) >= 0;
        });

        $hasPartialReceipt = $purchaseOrder->items->contains(function (PurchaseOrderItem $item): bool {
            return bccomp((string) $item->quantity_received, '0', 4) > 0;
        });

        $newStatus = $allItemsReceived ? 'received' : ($hasPartialReceipt ? 'partially_received' : $purchaseOrder->status);

        if ($newStatus !== $purchaseOrder->status) {
            $purchaseOrder->update([
                'status' => $newStatus,
            ]);
        }
    }

    /**
     * Ensure receipt bisa diapply ke stock.
     */
    private function ensureCanApplyToStock(GoodsReceipt $receipt): void
    {
        if (! $receipt->isDraft()) {
            throw ValidationException::withMessages([
                'status' => ['Only draft goods receipt can be applied to stock.'],
            ]);
        }
    }

    /**
     * Ensure receipt belum pernah diapply.
     */
    private function ensureNotAlreadyApplied(GoodsReceipt $receipt): void
    {
        $alreadyApplied = StockMutation::query()
            ->where('reference_type', 'goods_receipt')
            ->where('reference_id', (string) $receipt->getKey())
            ->exists();

        if ($alreadyApplied) {
            throw ValidationException::withMessages([
                'goods_receipt_id' => ['Stock mutation already applied for this goods receipt.'],
            ]);
        }
    }

    /**
     * Lock purchase order untuk update.
     */
    private function lockPurchaseOrder(PurchaseOrder $purchaseOrder): PurchaseOrder
    {
        return PurchaseOrder::query()
            ->with('items')
            ->lockForUpdate()
            ->findOrFail($purchaseOrder->getKey());
    }

    /**
     * Generate mutation code.
     * Format: SM-{YYYYMMDD}-{NNN}
     */
    private function generateMutationCode(): string
    {
        $datePrefix = now()->format('Ymd');

        $latestCode = StockMutation::query()
            ->whereDate('mutation_date', now()->toDateString())
            ->where('mutation_code', 'like', sprintf('SM-%s-%%', $datePrefix))
            ->orderByDesc('mutation_code')
            ->lockForUpdate()
            ->value('mutation_code');

        $lastSequence = 0;

        if (is_string($latestCode) && preg_match('/^SM-\d{8}-(\d{3})$/', $latestCode, $matches) === 1) {
            $lastSequence = (int) $matches[1];
        }

        return sprintf('SM-%s-%03d', $datePrefix, $lastSequence + 1);
    }

    /**
     * Load receipt dengan relasi.
     */
    private function loadWithRelations(GoodsReceipt $receipt): GoodsReceipt
    {
        return $receipt->fresh([
            'purchaseOrder',
            'purchaseOrder.items',
            'project',
            'receiver',
            'items.purchaseOrderItem',
            'items.material',
        ]);
    }
}
