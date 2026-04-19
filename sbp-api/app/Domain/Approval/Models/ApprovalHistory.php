<?php

namespace App\Domain\Approval\Models;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'approval_id',
    'level',
    'approver_user_id',
    'action',
    'action_at',
    'comments',
])]
class ApprovalHistory extends BaseModel
{
    protected $table = 'approval_history';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'action_at' => 'datetime',
        ];
    }

    public function approval(): BelongsTo
    {
        return $this->belongsTo(Approval::class, 'approval_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_user_id');
    }
}
