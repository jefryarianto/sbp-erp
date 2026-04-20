# Phase 26 Context

## Goal
Mengubah invoice valid menjadi hutang dagang dan menyediakan alur pembayaran parsial/penuh.

## Prior Context (Phase 25)

### Sudah Tersedia
- Schema purchase_invoice dengan matching_status field
- PurchaseInvoiceMatchingService menghitung variance dan status
- PurchaseInvoiceMatchResult menyimpan hasil matching per item
- Workflow matching: matched, mismatch, overridden
- Endpoint approve/reject mismatch

### artifacts yang Sudah Ada
- `PurchaseInvoice` model dengan relasi ke PO, Vendor, Project
- `PurchaseInvoiceItem` dengan qty, harga, diskon, pajak
- `PurchaseInvoiceMatchResult` untuk audit matching
- Status field invoice: draft, posted, void

### Input ke Phase 26
- Invoice dalam status `posted` dari phase 25 (setelah matching valid/overridden)
- Invoice sudah memiliki total_amount yang final
- Invoice terhubung ke vendor, project, dan purchase order

## Constraints

### MUST
- Gunakan UUID primary keys untuk semua model baru
- Semua write harus transactional dengan DB transaction
- Gunakan Spatie permissions + ProjectAuthorization trait
- Ikuti konvensi Laravel 13

### MUST NOT
- Jangan ubah skema invoice phase 24/25 yang sudah ada
- Jangan hapus data matching yang sudah tersimpan
- Jangan bypass three-way matching gate

## decisions
(Dari user discussion - akan diisi setelah discuss-phase)

## Dependencies
- Phase 25: Three-Way Matching Workflow (harus complete sebelum phase 26)
- Phase 24: Purchase Invoice Foundation (sudah complete)
- Phase 27: Journal and Audit Linkage (depends on phase 26 output)

## Non-Functional Requirements
- AP document creation harus dalam < 500ms untuk invoice tunggal
- Query outstanding AP harus support filter by vendor, project, date range
- Pagination untuk list AP besar (100+ records)