<?php

namespace App\Domain\Procurement\Models;

use App\Domain\Master\Models\Project;
use App\Domain\Master\Models\Vendor;
use App\Models\BaseModel;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'document_number',
    'purchase_invoice_id',
    'vendor_id',
    'project_id',
    'original_amount',
    'paid_amount',
    'outstanding_amount',
    'status',
    'due_date',
    'posted_at',
    'voided_at',
    'notes',
    'created_by',
])]
class AccountPayable extends BaseModel
{
    protected $table = 'account_payables';

    public const STATUS_OPEN = 'open';
    public const STATUS_PARTIALLY_PAID = 'partially_paid';
    public const STATUS_PAID = 'paid';
    public const STATUS_VOID = 'void';

    public const STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_PARTIALLY_PAID,
        self::STATUS_PAID,
        self::STATUS_VOID,
    ];

    protected function casts(): array
    {
        return [
            'original_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'outstanding_amount' => 'decimal:2',
            'due_date' => 'date',
            'posted_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function purchaseInvoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class, 'purchase_invoice_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(AccountPayablePayment::class, 'account_payable_id');
    }

    public function ledgerMovements(): HasMany
    {
        return $this->hasMany(AccountPayableLedgerMovement::class, 'account_payable_id');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isPartiallyPaid(): bool
    {
        return $this->status === self::STATUS_PARTIALLY_PAID;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isVoid(): bool
    {
        return $this->status === self::STATUS_VOID;
    }

    public function isOverdue(): bool
    {
        return !$this->isPaid() && !$this->isVoid() && $this->due_date->isPast();
    }

    /**
     * Scope to filter by project.
     */
    public function scopeProject(Builder $query, Project $project): Builder
    {
        return $query->where('project_id', $project->getKey());
    }

    /**
     * Scope to filter by vendor.
     */
    public function scopeVendor(Builder $query, Vendor $vendor): Builder
    {
        return $query->where('vendor_id', $vendor->getKey());
    }

    /**
     * Scope to filter by status.
     */
    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to filter outstanding payables (outstanding_amount > 0).
     */
    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->where('outstanding_amount', '>', '0');
    }

    /**
     * Check if the payable is fully paid.
     */
    public function isFullyPaid(): bool
    {
        return bccomp($this->outstanding_amount, '0', 2) <= 0;
    }

    /**
     * Get the outstanding amount attribute.
     * Returns calculated outstanding if paid_amount has changed.
     */
    public function getOutstandingAmountAttribute(): string
    {
        return $this->attributes['outstanding_amount'] ?? '0.00';
    }
}
