<?php

namespace App\Domain\Procurement\Models;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'account_payable_id',
    'document_number',
    'payment_date',
    'payment_amount',
    'payment_method',
    'reference_number',
    'notes',
    'created_by',
])]
class AccountPayablePayment extends BaseModel
{
    protected $table = 'account_payable_payments';

    public const METHOD_CASH = 'cash';
    public const METHOD_BANK_TRANSFER = 'bank_transfer';
    public const METHOD_CHEQUE = 'cheque';
    public const METHOD_CREDIT_NOTE = 'credit_note';

    public const METHODS = [
        self::METHOD_CASH,
        self::METHOD_BANK_TRANSFER,
        self::METHOD_CHEQUE,
        self::METHOD_CREDIT_NOTE,
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'payment_amount' => 'decimal:2',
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
}
