<?php

namespace App\Domain\Procurement\Models;

use App\Domain\Master\Models\Material;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'purchase_requisition_id',
    'material_id',
    'quantity_requested',
    'quantity_ordered',
    'notes',
])]
class PurchaseRequisitionItem extends BaseModel
{
    protected $table = 'purchase_requisition_items';

    protected function casts(): array
    {
        return [
            'quantity_requested' => 'decimal:4',
            'quantity_ordered' => 'decimal:4',
        ];
    }

    public function purchaseRequisition(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequisition::class, 'purchase_requisition_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class, 'purchase_requisition_item_id');
    }
}
