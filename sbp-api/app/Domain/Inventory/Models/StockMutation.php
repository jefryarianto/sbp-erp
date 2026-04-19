<?php

namespace App\Domain\Inventory\Models;

use App\Domain\Master\Models\Material;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'mutation_code',
    'mutation_date',
    'source_type',
    'destination_type',
    'material_id',
    'quantity',
    'reference_type',
    'reference_id',
    'unit_cost',
    'created_by',
])]
class StockMutation extends BaseModel
{
    protected $table = 'stock_mutations';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'mutation_date' => 'datetime',
            'quantity' => 'decimal:4',
            'unit_cost' => 'decimal:2',
        ];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }
}
