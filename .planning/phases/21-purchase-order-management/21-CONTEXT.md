---
phase: 21
phase_slug: purchase-order-management
goal: Mengubah requisition yang disetujui menjadi purchase order vendor dengan kontrol quantity dan status order
generated_via: gsd-plan-phase
generated_at: 19 April 2026
---

# Phase 21 Context: Purchase Order Management

## Boundary

Phase ini mencakup:
- skema purchase order header dan item
- relasi PO ke purchase requisition, vendor, project, dan creator
- service konversi PR approved ke PO
- lifecycle PO sampai `issued`, `partially_received`, `received`, dan `cancelled`
- API dasar untuk membuat, melihat, issue, dan cancel PO

Yang belum masuk phase ini:
- goods receipt
- update stok dari penerimaan barang
- UI admin Livewire/Blade penuh
- invoice pembelian dan hutang dagang

## Locked Decisions

### Reuse fondasi procurement
- Reuse bounded context `Procurement` yang dibuat di Phase 20
- Purchase order tetap memakai UUID dan `BaseModel`
- Nama schema baru: `purchase_orders` dan `purchase_order_items`

### Hubungan dengan requisition
- PO hanya bisa dibuat dari purchase requisition yang `approved`
- Item PO dihasilkan dari item requisition yang approved
- Quantity PO tidak boleh melebihi `quantity_requested - quantity_ordered`
- Setelah PO dibuat, `quantity_ordered` pada item requisition harus ikut ter-update secara transactional

### Vendor dan status
- Vendor harus refer ke `vendors` yang aktif
- Status minimal PO: `draft`, `issued`, `partially_received`, `received`, `cancelled`
- Nilai harga berada di item order, total nilai dihitung dari item

### Authorization
- Gunakan Spatie permission baru di area procurement orders
- User pembuat/issuer PO harus punya akses operasional ke project
- Cancel PO harus dibatasi ke actor dengan permission yang tepat dan hanya saat belum received

### API-first
- Phase ini fokus backend service, request validation, dan endpoint API
- Listing dan detail UI admin lengkap ditunda ke Phase 23

## Canonical References

### Procurement baseline
- `sbp-api/app/Domain/Procurement/Models/PurchaseRequisition.php` - status dan relasi requisition
- `sbp-api/app/Domain/Procurement/Models/PurchaseRequisitionItem.php` - quantity requested dan ordered
- `sbp-api/app/Domain/Procurement/Services/PurchaseRequisitionService.php` - pola transactional procurement
- `sbp-api/app/Http/Controllers/Api/PurchaseRequisitionController.php` - pola controller procurement tipis

### Authorization dan project scope
- `sbp-api/app/Traits/ProjectAuthorization.php` - aturan akses proyek
- `sbp-api/app/Models/User.php` - assignedProjects dan roles

### Master data
- `sbp-api/app/Domain/Master/Models/Vendor.php` - vendor aktif
- `sbp-api/app/Domain/Master/Models/Project.php` - relasi project
- `sbp-api/app/Domain/Master/Models/Material.php` - material order item

### Transaction pattern
- `sbp-api/app/Domain/Inventory/Services/ApplyDailyReportMaterialUsageToStockService.php` - `lockForUpdate` dan mutation-safe transaction
- `sbp-api/app/Domain\Approval\Services\DailyReportApprovalService.php` - pola status transition terproteksi

## Specific Ideas

- Header PO perlu menyimpan `document_number` tersendiri, bukan reuse nomor PR.
- PO draft boleh diubah sebelum `issued`; setelah `issued`, perubahan item harus dibatasi.
- Snapshot nama vendor/material di item bisa ditunda jika relasi master dianggap cukup untuk Phase 21.
- `quantity_ordered` di requisition items akan menjadi dasar validasi over-order sebelum phase goods receipt.

## Deferred Ideas

- Multi-vendor split dari satu PR ke banyak PO secara penuh
- Quotation comparison dan vendor selection scoring
- Tax, discount, biaya kirim, dan currency handling
- Attachment PDF/quotation dan approval PO terpisah

---

*Phase: 21-purchase-order-management*
*Context generated: 19 April 2026 via plan-phase*
