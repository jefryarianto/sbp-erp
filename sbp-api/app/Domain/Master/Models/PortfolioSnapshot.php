<?php

namespace App\Domain\Master\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable([
    'snapshot_date',
    'total_projects',
    'active_projects',
    'completed_projects',
    'not_started',
    'excellent',
    'warning',
    'danger',
    'avg_spi',
    'avg_cpi',
    'avg_progress',
])]
class PortfolioSnapshot extends BaseModel
{
    protected $table = 'portfolio_snapshots';
}
