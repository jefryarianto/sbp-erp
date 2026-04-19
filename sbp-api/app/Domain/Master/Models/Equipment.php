<?php

namespace App\Domain\Master\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['code', 'name', 'category_id', 'type', 'ownership', 'hourly_rate', 'fuel_rate', 'status'])]
class Equipment extends BaseModel
{
    use HasFactory;

    protected $table = 'equipment';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'hourly_rate' => 'decimal:2',
            'fuel_rate' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'category_id');
    }
}
