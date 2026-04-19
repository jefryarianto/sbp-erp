<?php

namespace App\Domain\Procurement\Services;

use App\Domain\Master\Models\Project;
use App\Domain\Master\Models\Vendor;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Domain\Procurement\Models\PurchaseRequisition;
use App\Domain\Procurement\Models\PurchaseRequisitionItem;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderService
{
    public function createFromRequisition(PurchaseRequisition $requisition, array $data, User $actor): PurchaseOrder
    {
        return DB::transaction(function () use ($requisition, $data, $actor): PurchaseOrder {
            $lockedRequisition = PurchaseRequisition::query()
                ->with(['project', 'items'])
                ->lockForUpdate()
                ->findOrFail($requisition->getKey());

            $this->ensureCanCreateForProject($actor, $lockedRequisition->project);

            if ($lockedRequisition->status !== 'approved') {
                throw ValidationException::withMessages([
                    'purchase_requisition' => ['Purchase requisition must be approved before creating a purchase order.'],
                ]);
            }

            $vendor = Vendor::query()
                ->whereKey(Arr::get($data, 'vendor_id'))
                ->where('is_active', true)
                ->first();

            if ($vendor === null) {
                throw ValidationException::withMessages([
                    'vendor_id' => ['Vendor must exist and be active.'],
                ]);
            }

            $items = $this->normalizeItems($lockedRequisition, Arr::get($data, 'items', []));

            $purchaseOrder = PurchaseOrder::query()->create([
                'document_number' => $this->generateDocumentNumber(),
                'purchase_requisition_id' => $lockedRequisition->getKey(),
                'project_id' => $lockedRequisition->project_id,
                'vendor_id' => $vendor->getKey(),
                'ordered_by' => $actor->getKey(),
                'status' => 'draft',
                'order_date' => Arr::get($data, 'order_date', now()->toDateString()),
                'total_amount' => '0',
                'notes' => Arr::get($data, 'notes'),
            ]);

            $totalAmount = '0.00';

            foreach ($items as $item) {
                $lineTotal = bcmul($item['quantity_ordered'], $item['unit_price'], 2);
                $totalAmount = bcadd($totalAmount, $lineTotal, 2);

                $purchaseOrder->items()->create([
                    'purchase_requisition_item_id' => $item['purchase_requisition_item']->getKey(),
                    'material_id' => $item['purchase_requisition_item']->material_id,
                    'quantity_ordered' => $item['quantity_ordered'],
                    'quantity_received' => '0',
                    'unit_price' => $item['unit_price'],
                    'line_total' => $lineTotal,
                    'notes' => $item['notes'],
                ]);

                $item['purchase_requisition_item']->update([
                    'quantity_ordered' => bcadd(
                        (string) $item['purchase_requisition_item']->quantity_ordered,
                        $item['quantity_ordered'],
                        4
                    ),
                ]);
            }

            $purchaseOrder->update([
                'total_amount' => $totalAmount,
            ]);

            $this->refreshRequisitionStatus($lockedRequisition->fresh('items'));

            return $this->loadPurchaseOrder($purchaseOrder);
        });
    }

    public function issue(PurchaseOrder $purchaseOrder, User $actor): PurchaseOrder
    {
        return DB::transaction(function () use ($purchaseOrder, $actor): PurchaseOrder {
            $lockedOrder = PurchaseOrder::query()
                ->with('project')
                ->lockForUpdate()
                ->findOrFail($purchaseOrder->getKey());

            $this->ensureCanIssueForProject($actor, $lockedOrder->project);

            if (! $lockedOrder->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => ['Only draft purchase order can be issued.'],
                ]);
            }

            $lockedOrder->update([
                'status' => 'issued',
                'issued_at' => now(),
            ]);

            return $this->loadPurchaseOrder($lockedOrder);
        });
    }

    public function cancel(PurchaseOrder $purchaseOrder, User $actor, ?string $reason = null): PurchaseOrder
    {
        return DB::transaction(function () use ($purchaseOrder, $actor, $reason): PurchaseOrder {
            $lockedOrder = PurchaseOrder::query()
                ->with(['project', 'items.purchaseRequisitionItem', 'purchaseRequisition.items'])
                ->lockForUpdate()
                ->findOrFail($purchaseOrder->getKey());

            $this->ensureCanCancelForProject($actor, $lockedOrder->project);

            if (! in_array($lockedOrder->status, ['draft', 'issued'], true)) {
                throw ValidationException::withMessages([
                    'status' => ['Only draft or issued purchase order can be cancelled.'],
                ]);
            }

            if ($lockedOrder->isReceipted()) {
                throw ValidationException::withMessages([
                    'status' => ['Purchase order with receipt activity cannot be cancelled.'],
                ]);
            }

            foreach ($lockedOrder->items as $item) {
                $requisitionItem = $item->purchaseRequisitionItem;

                if ($requisitionItem !== null) {
                    $requisitionItem->update([
                        'quantity_ordered' => bcsub((string) $requisitionItem->quantity_ordered, (string) $item->quantity_ordered, 4),
                    ]);
                }
            }

            $lockedOrder->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'notes' => $this->appendCancelReason((string) $lockedOrder->notes, $reason),
            ]);

            $this->refreshRequisitionStatus($lockedOrder->purchaseRequisition->fresh('items'));

            return $this->loadPurchaseOrder($lockedOrder);
        });
    }

    public function loadPurchaseOrder(PurchaseOrder $purchaseOrder): PurchaseOrder
    {
        return $purchaseOrder->fresh([
            'project',
            'vendor',
            'orderer',
            'purchaseRequisition',
            'items.material',
            'items.purchaseRequisitionItem',
        ]);
    }

    private function normalizeItems(PurchaseRequisition $requisition, array $items): Collection
    {
        $items = Collection::make($items);

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => ['Purchase order requires at least one item.'],
            ]);
        }

        $requisitionItems = $requisition->items->keyBy(fn (PurchaseRequisitionItem $item) => (string) $item->getKey());

        return $items->map(function (array $item) use ($requisitionItems): array {
            $requisitionItemId = (string) Arr::get($item, 'purchase_requisition_item_id');
            $requisitionItem = $requisitionItems->get($requisitionItemId);

            if (! $requisitionItem instanceof PurchaseRequisitionItem) {
                throw ValidationException::withMessages([
                    'items' => ['Purchase order item must reference a valid requisition item.'],
                ]);
            }

            $quantityOrdered = (string) Arr::get($item, 'quantity_ordered', '0');
            $unitPrice = number_format((float) Arr::get($item, 'unit_price', 0), 2, '.', '');
            $remainingQuantity = bcsub((string) $requisitionItem->quantity_requested, (string) $requisitionItem->quantity_ordered, 4);

            if (bccomp($quantityOrdered, '0', 4) <= 0) {
                throw ValidationException::withMessages([
                    'items' => ['Quantity ordered must be greater than zero.'],
                ]);
            }

            if (bccomp($quantityOrdered, $remainingQuantity, 4) === 1) {
                throw ValidationException::withMessages([
                    'items' => ['Purchase order quantity cannot exceed remaining requisition quantity.'],
                ]);
            }

            if (bccomp($unitPrice, '0', 2) < 0) {
                throw ValidationException::withMessages([
                    'items' => ['Unit price must be zero or greater.'],
                ]);
            }

            return [
                'purchase_requisition_item' => $requisitionItem,
                'quantity_ordered' => $quantityOrdered,
                'unit_price' => $unitPrice,
                'notes' => Arr::get($item, 'notes'),
            ];
        });
    }

    private function refreshRequisitionStatus(PurchaseRequisition $requisition): void
    {
        $allOrdered = $requisition->items->every(function (PurchaseRequisitionItem $item): bool {
            return bccomp((string) $item->quantity_ordered, (string) $item->quantity_requested, 4) >= 0;
        });

        $requisition->update([
            'status' => $allOrdered ? 'converted' : 'approved',
        ]);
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

    private function ensureCanCreateForProject(User $actor, Project $project): void
    {
        if (! $actor->can('procurement.orders.create') || ! $actor->hasOperationalAccessTo($project)) {
            abort(403, 'Anda tidak memiliki akses untuk membuat purchase order pada proyek ini.');
        }
    }

    private function ensureCanIssueForProject(User $actor, Project $project): void
    {
        if (! $actor->can('procurement.orders.issue') || ! $actor->hasOperationalAccessTo($project)) {
            abort(403, 'Anda tidak memiliki akses untuk issue purchase order pada proyek ini.');
        }
    }

    private function ensureCanCancelForProject(User $actor, Project $project): void
    {
        if (! $actor->can('procurement.orders.cancel') || ! $actor->hasOperationalAccessTo($project)) {
            abort(403, 'Anda tidak memiliki akses untuk cancel purchase order pada proyek ini.');
        }
    }

    private function generateDocumentNumber(): string
    {
        $datePrefix = now()->format('Ymd');

        $latest = PurchaseOrder::query()
            ->where('document_number', 'like', sprintf('PO-%s-%%', $datePrefix))
            ->orderByDesc('document_number')
            ->lockForUpdate()
            ->value('document_number');

        $lastSequence = 0;

        if (is_string($latest) && preg_match('/^PO-\d{8}-(\d{3})$/', $latest, $matches) === 1) {
            $lastSequence = (int) $matches[1];
        }

        return sprintf('PO-%s-%03d', $datePrefix, $lastSequence + 1);
    }
}
