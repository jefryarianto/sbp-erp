<?php

namespace App\Domain\Procurement\Models;

use App\Domain\Approval\Models\Approval;
use App\Domain\Master\Models\Project;
use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'document_number',
    'project_id',
    'requested_by',
    'status',
    'notes',
    'submitted_at',
    'approved_at',
    'rejected_at',
])]
class PurchaseRequisition extends BaseModel
{
    protected $table = 'purchase_requisitions';

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseRequisitionItem::class, 'purchase_requisition_id');
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'purchase_requisition_id');
    }

    public function approval(): HasOne
    {
        return $this->hasOne(Approval::class, 'approvable_id')
            ->where('approvable_type', 'purchase_requisitions');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isFinalized(): bool
    {
        return in_array($this->status, ['approved', 'rejected', 'converted'], true);
    }
}
