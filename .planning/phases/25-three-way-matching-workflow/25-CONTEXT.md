---
phase: 25
phase_slug: three-way-matching-workflow
goal: Membangun validasi PO, receipt, invoice dengan tolerance dan approval mismatch
generated_via: gsd-plan-phase
generated_at: 20 April 2026
---

# Phase 25 Context: Three-Way Matching Workflow

## Boundary

Phase ini mencakup:
- engine validasi tiga arah antara purchase order, goods receipt, dan purchase invoice
- tolerance rules untuk quantity dan harga
- status hasil matching (matched/mismatch/overridden)
- workflow approval override saat mismatch
- penyimpanan histori hasil matching per invoice

Yang belum masuk phase ini:
- pembentukan hutang dagang/AP payable (Phase 26)
- posting jurnal AP dan pembayaran (Phase 27)
- dashboard monitoring mismatch lintas vendor/proyek

## Locked Decisions

### Matching scope
- Matching wajib menggunakan source of truth:
  - PO item (`quantity_ordered`, `unit_price`)
  - GR item (`quantity_received`)
  - Invoice item (`quantity`, `unit_price`, `line_total`)
- Matching dijalankan sebelum invoice diposting.

### Tolerance policy
- Tolerance disimpan eksplisit sebagai aturan domain (konfigurasi atau konstanta service).
- Selisih di bawah tolerance dapat auto-pass.
- Selisih di atas tolerance wajib status mismatch dan butuh override approval.

### Override approval
- Override hanya bisa dilakukan user berizin yang memiliki scope proyek.
- Keputusan override (approved/rejected) harus menyimpan actor, timestamp, dan alasan.
- Invoice mismatch tidak boleh diposting sebelum override approval valid.

### Transaction dan auditability
- Write hasil matching + update status invoice harus transaksional.
- Histori matching harus immutable secara praktis (append-only record).
- Jangan rename schema object dari phase 24; tambahkan tabel/kolom baru secara additive.

## Canonical References

### Invoice foundation (phase 24)
- `sbp-api/app/Domain/Procurement/Models/PurchaseInvoice.php`
- `sbp-api/app/Domain/Procurement/Models/PurchaseInvoiceItem.php`
- `sbp-api/app/Domain/Procurement/Services/PurchaseInvoiceService.php`

### Procurement source documents
- `sbp-api/app/Domain/Procurement/Models/PurchaseOrder.php`
- `sbp-api/app/Domain/Procurement/Models/PurchaseOrderItem.php`
- `sbp-api/app/Domain/Procurement/Models/GoodsReceipt.php`
- `sbp-api/app/Domain/Procurement/Models/GoodsReceiptItem.php`

### Authorization dan patterns
- `sbp-api/app/Traits/ProjectAuthorization.php`
- `sbp-api/app/Models/User.php`
- `sbp-api/database/seeders/PermissionSeeder.php`

## Specific Ideas

- Tambahkan entitas `purchase_invoice_match_results` untuk menyimpan hasil komparasi per item.
- Tambahkan field header invoice untuk ringkasan matching:
  - `matching_status` (`pending`, `matched`, `mismatch`, `overridden`)
  - `matched_at`
  - `override_approved_at`
- Simpan metrik mismatch per item:
  - `ordered_qty`, `received_qty`, `invoiced_qty`, `qty_variance`
  - `ordered_price`, `invoiced_price`, `price_variance`

## Deferred Ideas

- Auto-suggestion root cause mismatch berbasis rule engine lanjutan.
- Notifikasi real-time mismatch ke approver via queue/event.
- Dashboard analitik mismatch per vendor.

---

*Phase: 25-three-way-matching-workflow*
*Context generated: 20 April 2026 via plan-phase*
