<?php

namespace App\Domain\Procurement\Models;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'purchase_invoice_id',
    'purchase_invoice_item_id',
    'evaluation_batch_id',
    'evaluated_by',
    'ordered_qty',
    'received_qty',
    'invoiced_qty',
    'qty_variance',
    'ordered_price',
    'invoiced_price',
    'price_variance',
    'tolerance_qty',
    'tolerance_price',
    'status_item',
    'reason_code',
    'reason_note',
    'evaluated_at',
])]
class PurchaseInvoiceMatchResult extends BaseModel
{
    protected $table = 'purchase_invoice_match_results';

    protected function casts(): array
    {
        return [
            'ordered_qty' => 'decimal:4',
            'received_qty' => 'decimal:4',
            'invoiced_qty' => 'decimal:4',
            'qty_variance' => 'decimal:4',
            'ordered_price' => 'decimal:2',
            'invoiced_price' => 'decimal:2',
            'price_variance' => 'decimal:2',
            'tolerance_qty' => 'decimal:4',
            'tolerance_price' => 'decimal:2',
            'evaluated_at' => 'datetime',
        ];
    }

    public function purchaseInvoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class, 'purchase_invoice_id');
    }

    public function purchaseInvoiceItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoiceItem::class, 'purchase_invoice_item_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }
}
