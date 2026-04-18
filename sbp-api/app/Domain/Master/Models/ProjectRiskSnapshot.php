<?php

namespace App\Domain\Master\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'project_id',
    'snapshot_date',
    'progress_percent',
    'spi',
    'cpi',
    'risk_score',
    'risk_level',
    'status',
])]
class ProjectRiskSnapshot extends BaseModel
{
    protected $table = 'project_risk_snapshots';

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
