<?php

namespace App\Domain\DailyReport\Models;

use App\Domain\RAP\Models\RAPItem;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'daily_report_id',
    'rap_item_id',
    'volume_planned',
    'volume_actual',
    'deviation',
    'cumulative_volume',
    'labor_count',
    'calculation_result',
])]
class DailyReportWorkItem extends BaseModel
{
    protected $table = 'daily_report_work_items';

    protected function casts(): array
    {
        return [
            'volume_planned' => 'decimal:4',
            'volume_actual' => 'decimal:4',
            'deviation' => 'decimal:4',
            'cumulative_volume' => 'decimal:4',
            'labor_count' => 'array',
            'calculation_result' => 'array',
        ];
    }

    public function dailyReport(): BelongsTo
    {
        return $this->belongsTo(DailyReport::class, 'daily_report_id');
    }

    public function rapItem(): BelongsTo
    {
        return $this->belongsTo(RAPItem::class, 'rap_item_id');
    }
}
