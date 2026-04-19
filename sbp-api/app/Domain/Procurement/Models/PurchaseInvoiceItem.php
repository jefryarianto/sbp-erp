<?php

namespace App\Domain\Procurement\Models;

use App\Domain\Master\Models\Material;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'purchase_invoice_id',
    'purchase_order_item_id',
    'goods_receipt_item_id',
    'material_id',
    'quantity',
    'unit_price',
    'discount_amount',
    'tax_amount',
    'line_total',
    'notes',
])]
class PurchaseInvoiceItem extends BaseModel
{
    protected $table = 'purchase_invoice_items';

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
            'unit_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function purchaseInvoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class, 'purchase_invoice_id');
    }

    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }

    public function goodsReceiptItem(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptItem::class, 'goods_receipt_item_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function matchResults(): HasMany
    {
        return $this->hasMany(PurchaseInvoiceMatchResult::class, 'purchase_invoice_item_id');
    }
}
