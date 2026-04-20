<?php

namespace App\Domain\Procurement\Services;

use App\Domain\Procurement\Models\AccountPayable;
use App\Domain\Procurement\Models\AccountPayableLedgerMovement;
use App\Domain\Procurement\Models\AccountPayablePayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountPayablePaymentService
{
    /**
     * Record a payment for an AccountPayable.
     *
     * @param AccountPayable $accountPayable The AP to pay
     * @param array $data Payment data
     * @param User $actor The user performing the action
     * @return AccountPayablePayment The created payment
     * @throws ValidationException If validation fails
     */
    public function recordPayment(AccountPayable $accountPayable, array $data, User $actor): AccountPayablePayment
    {
        return DB::transaction(function () use ($accountPayable, $data, $actor): AccountPayablePayment {
            // Lock the AP for update to prevent concurrent payments
            $ap = AccountPayable::query()
                ->lockForUpdate()
                ->findOrFail($accountPayable->getKey());

            // Validate AP status is open or partially_paid
            if (! in_array($ap->status, [AccountPayable::STATUS_OPEN, AccountPayable::STATUS_PARTIALLY_PAID], true)) {
                throw ValidationException::withMessages([
                    'status' => ['AccountPayable must be open or partially paid to record a payment.'],
                ]);
            }

            // Validate payment amount is valid
            $paymentAmount = $data['payment_amount'];
            $outstandingAmount = $ap->outstanding_amount;

            // Validate payment_amount <= outstanding_amount
            if (bccomp($paymentAmount, $outstandingAmount, 2) > 0) {
                throw ValidationException::withMessages([
                    'payment_amount' => ['Payment amount cannot exceed outstanding amount (' . $outstandingAmount . ').'],
                ]);
            }

            // Validate minimum payment amount
            if (bccomp($paymentAmount, '0.01', 2) < 0) {
                throw ValidationException::withMessages([
                    'payment_amount' => ['Payment amount must be at least 0.01.'],
                ]);
            }

            // Create payment record
            $payment = AccountPayablePayment::query()->create([
                'account_payable_id' => $ap->getKey(),
                'document_number' => $this->generatePaymentDocumentNumber(),
                'payment_date' => $data['payment_date'],
                'payment_amount' => $paymentAmount,
                'payment_method' => $data['payment_method'],
                'reference_number' => $data['reference_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->getKey(),
            ]);

            // Calculate new amounts
            $newPaidAmount = bcadd($ap->paid_amount, $paymentAmount, 2);
            $newOutstandingAmount = bcsub($ap->outstanding_amount, $paymentAmount, 2);

            // Determine new status
            $newStatus = $this->calculateNewStatus($newOutstandingAmount);

            // Update AccountPayable
            $ap->update([
                'paid_amount' => $newPaidAmount,
                'outstanding_amount' => $newOutstandingAmount,
                'status' => $newStatus,
            ]);

            // Create ledger movement for payment
            $ap->ledgerMovements()->create([
                'movement_type' => AccountPayableLedgerMovement::TYPE_PAYMENT,
                'amount' => $paymentAmount,
                'balance_after' => $newOutstandingAmount,
                'reference_type' => AccountPayablePayment::class,
                'reference_id' => $payment->getKey(),
                'notes' => 'Payment recorded: ' . $payment->document_number,
                'created_by' => $actor->getKey(),
            ]);

            return $payment->fresh(['accountPayable', 'creator']);
        });
    }

    /**
     * Void an AccountPayable.
     *
     * Validates that there are no payments recorded before voiding.
     *
     * @param AccountPayable $accountPayable The AP to void
     * @param User $actor The user performing the action
     * @param string|null $reason The reason for voiding
     * @return AccountPayable The voided AccountPayable
     * @throws ValidationException If validation fails
     */
    public function voidAccountPayable(AccountPayable $accountPayable, User $actor, ?string $reason = null): AccountPayable
    {
        return DB::transaction(function () use ($accountPayable, $actor, $reason): AccountPayable {
            // Lock the AP for update
            $ap = AccountPayable::query()
                ->lockForUpdate()
                ->findOrFail($accountPayable->getKey());

            // Validate AP is not already void
            if ($ap->status === AccountPayable::STATUS_VOID) {
                throw ValidationException::withMessages([
                    'status' => ['AccountPayable is already voided.'],
                ]);
            }

            // Validate there are no payments
            $paymentCount = $ap->payments()->count();
            if ($paymentCount > 0) {
                throw ValidationException::withMessages([
                    'payments' => ['Cannot void AccountPayable with existing payments. Reverse payments first.'],
                ]);
            }

            // Update status to void
            $ap->update([
                'status' => AccountPayable::STATUS_VOID,
                'voided_at' => now(),
                'notes' => $ap->notes . "\n" . 'Voided: ' . ($reason ?? 'No reason provided'),
            ]);

            // Create ledger movement for void
            $ap->ledgerMovements()->create([
                'movement_type' => AccountPayableLedgerMovement::TYPE_VOID,
                'amount' => $ap->outstanding_amount,
                'balance_after' => '0.00',
                'reference_type' => AccountPayable::class,
                'reference_id' => $ap->getKey(),
                'notes' => 'AP voided: ' . ($reason ?? 'No reason provided'),
                'created_by' => $actor->getKey(),
            ]);

            return $ap->fresh(['vendor', 'project']);
        });
    }

    /**
     * Calculate the new status based on outstanding amount.
     *
     * @param string $outstandingAmount
     * @return string
     */
    private function calculateNewStatus(string $outstandingAmount): string
    {
        if (bccomp($outstandingAmount, '0', 2) <= 0) {
            return AccountPayable::STATUS_PAID;
        }

        return AccountPayable::STATUS_PARTIALLY_PAID;
    }

    /**
     * Generate unique payment document number.
     * Format: PAY/YYYYMMDD/XXXXXX
     *
     * @return string
     */
    private function generatePaymentDocumentNumber(): string
    {
        $datePrefix = now()->format('Ymd');

        $latest = AccountPayablePayment::query()
            ->where('document_number', 'like', sprintf('PAY/%s/%%', $datePrefix))
            ->orderByDesc('document_number')
            ->lockForUpdate()
            ->value('document_number');

        $lastSequence = 0;

        if (is_string($latest) && preg_match('/^PAY\/(\d{8})\/(\d{6})$/', $latest, $matches) === 1) {
            $lastSequence = (int) $matches[2];
        }

        return sprintf('PAY/%s/%06d', $datePrefix, $lastSequence + 1);
    }
}
