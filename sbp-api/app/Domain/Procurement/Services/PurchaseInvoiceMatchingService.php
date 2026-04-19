<?php

namespace App\Domain\Procurement\Services;

use App\Domain\Procurement\Models\PurchaseInvoice;
use App\Domain\Procurement\Models\PurchaseInvoiceItem;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PurchaseInvoiceMatchingService
{
    private const DEFAULT_TOLERANCE_QTY = '0.0000';

    private const DEFAULT_TOLERANCE_PRICE = '0.00';

    public function evaluateInvoice(PurchaseInvoice $purchaseInvoice, ?User $actor = null): PurchaseInvoice
    {
        return DB::transaction(function () use ($purchaseInvoice, $actor): PurchaseInvoice {
            /** @var PurchaseInvoice $invoice */
            $invoice = PurchaseInvoice::query()
                ->with([
                    'items.purchaseOrderItem',
                    'items.goodsReceiptItem',
                ])
                ->lockForUpdate()
                ->findOrFail($purchaseInvoice->getKey());

            $evaluationBatchId = (string) Str::uuid();
            $evaluatedAt = now();
            $status = 'matched';

            foreach ($invoice->items as $item) {
                $result = $this->evaluateItem($item);

                if ($result['status_item'] === 'mismatch') {
                    $status = 'mismatch';
                }

                $invoice->matchResults()->create([
                    'purchase_invoice_item_id' => $item->getKey(),
                    'evaluation_batch_id' => $evaluationBatchId,
                    'evaluated_by' => $actor?->getKey(),
                    'ordered_qty' => $result['ordered_qty'],
                    'received_qty' => $result['received_qty'],
                    'invoiced_qty' => $result['invoiced_qty'],
                    'qty_variance' => $result['qty_variance'],
                    'ordered_price' => $result['ordered_price'],
                    'invoiced_price' => $result['invoiced_price'],
                    'price_variance' => $result['price_variance'],
                    'tolerance_qty' => self::DEFAULT_TOLERANCE_QTY,
                    'tolerance_price' => self::DEFAULT_TOLERANCE_PRICE,
                    'status_item' => $result['status_item'],
                    'reason_code' => $result['reason_code'],
                    'reason_note' => $result['reason_note'],
                    'evaluated_at' => $evaluatedAt,
                ]);
            }

            if ($invoice->items->isEmpty()) {
                $status = 'pending';
            }

            if ($invoice->matching_status !== 'overridden') {
                $invoice->update([
                    'matching_status' => $status,
                    'matched_at' => $status === 'matched' ? $evaluatedAt : null,
                    'mismatch_rejected_by' => null,
                    'mismatch_rejected_at' => null,
                    'mismatch_reject_reason' => null,
                ]);
            }

            return $invoice->fresh([
                'items.purchaseOrderItem',
                'items.goodsReceiptItem',
                'matchResults' => fn ($query) => $query->latest('evaluated_at')->latest('created_at'),
            ]);
        });
    }

    private function evaluateItem(PurchaseInvoiceItem $invoiceItem): array
    {
        $purchaseOrderItem = $invoiceItem->purchaseOrderItem;
        $goodsReceiptItem = $invoiceItem->goodsReceiptItem;

        $orderedQty = $purchaseOrderItem !== null
            ? number_format((float) $purchaseOrderItem->quantity_ordered, 4, '.', '')
            : '0.0000';
        $receivedQty = $goodsReceiptItem !== null
            ? number_format((float) $goodsReceiptItem->quantity_received, 4, '.', '')
            : '0.0000';
        $invoicedQty = number_format((float) $invoiceItem->quantity, 4, '.', '');
        $qtyVariance = bcsub($invoicedQty, $receivedQty, 4);

        $orderedPrice = $purchaseOrderItem !== null
            ? number_format((float) $purchaseOrderItem->unit_price, 2, '.', '')
            : '0.00';
        $invoicedPrice = number_format((float) $invoiceItem->unit_price, 2, '.', '');
        $priceVariance = bcsub($invoicedPrice, $orderedPrice, 2);

        $reasonCodes = Collection::make();
        if ($goodsReceiptItem === null) {
            $reasonCodes->push('missing_goods_receipt');
        }

        if (bccomp($invoicedQty, bcadd($receivedQty, self::DEFAULT_TOLERANCE_QTY, 4), 4) === 1) {
            $reasonCodes->push('qty_exceeds_received');
        }

        if (bccomp($invoicedQty, bcadd($orderedQty, self::DEFAULT_TOLERANCE_QTY, 4), 4) === 1) {
            $reasonCodes->push('qty_exceeds_ordered');
        }

        if (bccomp($this->absDecimal($priceVariance, 2), self::DEFAULT_TOLERANCE_PRICE, 2) === 1) {
            $reasonCodes->push('price_mismatch');
        }

        $isMismatch = $reasonCodes->isNotEmpty();

        return [
            'ordered_qty' => $orderedQty,
            'received_qty' => $receivedQty,
            'invoiced_qty' => $invoicedQty,
            'qty_variance' => $qtyVariance,
            'ordered_price' => $orderedPrice,
            'invoiced_price' => $invoicedPrice,
            'price_variance' => $priceVariance,
            'status_item' => $isMismatch ? 'mismatch' : 'matched',
            'reason_code' => $reasonCodes->first(),
            'reason_note' => $reasonCodes->implode(','),
        ];
    }

    private function absDecimal(string $value, int $scale): string
    {
        if (str_starts_with($value, '-')) {
            return bcmul($value, '-1', $scale);
        }

        return $value;
    }
}
