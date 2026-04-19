<?php

namespace App\Domain\Procurement\Services;

use App\Domain\Procurement\Models\GoodsReceipt;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Domain\Procurement\Models\PurchaseOrderItem;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Service untuk mencatat goods receipt terhadap purchase order.
 *
 * Menjalankan proses dalam transaction untuk guarantee konsistensi data.
 */
class RecordGoodsReceiptService
{
    public function __construct(
        private ValidateGoodsReceiptService $validateGoodsReceiptService
    ) {}

    /**
     * Buat goods receipt baru dari purchase order.
     */
    public function create(PurchaseOrder $purchaseOrder, array $data, User $actor): GoodsReceipt
    {
        return DB::transaction(function () use ($purchaseOrder, $data, $actor): GoodsReceipt {
            $lockedOrder = PurchaseOrder::query()
                ->with(['project', 'items.material'])
                ->lockForUpdate()
                ->findOrFail($purchaseOrder->getKey());

            $this->ensureCanCreateForProject($actor, $lockedOrder->project);

            if (! in_array($lockedOrder->status, ['issued', 'partially_received'], true)) {
                throw ValidationException::withMessages([
                    'purchase_order' => ['Purchase order must be in issued or partially_received status.'],
                ]);
            }

            $normalizedItems = $this->normalizeItems($lockedOrder, Arr::get($data, 'items', []));

            $goodsReceipt = GoodsReceipt::query()->create([
                'document_number' => $this->generateReceiptDocumentNumber(),
                'purchase_order_id' => $lockedOrder->getKey(),
                'project_id' => $lockedOrder->project_id,
                'received_by' => Arr::get($data, 'received_by', $actor->getKey()),
                'receipt_date' => Arr::get($data, 'receipt_date', now()->toDateString()),
                'status' => 'draft',
                'notes' => Arr::get($data, 'notes'),
            ]);

            foreach ($normalizedItems as $item) {
                /** @var PurchaseOrderItem $poItem */
                $poItem = $item['purchase_order_item'];

                $goodsReceipt->items()->create([
                    'purchase_order_item_id' => $poItem->getKey(),
                    'material_id' => $poItem->material_id,
                    'quantity_received' => $item['quantity_received'],
                    'unit' => $poItem->unit ?? 'unit',
                    'condition' => $item['condition'],
                    'notes' => $item['notes'],
                ]);
            }

            return $this->loadWithRelations($goodsReceipt);
        });
    }

    /**
     * Validasi items sebelum create.
     */
    private function normalizeItems(PurchaseOrder $purchaseOrder, array $items): Collection
    {
        $items = Collection::make($items);

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => ['Goods receipt requires at least one item.'],
            ]);
        }

        $this->validateGoodsReceiptService->validateNoDuplicatePurchaseOrderItems($items->all());

        $poItems = $purchaseOrder->items->keyBy(fn (PurchaseOrderItem $item) => (string) $item->getKey());

        return $items->map(function (array $item) use ($poItems): array {
            $poItemId = (string) Arr::get($item, 'purchase_order_item_id');
            $poItem = $poItems->get($poItemId);

            if (! $poItem instanceof PurchaseOrderItem) {
                throw ValidationException::withMessages([
                    'items' => ['Purchase order item must be valid and belong to the purchase order.'],
                ]);
            }

            $quantityReceived = (string) Arr::get($item, 'quantity_received', '0');

            $condition = Arr::get($item, 'condition', 'good');
            if (! in_array($condition, ['good', 'damaged', 'partial'], true)) {
                throw ValidationException::withMessages([
                    'items' => ['Condition must be one of: good, damaged, partial.'],
                ]);
            }

            $this->validateGoodsReceiptService->checkQuantityAllowed(
                $poItemId,
                $quantityReceived,
                $poItem->material?->name
            );

            return [
                'purchase_order_item' => $poItem,
                'quantity_received' => $quantityReceived,
                'condition' => $condition,
                'notes' => Arr::get($item, 'notes'),
            ];
        });
    }

    /**
     * Load goods receipt dengan semua relasi.
     */
    public function loadWithRelations(GoodsReceipt $receipt): GoodsReceipt
    {
        return $receipt->fresh([
            'purchaseOrder',
            'project',
            'receiver',
            'items.purchaseOrderItem',
            'items.material',
        ]);
    }

    /**
     * Generate nomor dokumen receipt.
     * Format: GR-{YYYYMMDD}-{NNN}
     */
    private function generateReceiptDocumentNumber(): string
    {
        $datePrefix = now()->format('Ymd');

        $latest = GoodsReceipt::query()
            ->where('document_number', 'like', sprintf('GR-%s-%%', $datePrefix))
            ->orderByDesc('document_number')
            ->lockForUpdate()
            ->value('document_number');

        $lastSequence = 0;

        if (is_string($latest) && preg_match('/^GR-\d{8}-(\d{3})$/', $latest, $matches) === 1) {
            $lastSequence = (int) $matches[1];
        }

        return sprintf('GR-%s-%03d', $datePrefix, $lastSequence + 1);
    }

    /**
     * Cek apakah actor dapat membuat receipt untuk project ini.
     */
    private function ensureCanCreateForProject(User $actor, $project): void
    {
        if (! $actor->can('procurement.receipts.create') || ! $actor->hasOperationalAccessTo($project)) {
            abort(403, 'Anda tidak memiliki akses untuk membuat goods receipt pada proyek ini.');
        }
    }
}
