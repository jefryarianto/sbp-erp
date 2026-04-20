---
phase: 26-ap-posting-and-payment-integration
plan: "02"
subsystem: Procurement - Accounts Payable
tags: [ap-posting, service, api]
dependency_graph:
  requires:
    - 26-01
  provides:
    - 27-01
  affects:
    - PurchaseInvoiceService
    - API /account-payables
tech_stack:
  added:
    - AccountPayableService
    - AccountPayableController
  patterns:
    - Transactional posting
    - Ledger movement
key_files:
  created:
    - sbp-api/app/Domain/Procurement/Services/AccountPayableService.php
    - sbp-api/app/Http/Controllers/Api/AccountPayableController.php
  modified:
    - sbp-api/app/Domain/Procurement/Models/AccountPayable.php
    - sbp-api/app/Domain/Procurement/Services/PurchaseInvoiceService.php
    - sbp-api/routes/api.php
decisions:
  - Integrasi AP posting di PurchaseInvoiceService::post() setelah status berubah ke posted
  - Validasi tidak double posting dengan cek accountPayable()->exists()
  - Document number format: AP/YYYYMMDD/XXXXXX
metrics:
  duration: ~15 menit
  completed_date: "20 April 2026"
---

# Phase 26 Plan 02: AP Posting and Payment Integration Summary

## Ringkasan

Membuat service untuk posting invoice menjadi AccountPayable dan update saldo outstanding. Plan ini melengkapi phase 26-01 dengan service layer dan API controller untuk mengelola hutang dagang.

## Apa yang Dibangun

### Task 1: AccountPayableService dengan postInvoiceToAccountPayable

Implementasi method `postInvoiceToAccountPayable(PurchaseInvoice $invoice, User $actor)` yang:
- Memulai database transaction
- Memvalidasi invoice belum punya AP terkait
- Memvalidasi invoice.status == 'posted'
- Memvalidasi matching_status in ['matched', 'overridden']
- Membuat AccountPayable dengan data dari invoice
- Membuat AccountPayableLedgerMovement (movement_type: created)
- Commit transaction
- Return AccountPayable object

**Key features:**
- Validasi double posting dicegah dengan `accountPayable()->exists()`
- Document number format: `AP/YYYYMMDD/XXXXXX`
- Semua write dalam DB transaction untuk atomicity

### Task 2: Integration dengan PurchaseInvoiceService

Update `PurchaseInvoiceService::post()` untuk memanggil `AccountPayableService::postInvoiceToAccountPayable()` setelah invoice di-post. Ini automata pembuatan AP saat invoice di-post dengan status valid.

**Flow:**
```
Invoice post() → matching validation → status = 'posted' → create AccountPayable
```

### Task 3: AccountPayable API Controller

Endpoints yang tersedia:
- `GET /api/account-payables` - list dengan filter vendor, project, status
- `GET /api/account-payables/{accountPayable}` - detail dengan payments dan ledger
- `GET /api/account-payables/{accountPayable}/payments` - list payments

Mendukung query parameters:
- `vendor_id` - filter by vendor
- `status` - filter by status (open, partially_paid, paid, void)
- `outstanding=true` - filter outstanding only
- `per_page` - pagination

### Task 4: Query Scopes dan Accessors

Ditambahkan pada AccountPayable model:
- `scopeVendor(Builder $query, Vendor $vendor)` - filter by vendor
- `scopeProject(Builder $query, Project $project)` - filter by project
- `scopeStatus(Builder $query, string $status)` - filter by status
- `scopeOutstanding(Builder $query)` - filter outstanding_amount > 0
- `isFullyPaid()` - check if outstanding_amount <= 0
- `isOverdue()` - check if due_date < today && status != paid

## Deviations from Plan

**Tidak ada deviation** - plan dieksekusi sesuai desain.

## Auth Gates

Tidak ada auth gates. Validasi permission dilakukan di PurchaseInvoiceService dengan Spatie permissions (`procurement.invoices.post`).

## Threat Flags

| Flag | File | Description |
|------|------|-------------|
| - | - | Tidak ada threat surface baru dari plan ini |

## Known Stubs

Tidak ada stubs. Semua fitur terimplementasi penuh.

## Test Coverage

Route verification passed:
```
GET /api/account-payables
GET /api/account-payables/{accountPayable}
GET /api/account-payables/{accountPayable}/payments
```

## Commits

- `11a14c4`: feat(26-02): add AccountPayableService and AP API controller
- `ba75ea6`: feat(26-02): integrate AP posting in PurchaseInvoiceService

---

**Status:** ✅ Complete
**Duration:** ~15 menit
**Completed:** 20 April 2026