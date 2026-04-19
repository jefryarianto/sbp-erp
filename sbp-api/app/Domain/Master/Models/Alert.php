<?php

namespace App\Domain\Master\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'scope',
    'project_id',
    'alert_type',
    'alert_level',
    'title',
    'message',
    'metadata',
    'detected_at',
    'is_read',
])]
class Alert extends BaseModel
{
    protected $table = 'alerts';

    protected $casts = [
        'metadata' => 'array',
        'detected_at' => 'datetime',
        'is_read' => 'boolean',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
