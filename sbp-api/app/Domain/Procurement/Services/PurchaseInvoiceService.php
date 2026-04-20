<?php

namespace App\Domain\Procurement\Services;

use App\Domain\Master\Models\Project;
use App\Domain\Procurement\Models\GoodsReceiptItem;
use App\Domain\Procurement\Models\PurchaseInvoice;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Domain\Procurement\Models\PurchaseOrderItem;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseInvoiceService
{
    public function __construct(
        private readonly PurchaseInvoiceMatchingService $matchingService,
        private readonly AccountPayableService $accountPayableService
    ) {}

    public function createDraft(Project $project, array $data, User $actor): PurchaseInvoice
    {
        $purchaseOrder = PurchaseOrder::query()
            ->with(['project', 'items.material', 'items.goodsReceiptItems.goodsReceipt'])
            ->whereKey(Arr::get($data, 'purchase_order_id'))
            ->firstOrFail();

        $this->ensureInvoiceProjectScope($project, $purchaseOrder);
        $this->ensureCanCreateForProject($actor, $project);

        return DB::transaction(function () use ($project, $purchaseOrder, $data, $actor): PurchaseInvoice {
            if (! in_array($purchaseOrder->status, ['issued', 'partially_received', 'received'], true)) {
                throw ValidationException::withMessages([
                    'purchase_order_id' => ['Purchase order must be issued, partially_received, or received.'],
                ]);
            }

            $vendorId = (string) Arr::get($data, 'vendor_id');
            if ($vendorId !== (string) $purchaseOrder->vendor_id) {
                throw ValidationException::withMessages([
                    'vendor_id' => ['Vendor invoice must match purchase order vendor.'],
                ]);
            }

            $invoiceNumber = trim((string) Arr::get($data, 'invoice_number', ''));
            $this->ensureInvoiceNumberUnique($vendorId, $invoiceNumber);

            $items = $this->normalizeItems($purchaseOrder, Arr::get($data, 'items', []));
            $amounts = $this->calculateTotals($items);

            $invoice = PurchaseInvoice::query()->create([
                'document_number' => $this->generateDocumentNumber(),
                'purchase_order_id' => $purchaseOrder->getKey(),
                'project_id' => $project->getKey(),
                'vendor_id' => $vendorId,
                'created_by' => $actor->getKey(),
                'invoice_number' => $invoiceNumber,
                'invoice_date' => Arr::get($data, 'invoice_date', now()->toDateString()),
                'due_date' => Arr::get($data, 'due_date'),
                'currency_code' => strtoupper((string) Arr::get($data, 'currency_code', 'IDR')),
                'status' => 'draft',
                'subtotal_amount' => $amounts['subtotal_amount'],
                'discount_amount' => $amounts['discount_amount'],
                'tax_amount' => $amounts['tax_amount'],
                'total_amount' => $amounts['total_amount'],
                'notes' => Arr::get($data, 'notes'),
            ]);

            foreach ($items as $item) {
                $invoice->items()->create([
                    'purchase_order_item_id' => $item['purchase_order_item']->getKey(),
                    'goods_receipt_item_id' => $item['goods_receipt_item']?->getKey(),
                    'material_id' => $item['purchase_order_item']->material_id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_amount' => $item['discount_amount'],
                    'tax_amount' => $item['tax_amount'],
                    'line_total' => $item['line_total'],
                    'notes' => $item['notes'],
                ]);
            }

            return $this->matchingService->evaluateInvoice($invoice, $actor);
        });
    }

    public function updateDraft(PurchaseInvoice $purchaseInvoice, array $data, User $actor): PurchaseInvoice
    {
        return DB::transaction(function () use ($purchaseInvoice, $data, $actor): PurchaseInvoice {
            $invoice = PurchaseInvoice::query()
                ->with(['project', 'purchaseOrder.items.material', 'purchaseOrder.items.goodsReceiptItems.goodsReceipt'])
                ->lockForUpdate()
                ->findOrFail($purchaseInvoice->getKey());

            $this->ensureCanUpdateForProject($actor, $invoice->project);

            if (! $invoice->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => ['Only draft purchase invoice can be updated.'],
                ]);
            }

            $vendorId = (string) Arr::get($data, 'vendor_id', $invoice->vendor_id);
            if ($vendorId !== (string) $invoice->purchaseOrder->vendor_id) {
                throw ValidationException::withMessages([
                    'vendor_id' => ['Vendor invoice must match purchase order vendor.'],
                ]);
            }

            $invoiceNumber = trim((string) Arr::get($data, 'invoice_number', $invoice->invoice_number));
            $this->ensureInvoiceNumberUnique($vendorId, $invoiceNumber, $invoice->getKey());

            $items = $this->normalizeItems($invoice->purchaseOrder, Arr::get($data, 'items', []));
            $amounts = $this->calculateTotals($items);

            $invoice->update([
                'vendor_id' => $vendorId,
                'invoice_number' => $invoiceNumber,
                'invoice_date' => Arr::get($data, 'invoice_date', $invoice->invoice_date?->toDateString()),
                'due_date' => Arr::get($data, 'due_date', $invoice->due_date?->toDateString()),
                'currency_code' => strtoupper((string) Arr::get($data, 'currency_code', $invoice->currency_code)),
                'subtotal_amount' => $amounts['subtotal_amount'],
                'discount_amount' => $amounts['discount_amount'],
                'tax_amount' => $amounts['tax_amount'],
                'total_amount' => $amounts['total_amount'],
                'notes' => Arr::get($data, 'notes', $invoice->notes),
            ]);

            $invoice->items()->delete();
            foreach ($items as $item) {
                $invoice->items()->create([
                    'purchase_order_item_id' => $item['purchase_order_item']->getKey(),
                    'goods_receipt_item_id' => $item['goods_receipt_item']?->getKey(),
                    'material_id' => $item['purchase_order_item']->material_id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_amount' => $item['discount_amount'],
                    'tax_amount' => $item['tax_amount'],
                    'line_total' => $item['line_total'],
                    'notes' => $item['notes'],
                ]);
            }

            $invoice->update([
                'matching_status' => 'pending',
                'matched_at' => null,
                'mismatch_approved_by' => null,
                'mismatch_approved_at' => null,
                'mismatch_reason' => null,
                'mismatch_rejected_by' => null,
                'mismatch_rejected_at' => null,
                'mismatch_reject_reason' => null,
            ]);

            return $this->matchingService->evaluateInvoice($invoice, $actor);
        });
    }

    public function post(PurchaseInvoice $purchaseInvoice, User $actor): PurchaseInvoice
    {
        return DB::transaction(function () use ($purchaseInvoice, $actor): PurchaseInvoice {
            $invoice = PurchaseInvoice::query()
                ->with(['project', 'items'])
                ->lockForUpdate()
                ->findOrFail($purchaseInvoice->getKey());

            $this->ensureCanPostForProject($actor, $invoice->project);

            if (! $invoice->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => ['Only draft purchase invoice can be posted.'],
                ]);
            }

            if ($invoice->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => ['Purchase invoice requires at least one item before posting.'],
                ]);
            }

            $invoice = $this->matchingService->evaluateInvoice($invoice, $actor);

            if (! in_array($invoice->matching_status, ['matched', 'overridden'], true)) {
                throw ValidationException::withMessages([
                    'matching_status' => ['Invoice mismatch harus di-approve sebelum posting.'],
                ]);
            }

            $this->ensureInvoiceNumberUnique((string) $invoice->vendor_id, (string) $invoice->invoice_number, $invoice->getKey());

            $invoice->update([
                'status' => 'posted',
                'posted_by' => $actor->getKey(),
                'posted_at' => now(),
            ]);

            // Create AccountPayable if not already exists
            if (! $invoice->accountPayable()->exists()) {
                $this->accountPayableService->postInvoiceToAccountPayable($invoice, $actor);
            }

            return $this->loadInvoice($invoice);
        });
    }

    public function approveMismatch(PurchaseInvoice $purchaseInvoice, string $reason, User $actor): PurchaseInvoice
    {
        return DB::transaction(function () use ($purchaseInvoice, $reason, $actor): PurchaseInvoice {
            $invoice = PurchaseInvoice::query()
                ->with('project')
                ->lockForUpdate()
                ->findOrFail($purchaseInvoice->getKey());

            $this->ensureCanApproveMismatchForProject($actor, $invoice->project);

            if (! $invoice->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => ['Hanya purchase invoice draft yang bisa di-override mismatch.'],
                ]);
            }

            $this->matchingService->evaluateInvoice($invoice, $actor);
            $invoice->refresh();

            if ($invoice->matching_status !== 'mismatch') {
                throw ValidationException::withMessages([
                    'matching_status' => ['Invoice tidak berada pada status mismatch.'],
                ]);
            }

            $invoice->update([
                'matching_status' => 'overridden',
                'mismatch_approved_by' => $actor->getKey(),
                'mismatch_approved_at' => now(),
                'mismatch_reason' => trim($reason),
                'mismatch_rejected_by' => null,
                'mismatch_rejected_at' => null,
                'mismatch_reject_reason' => null,
            ]);

            return $this->loadInvoice($invoice);
        });
    }

    public function rejectMismatch(PurchaseInvoice $purchaseInvoice, string $reason, User $actor): PurchaseInvoice
    {
        return DB::transaction(function () use ($purchaseInvoice, $reason, $actor): PurchaseInvoice {
            $invoice = PurchaseInvoice::query()
                ->with('project')
                ->lockForUpdate()
                ->findOrFail($purchaseInvoice->getKey());

            $this->ensureCanRejectMismatchForProject($actor, $invoice->project);

            if (! $invoice->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => ['Hanya purchase invoice draft yang bisa ditolak mismatch-nya.'],
                ]);
            }

            $this->matchingService->evaluateInvoice($invoice, $actor);
            $invoice->refresh();

            if ($invoice->matching_status !== 'mismatch') {
                throw ValidationException::withMessages([
                    'matching_status' => ['Invoice tidak berada pada status mismatch.'],
                ]);
            }

            $invoice->update([
                'matching_status' => 'mismatch',
                'mismatch_approved_by' => null,
                'mismatch_approved_at' => null,
                'mismatch_reason' => null,
                'mismatch_rejected_by' => $actor->getKey(),
                'mismatch_rejected_at' => now(),
                'mismatch_reject_reason' => trim($reason),
            ]);

            return $this->loadInvoice($invoice);
        });
    }

    public function loadInvoice(PurchaseInvoice $purchaseInvoice): PurchaseInvoice
    {
        return $purchaseInvoice->fresh([
            'project',
            'vendor',
            'purchaseOrder',
            'creator',
            'poster',
            'items.material',
            'items.purchaseOrderItem',
            'items.goodsReceiptItem.goodsReceipt',
            'matchResults' => fn ($query) => $query->latest('evaluated_at')->latest('created_at'),
        ]);
    }

    private function normalizeItems(PurchaseOrder $purchaseOrder, array $items): Collection
    {
        $items = Collection::make($items);

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => ['Purchase invoice requires at least one item.'],
            ]);
        }

        $purchaseOrderItems = $purchaseOrder->items->keyBy(fn (PurchaseOrderItem $item) => (string) $item->getKey());

        return $items->map(function (array $item, int $index) use ($purchaseOrderItems): array {
            $purchaseOrderItemId = (string) Arr::get($item, 'purchase_order_item_id');
            /** @var PurchaseOrderItem|null $purchaseOrderItem */
            $purchaseOrderItem = $purchaseOrderItems->get($purchaseOrderItemId);

            if (! $purchaseOrderItem instanceof PurchaseOrderItem) {
                throw ValidationException::withMessages([
                    "items.$index.purchase_order_item_id" => ['Purchase order item must belong to purchase order.'],
                ]);
            }

            $goodsReceiptItemId = Arr::get($item, 'goods_receipt_item_id');
            $goodsReceiptItem = null;

            if (is_string($goodsReceiptItemId) && $goodsReceiptItemId !== '') {
                $goodsReceiptItem = GoodsReceiptItem::query()
                    ->with('goodsReceipt')
                    ->whereKey($goodsReceiptItemId)
                    ->first();

                if (! $goodsReceiptItem instanceof GoodsReceiptItem) {
                    throw ValidationException::withMessages([
                        "items.$index.goods_receipt_item_id" => ['Goods receipt item is not valid.'],
                    ]);
                }

                if ((string) $goodsReceiptItem->purchase_order_item_id !== (string) $purchaseOrderItem->getKey()) {
                    throw ValidationException::withMessages([
                        "items.$index.goods_receipt_item_id" => ['Goods receipt item must belong to selected purchase order item.'],
                    ]);
                }
            }

            $quantity = number_format((float) Arr::get($item, 'quantity', 0), 4, '.', '');
            $unitPrice = number_format((float) Arr::get($item, 'unit_price', 0), 2, '.', '');
            $discountAmount = number_format((float) Arr::get($item, 'discount_amount', 0), 2, '.', '');
            $taxAmount = number_format((float) Arr::get($item, 'tax_amount', 0), 2, '.', '');

            if (bccomp($quantity, '0', 4) <= 0) {
                throw ValidationException::withMessages([
                    "items.$index.quantity" => ['Quantity must be greater than zero.'],
                ]);
            }

            if (bccomp($unitPrice, '0', 2) < 0) {
                throw ValidationException::withMessages([
                    "items.$index.unit_price" => ['Unit price must be zero or greater.'],
                ]);
            }

            if (bccomp($discountAmount, '0', 2) < 0 || bccomp($taxAmount, '0', 2) < 0) {
                throw ValidationException::withMessages([
                    "items.$index.discount_amount" => ['Discount and tax must be zero or greater.'],
                ]);
            }

            $lineBase = bcmul($quantity, $unitPrice, 2);
            $lineTotal = bcadd(bcsub($lineBase, $discountAmount, 2), $taxAmount, 2);

            if (bccomp($lineTotal, '0', 2) < 0) {
                throw ValidationException::withMessages([
                    "items.$index.line_total" => ['Line total must be zero or greater.'],
                ]);
            }

            return [
                'purchase_order_item' => $purchaseOrderItem,
                'goods_receipt_item' => $goodsReceiptItem,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'line_total' => $lineTotal,
                'notes' => Arr::get($item, 'notes'),
            ];
        });
    }

    private function calculateTotals(Collection $items): array
    {
        $subtotal = '0.00';
        $discount = '0.00';
        $tax = '0.00';
        $total = '0.00';

        foreach ($items as $item) {
            $lineBase = bcmul($item['quantity'], $item['unit_price'], 2);
            $subtotal = bcadd($subtotal, $lineBase, 2);
            $discount = bcadd($discount, $item['discount_amount'], 2);
            $tax = bcadd($tax, $item['tax_amount'], 2);
            $total = bcadd($total, $item['line_total'], 2);
        }

        return [
            'subtotal_amount' => $subtotal,
            'discount_amount' => $discount,
            'tax_amount' => $tax,
            'total_amount' => $total,
        ];
    }

    private function ensureInvoiceNumberUnique(string $vendorId, string $invoiceNumber, ?string $ignoreInvoiceId = null): void
    {
        $query = PurchaseInvoice::query()
            ->where('vendor_id', $vendorId)
            ->where('invoice_number', $invoiceNumber);

        if ($ignoreInvoiceId !== null) {
            $query->where('id', '!=', $ignoreInvoiceId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'invoice_number' => ['Invoice number already exists for this vendor.'],
            ]);
        }
    }

    private function ensureInvoiceProjectScope(Project $project, PurchaseOrder $purchaseOrder): void
    {
        if ((string) $purchaseOrder->project_id !== (string) $project->getKey()) {
            abort(404);
        }
    }

    private function ensureCanCreateForProject(User $actor, Project $project): void
    {
        if (! $actor->can('procurement.invoices.create') || ! $actor->hasOperationalAccessTo($project)) {
            abort(403, 'Anda tidak memiliki akses untuk membuat purchase invoice pada proyek ini.');
        }
    }

    private function ensureCanUpdateForProject(User $actor, Project $project): void
    {
        if (! $actor->can('procurement.invoices.update') || ! $actor->hasOperationalAccessTo($project)) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah purchase invoice pada proyek ini.');
        }
    }

    private function ensureCanPostForProject(User $actor, Project $project): void
    {
        if (! $actor->can('procurement.invoices.post') || ! $actor->hasOperationalAccessTo($project)) {
            abort(403, 'Anda tidak memiliki akses untuk memposting purchase invoice pada proyek ini.');
        }
    }

    private function ensureCanApproveMismatchForProject(User $actor, Project $project): void
    {
        if (! $actor->can('procurement.invoices.mismatch.approve') || ! $actor->hasOperationalAccessTo($project)) {
            abort(403, 'Anda tidak memiliki akses untuk approval mismatch purchase invoice pada proyek ini.');
        }
    }

    private function ensureCanRejectMismatchForProject(User $actor, Project $project): void
    {
        if (! $actor->can('procurement.invoices.mismatch.reject') || ! $actor->hasOperationalAccessTo($project)) {
            abort(403, 'Anda tidak memiliki akses untuk menolak mismatch purchase invoice pada proyek ini.');
        }
    }

    private function generateDocumentNumber(): string
    {
        $datePrefix = now()->format('Ymd');

        $latest = PurchaseInvoice::query()
            ->where('document_number', 'like', sprintf('PINV-%s-%%', $datePrefix))
            ->orderByDesc('document_number')
            ->lockForUpdate()
            ->value('document_number');

        $lastSequence = 0;

        if (is_string($latest) && preg_match('/^PINV-\d{8}-(\d{3})$/', $latest, $matches) === 1) {
            $lastSequence = (int) $matches[1];
        }

        return sprintf('PINV-%s-%03d', $datePrefix, $lastSequence + 1);
    }
}
