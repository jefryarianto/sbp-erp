---
phase: 24
phase_slug: purchase-invoice-foundation
goal: Menyediakan model data invoice pembelian dan relasi PO/receipt/vendor
generated_via: gsd-plan-phase
generated_at: 20 April 2026
---

# Phase 24 Context: Purchase Invoice Foundation

## Boundary

Phase ini mencakup:
- skema purchase invoice header dan item berbasis UUID
- relasi invoice ke vendor, project, purchase order, dan goods receipt
- service create/update draft invoice dengan validasi referensi dokumen
- endpoint API/admin untuk list, detail, create, update, dan posting invoice
- validasi duplikasi nomor invoice vendor

Yang belum masuk phase ini:
- engine three-way matching tolerance dan approval mismatch (Phase 25)
- posting hutang dagang dan pembayaran AP (Phase 26)
- auto-journal AP posting/payment dan audit linkage lengkap (Phase 27)

## Locked Decisions

### Domain dan skema data
- Tetap gunakan bounded context `Procurement` untuk invoice pembelian.
- Semua tabel/model baru wajib UUID primary key dan turunan `BaseModel`.
- Nama schema object harus konsisten blueprint procurement yang sudah ada.

### Relasi invoice
- Invoice pembelian wajib terkait ke `project`, `vendor`, dan minimal satu `purchase_order`.
- Item invoice harus dapat menaut ke `purchase_order_items` dan `goods_receipt_items` untuk kesiapan matching.
- Nomor invoice vendor harus unik per vendor.

### Service layer dan transaksi
- Business rule create/update/post invoice harus berada di service/action backend.
- Semua write header + item invoice harus dalam `DB::transaction()`.
- Controller API/admin tetap tipis dan delegasi ke service.

### Authorization
- Gunakan kombinasi permission Spatie + scope project.
- Hanya user berizin finance/procurement yang bisa create/update/post invoice pembelian.

## Canonical References

### Procurement baseline
- `sbp-api/app/Domain/Procurement/Models/PurchaseOrder.php`
- `sbp-api/app/Domain/Procurement/Models/PurchaseOrderItem.php`
- `sbp-api/app/Domain/Procurement/Models/GoodsReceipt.php`
- `sbp-api/app/Domain/Procurement/Models/GoodsReceiptItem.php`
- `sbp-api/app/Domain/Procurement/Services/PurchaseOrderService.php`
- `sbp-api/app/Domain/Procurement/Services/RecordGoodsReceiptService.php`

### API pattern
- `sbp-api/app/Http/Controllers/Api/PurchaseOrderController.php`
- `sbp-api/app/Http/Controllers/Api/GoodsReceiptController.php`
- `sbp-api/app/Http/Requests/Api/StorePurchaseOrderRequest.php`

### Authorization dan transaction pattern
- `sbp-api/app/Traits/ProjectAuthorization.php`
- `sbp-api/app/Models/User.php`
- `sbp-api/app/Domain/Inventory/Services/ApplyGoodsReceiptToStockService.php`

## Specific Ideas

- Format nomor dokumen internal invoice: `PINV-{YYYYMMDD}-{NNN}`.
- Invoice draft boleh diubah selama belum diposting.
- Simpan snapshot `vendor_name` dan `currency_code` di header invoice untuk menjaga histori.
- Siapkan field status awal: `draft`, `posted`, `void`.

## Deferred Ideas

- Multi-currency conversion dan revaluation.
- Integrasi e-faktur atau upload XML pajak.
- Workflow approval mismatch invoice.

---

*Phase: 24-purchase-invoice-foundation*
*Context generated: 20 April 2026 via plan-phase*
