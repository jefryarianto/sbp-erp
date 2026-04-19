<?php

namespace App\Domain\RAP\Models;

use App\Domain\Master\Models\LaborType;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['rap_item_id', 'labor_type_id', 'rate_per_unit', 'total_cost'])]
class RAPLaborRate extends BaseModel
{
    protected $table = 'rap_labor_rates';

    protected function casts(): array
    {
        return [
            'rate_per_unit' => 'decimal:2',
            'total_cost' => 'decimal:2',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(RAPItem::class, 'rap_item_id');
    }

    public function laborType(): BelongsTo
    {
        return $this->belongsTo(LaborType::class, 'labor_type_id');
    }
}
