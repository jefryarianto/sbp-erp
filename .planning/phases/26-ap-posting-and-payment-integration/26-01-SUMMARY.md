---
phase: 26-ap-posting-and-payment-integration
plan: "01"
subsystem: Procurement / Accounts Payable
tags:
  - procurement
  - accounts-payable
  - data-model
dependency_graph:
  requires:
    - 25-03
  provides:
    - AP-01
    - AP-02
tech_stack:
  added:
    - Laravel migrations
    - Eloquent models
  patterns:
    - UUID primary keys
    - Enum status constants
    - HasManyThrough relationship
key_files:
  created:
    - sbp-api/database/migrations/2026_04_20_000001_create_account_payables_table.php
    - sbp-api/database/migrations/2026_04_20_000002_create_account_payable_payments_table.php
    - sbp-api/database/migrations/2026_04_20_000003_create_account_payable_ledger_movements_table.php
    - sbp-api/app/Domain/Procurement/Models/AccountPayable.php
    - sbp-api/app/Domain/Procurement/Models/AccountPayablePayment.php
    - sbp-api/app/Domain/Procurement/Models/AccountPayableLedgerMovement.php
  modified:
    - sbp-api/app/Domain/Procurement/Models/PurchaseInvoice.php
decisions:
  - Menggunakan enum field untuk status AP (open, partially_paid, paid, void)
  - Menggunakan enum field untuk movement_type (created, payment, adjustment, void)
  - Cascade delete untuk payment dan ledger saat AP dihapus
metrics:
  duration: ~5 menit
  tasks_completed: 4
  files_created: 6
  files_modified: 1
  commit: f9fc83d
  completed_date: "20 April 2026"
---

# Phase 26 Plan 01: AccountPayable Data Models

## Ringkasan

Membuat model data AccountPayable, AccountPayablePayment, dan AccountPayableLedgerMovement untuk tracking hutang dagang per vendor.

## Apa yang Dibangun

### 1. AccountPayable Model
- Tabel `account_payables` dengan UUID PK
- Kolom: document_number, purchase_invoice_id, vendor_id, project_id, original_amount, paid_amount, outstanding_amount, status, due_date, posted_at, voided_at, notes, created_by
- Status enum: open, partially_paid, paid, void
- Relasi ke PurchaseInvoice, Vendor, Project
- Method helpers: isOpen(), isPartiallyPaid(), isPaid(), isVoid(), isOverdue()

### 2. AccountPayablePayment Model
- Tabel `account_payable_payments` dengan UUID PK
- Kolom: account_payable_id, document_number, payment_date, payment_amount, payment_method, reference_number, notes, created_by
- Payment method enum: cash, bank_transfer, cheque, credit_note
- Relasi ke AccountPayable

### 3. AccountPayableLedgerMovement Model
- Tabel `account_payable_ledger_movements` dengan UUID PK
- Kolom: account_payable_id, movement_type, amount, balance_after, reference_type, reference_id, notes, created_by
- Movement type enum: created, payment, adjustment, void
- Relasi ke AccountPayable

### 4. PurchaseInvoice Relations
- accountPayable() -> HasOne(AccountPayable::class)
- payments() -> HasManyThrough(AccountPayablePayment::class, AccountPayable::class)

## Verifikasi

- [x] Migration dapat di-pretend tanpa error
- [x] Enum fields didefinisikan dengan benar
- [x] UUID PK menggunakan trait UsesUuidPrimaryKey
- [x] Foreign keys configured dengan onDelete restrict/cascade
- [x] indexes untuk query performance

## Deviations from Plan

None - plan executed exactly as written.

## Auth Gates

None.

## Threat Flags

None - model data tidak expose endpoint baru.

## Self-Check: PASSED

- ✅ All migration files exist and valid
- ✅ All model files created with proper namespace
- ✅ Enum constants defined correctly
- ✅ Relations properly configured
- ✅ Commit f9fc83d exists