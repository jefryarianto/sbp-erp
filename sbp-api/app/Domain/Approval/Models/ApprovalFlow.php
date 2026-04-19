<?php

namespace App\Domain\Approval\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'flow_name',
    'module',
    'levels',
])]
class ApprovalFlow extends BaseModel
{
    use HasFactory;

    protected $table = 'approval_flows';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'levels' => 'array',
        ];
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class, 'flow_id');
    }
}
