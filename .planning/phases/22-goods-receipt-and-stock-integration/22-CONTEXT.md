---
phase: 22
phase_slug: goods-receipt-and-stock-integration
goal: Mencatat penerimaan barang parsial/penuh dan mengintegrasikannya ke stok secara transaksional
generated_via: gsd-plan-phase
generated_at: 19 April 2026
---

# Phase 22 Context: Goods Receipt and Stock Integration

## Boundary

Phase ini mencakup:
- skema goods receipt header dan item
- relasi receipt ke purchase order dan PO item
- service mencatat penerimaan barang
- update stock dari receipt dengan stock mutation
- validasi over-receipt dan quantity yang tersisa
- rollback mechanism bila operasi gagal
- lifecycle receipt sampai received

Yang belum masuk phase ini:
- UI admin Livewire/Blade penuh
- Invoice pembelian dan hutang dagang
- Approval workflow untuk receipt

## Locked Decisions

### Reuse fondasi procurement
- Reuse bounded context `Procurement` yang dibuat di Phase 20-21
- Goods receipt tetap memakai UUID dan `BaseModel`
- Nama schema baru: `goods_receipts` dan `goods_receipt_items`

### Hubungan dengan purchase order
- Receipt hanya bisa dibuat dari PO dengan status `issued` atau `partially_received`
- Item receipt dihasilkan dari item PO yang belum diterima penuh
- Quantity receipt tidak boleh melebihi `quantity_ordered - quantity_received`
- Setelah receipt di-apply ke stock, `quantity_received` pada item PO harus ter-update secara transactional

### Stock integration
- Gunakan service `ApplyDailyReportMaterialUsageToStockService` sebagai pola
- Stock update berjalan dalam transaction yang sama dengan receipt creation
- Mutation type: `goods_receipt` dengan reference
- Weighted average cost calculation untuk unit_cost_avg

### Authorization
- Gunakan Spatie permission di area procurement receipts
- User peneriman harus punya akses operasional ke project
- Cancel receipt harus dibatasi ke actor dengan permission yang tepat dan hanya saat draft

### API-first
- Phase ini fokus backend service, request validation, dan endpoint API
- Listing dan detail UI admin lengkap ditunda ke Phase 23

## Canonical References

### Procurement baseline
- `sbp-api/app/Domain/Procurement/Models/PurchaseOrder.php` - status dan relasi order
- `sbp-api/app/Domain/Procurement/Models/PurchaseOrderItem.php` - quantity ordered dan received
- `sbp-api/app/Domain/Procurement/Services/RecordGoodsReceiptService.php` - service receipt creation
- `sbp-api/app/Http/Controllers/Api/PurchaseOrderController.php` - pola controller procurement tipis

### Stock pattern
- `sbp-api/app/Domain/Inventory/Models/Stock.php` - stock per project/material
- `sbp-api/app/Domain/Inventory/Models/StockMutation.php` - mutation tracking
- `sbp-api/app/Domain/Inventory/Services/ApplyDailyReportMaterialUsageToStockService.php` - pola transaction dengan lockForUpdate

### Authorization dan project scope
- `sbp-api/app/Traits/ProjectAuthorization.php` - aturan akses proyek
- `sbp-api/app/Models/User.php` - assignedProjects dan roles

### Transaction pattern
- `sbp-api/app/Domain/Inventory/Services/ApplyDailyReportMaterialUsageToStockService.php` - `lockForUpdate` dan mutation-safe transaction
- Semua write harus di dalam DB::transaction()

## Specific Ideas

- Header receipt perlu `document_number` tersendiri dengan format GR-{YYYYMMDD}-{NNN}
- Receipt draft boleh diubah sebelum `received`; setelah `received`, perubahan item harus dibatasi
- Material name snapshot ditunda bila relasi master dianggap cukup
- PO item quantity_received akan menjadi dasar validasi over-receipt

## Deferred Ideas

- Multi-PO receipt dari satu receipt (lebih dari 1 PO)
- Return goods dan credit memo
- Attachment delivery note dan QC checklist
- Approval workflow receipt terpisah

---

*Phase: 22-goods-receipt-and-stock-integration*
*Context generated: 19 April 2026 via plan-phase*