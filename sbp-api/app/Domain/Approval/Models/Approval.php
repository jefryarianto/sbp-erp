<?php

namespace App\Domain\Approval\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'approvable_type',
    'approvable_id',
    'flow_id',
    'current_level',
    'status',
])]
class Approval extends BaseModel
{
    protected $table = 'approvals';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'current_level' => 'integer',
        ];
    }

    public function flow(): BelongsTo
    {
        return $this->belongsTo(ApprovalFlow::class, 'flow_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ApprovalHistory::class, 'approval_id');
    }
}
