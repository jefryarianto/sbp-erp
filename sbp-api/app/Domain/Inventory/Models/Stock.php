<?php

namespace App\Domain\Inventory\Models;

use App\Domain\Master\Models\Material;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'location_type',
    'location_id',
    'material_id',
    'quantity',
    'unit_cost_avg',
])]
class Stock extends BaseModel
{
    protected $table = 'stocks';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
            'unit_cost_avg' => 'decimal:2',
        ];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }
}
