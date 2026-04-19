<?php

namespace App\Domain\DailyReport\Models;

use App\Domain\Master\Models\Equipment;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'daily_report_id',
    'equipment_id',
    'hm_start',
    'hm_end',
    'hm_used',
    'condition',
    'operator_name',
    'fuel_filled',
])]
class DailyReportEquipment extends BaseModel
{
    protected $table = 'daily_report_equipment';

    protected function casts(): array
    {
        return [
            'hm_start' => 'decimal:2',
            'hm_end' => 'decimal:2',
            'hm_used' => 'decimal:2',
            'fuel_filled' => 'decimal:2',
        ];
    }

    public function dailyReport(): BelongsTo
    {
        return $this->belongsTo(DailyReport::class, 'daily_report_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }
}
