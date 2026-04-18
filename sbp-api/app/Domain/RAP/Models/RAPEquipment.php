<?php

namespace App\Domain\RAP\Models;

use App\Domain\Master\Models\Equipment;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['rap_item_id', 'equipment_id', 'hours_per_unit', 'hourly_rate', 'total_hours', 'total_cost'])]
class RAPEquipment extends BaseModel
{
    protected $table = 'rap_equipment';

    protected function casts(): array
    {
        return [
            'hours_per_unit' => 'decimal:4',
            'hourly_rate' => 'decimal:2',
            'total_hours' => 'decimal:4',
            'total_cost' => 'decimal:2',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(RAPItem::class, 'rap_item_id');
    }

    public function equipmentResource(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }
}
