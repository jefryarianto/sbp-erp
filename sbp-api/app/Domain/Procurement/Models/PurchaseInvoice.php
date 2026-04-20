<?php

namespace App\Domain\Procurement\Models;

use App\Domain\Master\Models\Project;
use App\Domain\Master\Models\Vendor;
use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'document_number',
    'purchase_order_id',
    'project_id',
    'vendor_id',
    'created_by',
    'posted_by',
    'invoice_number',
    'invoice_date',
    'due_date',
    'currency_code',
    'status',
    'matching_status',
    'subtotal_amount',
    'discount_amount',
    'tax_amount',
    'total_amount',
    'posted_at',
    'voided_at',
    'matched_at',
    'mismatch_approved_by',
    'mismatch_approved_at',
    'mismatch_reason',
    'mismatch_rejected_by',
    'mismatch_rejected_at',
    'mismatch_reject_reason',
    'notes',
])]
class PurchaseInvoice extends BaseModel
{
    protected $table = 'purchase_invoices';

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date' => 'date',
            'subtotal_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'posted_at' => 'datetime',
            'voided_at' => 'datetime',
            'matched_at' => 'datetime',
            'mismatch_approved_at' => 'datetime',
            'mismatch_rejected_at' => 'datetime',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseInvoiceItem::class, 'purchase_invoice_id');
    }

    public function matchResults(): HasMany
    {
        return $this->hasMany(PurchaseInvoiceMatchResult::class, 'purchase_invoice_id');
    }

    public function accountPayable(): HasOne
    {
        return $this->hasOne(AccountPayable::class, 'purchase_invoice_id');
    }

    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(
            AccountPayablePayment::class,
            AccountPayable::class,
            'purchase_invoice_id',
            'account_payable_id'
        );
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isPosted(): bool
    {
        return $this->status === 'posted';
    }

    public function isVoid(): bool
    {
        return $this->status === 'void';
    }

    public function isMatchingOverridden(): bool
    {
        return $this->matching_status === 'overridden';
    }
}
