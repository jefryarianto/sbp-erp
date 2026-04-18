<?php

namespace App\Domain\RAP\Models;

use App\Domain\Master\Models\Material;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['rap_item_id', 'material_id', 'quantity_per_unit', 'unit_price', 'total_quantity', 'total_cost', 'waste_factor'])]
class RAPMaterial extends BaseModel
{
    protected $table = 'rap_materials';

    protected function casts(): array
    {
        return [
            'quantity_per_unit' => 'decimal:6',
            'unit_price' => 'decimal:2',
            'total_quantity' => 'decimal:6',
            'total_cost' => 'decimal:2',
            'waste_factor' => 'decimal:2',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(RAPItem::class, 'rap_item_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }
}
