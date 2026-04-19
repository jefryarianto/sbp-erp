<?php

namespace App\Domain\Procurement\Models;

use App\Domain\Master\Models\Material;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'goods_receipt_id',
    'purchase_order_item_id',
    'material_id',
    'quantity_received',
    'unit',
    'condition',
    'notes',
])]
class GoodsReceiptItem extends BaseModel
{
    protected $table = 'goods_receipt_items';

    protected function casts(): array
    {
        return [
            'quantity_received' => 'decimal:4',
        ];
    }

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class, 'goods_receipt_id');
    }

    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function purchaseInvoiceItems(): HasMany
    {
        return $this->hasMany(PurchaseInvoiceItem::class, 'goods_receipt_item_id');
    }

    public function isGood(): bool
    {
        return $this->condition === 'good';
    }

    public function isDamaged(): bool
    {
        return $this->condition === 'damaged';
    }

    public function isPartial(): bool
    {
        return $this->condition === 'partial';
    }
}
