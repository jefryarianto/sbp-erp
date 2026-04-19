<?php

namespace App\Domain\DailyReport\Models;

use App\Domain\Master\Models\Material;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'daily_report_id',
    'material_id',
    'quantity',
])]
class DailyReportMaterialUsage extends BaseModel
{
    protected $table = 'daily_report_material_usage';

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
        ];
    }

    public function dailyReport(): BelongsTo
    {
        return $this->belongsTo(DailyReport::class, 'daily_report_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }
}
