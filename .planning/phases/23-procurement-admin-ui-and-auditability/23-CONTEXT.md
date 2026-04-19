---
phase: 23
phase_slug: procurement-admin-ui-and-auditability
goal: Menyediakan pengalaman admin untuk mengelola procurement end-to-end dengan jejak audit dan filter operasional
generated_via: gsd-plan-phase
generated_at: 20 April 2026
---

# Phase 23 Context: Procurement Admin UI and Auditability

## Boundary

Phase ini mencakup:
- halaman admin procurement berbasis Blade sebagai first UI
- daftar dan detail purchase requisition, purchase order, dan goods receipt
- timeline status dan relasi dokumen procurement
- tampilan histori stock mutation yang terkait receipt/PO
- filter operasional dasar (status, proyek, vendor, tanggal)
- penguatan audit linkage untuk aktivitas procurement

Yang belum masuk phase ini:
- redesign visual besar lintas modul
- approval engine baru di luar flow yang sudah ada
- invoice pembelian dan jurnal hutang dagang
- mobile app atau frontend SPA terpisah

## Locked Decisions

### UI strategy
- Gunakan Blade + controller admin terlebih dahulu, sesuai constraint proyek.
- Reuse style/layout komponen admin yang sudah ada (`resources/views/components`).
- Livewire opsional untuk interaksi yang membutuhkan state dinamis, tetapi baseline tetap server-rendered.

### Data source
- UI procurement harus membaca dari source of truth backend Phase 20-22:
  - PR: `purchase_requisitions`, `purchase_requisition_items`
  - PO: `purchase_orders`, `purchase_order_items`
  - GR: `goods_receipts`, `goods_receipt_items`
  - Stock audit: `stock_mutations` dengan `reference_type = goods_receipt`

### Authorization
- Semua endpoint web admin procurement wajib memakai kombinasi:
  - middleware permission (`procurement.*.view`)
  - scope project user (`isAssignedToProject` atau `hasOperationalAccessTo`)
- User tanpa akses project tidak boleh melihat detail dokumen procurement project tersebut.

### Auditability
- Timeline status memanfaatkan timestamp dan actor yang sudah tersedia di model procurement.
- Link audit minimal menghubungkan:
  - PR -> PO -> GR
  - GR -> StockMutation
- Tidak mengubah nama schema object yang sudah digunakan phase sebelumnya.

## Canonical References

### Routing dan admin pattern
- `sbp-api/routes/web.php` - pola route admin berbasis middleware auth + permission
- `sbp-api/app/Http/Controllers/Admin/ProjectController.php` - pola controller admin server-rendered
- `sbp-api/resources/views/admin/projects/index.blade.php` - pola daftar dan filter admin

### Procurement backend
- `sbp-api/app/Domain/Procurement/Models/PurchaseRequisition.php`
- `sbp-api/app/Domain/Procurement/Models/PurchaseOrder.php`
- `sbp-api/app/Domain/Procurement/Models/GoodsReceipt.php`
- `sbp-api/app/Http/Controllers/Api/PurchaseRequisitionController.php`
- `sbp-api/app/Http/Controllers/Api/PurchaseOrderController.php`
- `sbp-api/app/Http/Controllers/Api/GoodsReceiptController.php`

### Stock audit baseline
- `sbp-api/app/Domain/Inventory/Models/StockMutation.php`
- `sbp-api/app/Domain/Inventory/Services/ApplyGoodsReceiptToStockService.php`

## Specific Ideas

- Tambah menu procurement admin untuk akses cepat PR, PO, dan GR.
- Detail page procurement menampilkan panel relasi dokumen untuk navigasi silang.
- Timeline status ditampilkan kronologis dari event utama (created, submitted, approved/rejected, issued, received, cancelled).
- Halaman GR menampilkan mutation list yang ditarik dari `stock_mutations` berdasarkan `reference_id`.

## Deferred Ideas

- Dashboard KPI procurement (lead time, on-time delivery, vendor scorecard)
- real-time polling/notification khusus procurement
- bulk action mass approval/cancel dari UI

---

*Phase: 23-procurement-admin-ui-and-auditability*
*Context generated: 20 April 2026 via plan-phase*
