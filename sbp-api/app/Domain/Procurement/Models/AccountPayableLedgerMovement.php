<?php

namespace App\Domain\Procurement\Models;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'account_payable_id',
    'movement_type',
    'amount',
    'balance_after',
    'reference_type',
    'reference_id',
    'notes',
    'created_by',
])]
class AccountPayableLedgerMovement extends BaseModel
{
    protected $table = 'account_payable_ledger_movements';

    public const TYPE_CREATED = 'created';
    public const TYPE_PAYMENT = 'payment';
    public const TYPE_ADJUSTMENT = 'adjustment';
    public const TYPE_VOID = 'void';

    public const TYPES = [
        self::TYPE_CREATED,
        self::TYPE_PAYMENT,
        self::TYPE_ADJUSTMENT,
        self::TYPE_VOID,
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
        ];
    }

    public function accountPayable(): BelongsTo
    {
        return $this->belongsTo(AccountPayable::class, 'account_payable_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isCreated(): bool
    {
        return $this->movement_type === self::TYPE_CREATED;
    }

    public function isPayment(): bool
    {
        return $this->movement_type === self::TYPE_PAYMENT;
    }

    public function isAdjustment(): bool
    {
        return $this->movement_type === self::TYPE_ADJUSTMENT;
    }

    public function isVoid(): bool
    {
        return $this->movement_type === self::TYPE_VOID;
    }
}