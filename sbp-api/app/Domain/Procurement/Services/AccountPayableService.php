<?php

namespace App\Domain\Procurement\Services;

use App\Domain\Procurement\Models\AccountPayable;
use App\Domain\Procurement\Models\AccountPayableLedgerMovement;
use App\Domain\Procurement\Models\PurchaseInvoice;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountPayableService
{
    /**
     * Post a purchase invoice to create an AccountPayable document.
     *
     * @param PurchaseInvoice $invoice The invoice to post
     * @param User $actor The user performing the action
     * @return AccountPayable The created AccountPayable
     * @throws ValidationException If validation fails
     */
    public function postInvoiceToAccountPayable(PurchaseInvoice $invoice, User $actor): AccountPayable
    {
        return DB::transaction(function () use ($invoice, $actor): AccountPayable {
            // Lock the invoice for update to prevent concurrent posting
            $invoice = PurchaseInvoice::query()
                ->lockForUpdate()
                ->findOrFail($invoice->getKey());

            // Validate invoice doesn't already have an AP
            if ($invoice->accountPayable()->exists()) {
                throw ValidationException::withMessages([
                    'purchase_invoice_id' => ['Invoice already has an associated AccountPayable.'],
                ]);
            }

            // Validate invoice status is posted
            if ($invoice->status !== 'posted') {
                throw ValidationException::withMessages([
                    'status' => ['Invoice must be posted before creating AccountPayable.'],
                ]);
            }

            // Validate matching status is matched or overridden
            if (! in_array($invoice->matching_status, ['matched', 'overridden'], true)) {
                throw ValidationException::withMessages([
                    'matching_status' => ['Invoice matching must be completed before creating AccountPayable.'],
                ]);
            }

            // Create AccountPayable from invoice data
            $accountPayable = AccountPayable::query()->create([
                'document_number' => $this->generateDocumentNumber(),
                'purchase_invoice_id' => $invoice->getKey(),
                'vendor_id' => $invoice->vendor_id,
                'project_id' => $invoice->project_id,
                'original_amount' => $invoice->total_amount,
                'paid_amount' => '0.00',
                'outstanding_amount' => $invoice->total_amount,
                'status' => AccountPayable::STATUS_OPEN,
                'due_date' => $invoice->due_date,
                'posted_at' => now(),
                'created_by' => $actor->getKey(),
            ]);

            // Create initial ledger movement
            $accountPayable->ledgerMovements()->create([
                'movement_type' => AccountPayableLedgerMovement::TYPE_CREATED,
                'amount' => $invoice->total_amount,
                'balance_after' => $invoice->total_amount,
                'reference_type' => PurchaseInvoice::class,
                'reference_id' => $invoice->getKey(),
                'notes' => 'AP created from posted invoice: ' . $invoice->document_number,
                'created_by' => $actor->getKey(),
            ]);

            return $accountPayable->fresh(['vendor', 'project', 'purchaseInvoice']);
        });
    }

    /**
     * Refresh the outstanding balance from payments.
     *
     * @param AccountPayable $accountPayable The AP to refresh
     * @return AccountPayable
     */
    public function refreshOutstandingBalance(AccountPayable $accountPayable): AccountPayable
    {
        $accountPayable = AccountPayable::query()
            ->lockForUpdate()
            ->findOrFail($accountPayable->getKey());

        $totalPaid = $accountPayable->payments()
            ->sum('payment_amount');

        $accountPayable->update([
            'paid_amount' => $totalPaid,
            'outstanding_amount' => bcsub($accountPayable->original_amount, $totalPaid, 2),
        ]);

        $newStatus = $this->calculateStatus($accountPayable);
        if ($newStatus !== $accountPayable->status) {
            $accountPayable->update(['status' => $newStatus]);
        }

        return $accountPayable->fresh(['vendor', 'project']);
    }

    /**
     * Calculate the appropriate status based on paid and outstanding amounts.
     *
     * @param AccountPayable $accountPayable
     * @return string
     */
    private function calculateStatus(AccountPayable $accountPayable): string
    {
        $outstanding = $accountPayable->outstanding_amount;
        $original = $accountPayable->original_amount;

        if (bccomp($outstanding, '0', 2) <= 0) {
            return AccountPayable::STATUS_PAID;
        }

        if (bccomp($accountPayable->paid_amount, '0', 2) > 0) {
            return AccountPayable::STATUS_PARTIALLY_PAID;
        }

        return AccountPayable::STATUS_OPEN;
    }

    /**
     * Generate unique AP document number.
     *
     * @return string
     */
    private function generateDocumentNumber(): string
    {
        $datePrefix = now()->format('Ymd');

        $latest = AccountPayable::query()
            ->where('document_number', 'like', sprintf('AP/%s/%%', $datePrefix))
            ->orderByDesc('document_number')
            ->lockForUpdate()
            ->value('document_number');

        $lastSequence = 0;

        if (is_string($latest) && preg_match('/^AP\/(\d{8})\/(\d{6})$/', $latest, $matches) === 1) {
            $lastSequence = (int) $matches[2];
        }

        return sprintf('AP/%s/%06d', $datePrefix, $lastSequence + 1);
    }
}