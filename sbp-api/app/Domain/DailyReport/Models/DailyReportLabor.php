<?php

namespace App\Domain\DailyReport\Models;

use App\Domain\Master\Models\LaborType;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'daily_report_id',
    'labor_type_id',
    'quantity',
])]
class DailyReportLabor extends BaseModel
{
    protected $table = 'daily_report_labor';

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function dailyReport(): BelongsTo
    {
        return $this->belongsTo(DailyReport::class, 'daily_report_id');
    }

    public function laborType(): BelongsTo
    {
        return $this->belongsTo(LaborType::class, 'labor_type_id');
    }
}
