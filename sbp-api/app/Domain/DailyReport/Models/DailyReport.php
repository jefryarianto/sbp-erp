<?php

namespace App\Domain\DailyReport\Models;

use App\Domain\Approval\Models\Approval;
use App\Domain\Master\Models\Project;
use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'project_id',
    'report_date',
    'shift',
    'weather',
    'weather_impact',
    'created_by',
    'status',
    'approval_level',
])]
class DailyReport extends BaseModel
{
    use HasFactory;

    protected $table = 'daily_reports';

    public function isLocked(): bool
    {
        return $this->status === 'approved';
    }

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'approval_level' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function workItems(): HasMany
    {
        return $this->hasMany(DailyReportWorkItem::class, 'daily_report_id');
    }

    public function equipmentUsages(): HasMany
    {
        return $this->hasMany(DailyReportEquipment::class, 'daily_report_id');
    }

    public function laborEntries(): HasMany
    {
        return $this->hasMany(DailyReportLabor::class, 'daily_report_id');
    }

    public function materialUsages(): HasMany
    {
        return $this->hasMany(DailyReportMaterialUsage::class, 'daily_report_id');
    }

    public function approval(): HasOne
    {
        return $this->hasOne(Approval::class, 'approvable_id')
            ->where('approvable_type', 'daily_reports');
    }
}
