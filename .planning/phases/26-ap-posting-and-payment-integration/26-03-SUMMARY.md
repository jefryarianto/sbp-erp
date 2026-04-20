---
phase: 26-ap-posting-and-payment-integration
plan: "03"
subsystem: Procurement / Accounts Payable
tags:
  - procurement
  - accounts-payable
  - payments
  - api
dependency_graph:
  requires:
    - 26-01
  provides:
    - AP-03
    - AP-04
    - AP-05
tech_stack:
  added:
    - Laravel Service
    - Form Request validation
    - REST API endpoints
  patterns:
    - DB transactions
    - UUID primary keys
    - Permission-based authorization
key_files:
  created:
    - sbp-api/app/Domain/Procurement/Services/AccountPayablePaymentService.php
    - sbp-api/app/Http/Requests/Api/CreateAccountPayablePaymentRequest.php
  modified:
    - sbp-api/app/Http/Controllers/Api/AccountPayableController.php
    - sbp-api/routes/api.php
    - sbp-api/database/seeders/PermissionSeeder.php
decisions:
  - Menggunakan document number format PAY/YYYYMMDD/XXXXXX
  - Payment validation: payment_amount <= outstanding_amount
  - Void AP memerlukan tidak ada payment
  - Permission: procurement.payments.view, create, manage
metrics:
  duration: ~3 menit
  tasks_completed: 5
  files_created: 2
  files_modified: 4
  commit: d3d5410
  completed_date: "20 April 2026"
---

# Phase 26 Plan 03: AP Payment Recording

## Ringkasan

Membuat service dan endpoint untuk pembayaran AP parsial dan penuh dengan validasi saldo.

## Apa yang Dibangun

### 1. AccountPayablePaymentService
- Method `recordPayment(AccountPayable $ap, array $data, User $actor)`:
  - Validasi status open/partially_paid
  - Validasi payment_amount <= outstanding_amount
  - DB transaction
  - Buat AccountPayablePayment
  - Update AccountPayable (paid_amount, outstanding, status)
  - Buat AccountPayableLedgerMovement
- Method `voidAccountPayable(AccountPayable $ap, User $actor, ?string $reason)`:
  - Validasi belum ada payments
  - Update status ke void
  - Buat ledger movement TYPE_VOID
- Document number format: PAY/YYYYMMDD/XXXXXX

### 2. CreateAccountPayablePaymentRequest
- Rules:
  - account_payable_id: nullable, uuid, exists
  - payment_date: required, date
  - payment_amount: required, numeric, min:0.01
  - payment_method: required, in:cash,bank_transfer,cheque,credit_note
  - reference_number: nullable, string, max:100
  - notes: nullable, string, max:500

### 3. API Endpoints
- POST /api/account-payables/{accountPayable}/payments
  - Validasi AP belum void/paid
  - Permission check (handled in controller)
- POST /api/account-payables/{accountPayable}/void
  - Validasi belum ada payments
  - Permission check (handled in controller)

### 4. Permissions
- procurement.payments.view
- procurement.payments.create
- procurement.payments.manage
- Added to admin and project_manager roles

## Verifikasi

- [x] PHP syntax valid untuk semua file
- [x] Service menggunakan DB transaction
- [x] Document number generation: PAY/YYYYMMDD/XXXXXX
- [x] Validasi payment_amount <= outstanding_amount
- [x] Void constraint: tidak ada payments
- [x] Routes ditambahkan di api.php

## Deviations from Plan

None - plan executed exactly as written.

## Auth Gates

None - permissions ditambahkan di PermissionSeeder.

## Threat Flags

None - API endpoints dengan authorization via Sanctum.

## Known Stubs

None.

## Self-Check: PASSED

- ✅ AccountPayablePaymentService.php syntax valid
- ✅ CreateAccountPayablePaymentRequest.php syntax valid
- ✅ AccountPayableController.php syntax valid
- ✅ Routes ditambahkan di api.php (2 lokasi)
- ✅ Permissions ditambahkan di PermissionSeeder.php
- ✅ Commit d3d5410 exists