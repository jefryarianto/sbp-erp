---
phase: 20
phase_slug: purchase-requisition-foundation
goal: Menyediakan fondasi data dan workflow purchase requisition per proyek
generated_via: gsd-plan-phase
generated_at: 19 April 2026
---

# Phase 20 Context: Purchase Requisition Foundation

## Boundary

Phase ini hanya mencakup fondasi purchase requisition:
- skema database requisition dan item
- model dan relasi domain procurement
- workflow draft, submit, approve, reject
- endpoint untuk membuat dan memproses PR

Yang **belum** masuk phase ini:
- purchase order
- goods receipt
- update stok penerimaan barang
- UI operasional penuh berbasis Blade/Livewire

## Locked Decisions

### Domain dan struktur
- Tambah bounded context baru `Procurement` di `sbp-api/app/Domain/Procurement/`
- Semua model procurement memakai UUID dan `BaseModel`
- Nama schema mengikuti blueprint procurement baru, tidak mengubah tabel yang sudah ada

### Workflow requisition
- Status minimal requisition: `draft`, `submitted`, `approved`, `rejected`, `converted`
- Item requisition disimpan terpisah dari header
- Submit, approve, reject harus transactional

### Approval
- Reuse tabel approval generik yang sudah ada (`approval_flows`, `approvals`, `approval_history`)
- Modul approval baru untuk procurement menggunakan `module = purchase_requisition`
- Histori approval tetap ditulis ke `approval_history`

### Authorization
- Gunakan kombinasi permission Spatie dan `ProjectAuthorization`
- User hanya boleh membuat dan submit PR untuk project yang dia punya akses operasional
- Approver harus punya permission approval dan akses ke project terkait

### API-first
- Phase 20 fokus pada API/controller + request validation + service backend
- UI admin yang lengkap ditunda ke Phase 23

## Canonical References

### Authorization
- `sbp-api/app/Traits/ProjectAuthorization.php` - aturan akses user terhadap project
- `sbp-api/app/Models/User.php` - role, permission, assignedProjects, teams

### Approval pattern
- `sbp-api/app/Domain/Approval/Services/DailyReportApprovalService.php` - pola approval transactional
- `sbp-api/database/migrations/2026_04_12_000015_create_approval_tables.php` - struktur approval generik

### Transaction and stock pattern
- `sbp-api/app/Domain/Inventory/Services/ApplyDailyReportMaterialUsageToStockService.php` - pola lockForUpdate dan stock mutation
- `sbp-api/app/Domain/Inventory/Models/Stock.php` - model stok dasar
- `sbp-api/app/Domain/Inventory/Models/StockMutation.php` - audit mutasi stok

### Master data
- `sbp-api/app/Domain/Master/Models/Project.php` - relasi project dan user
- `sbp-api/app/Domain/Master/Models/Material.php` - master material aktif
- `sbp-api/app/Domain/Master/Models/Vendor.php` - vendor untuk phase berikutnya

## Specific Ideas

- Header requisition perlu menyimpan nomor dokumen yang bisa dicari manusia, tetapi `id` tetap UUID.
- Item requisition perlu snapshot nama material dan unit opsional bila ingin histori tahan perubahan master data.
- Approval level pada PR sebaiknya tidak disimpan dobel bila bisa diturunkan dari tabel approval, kecuali dibutuhkan untuk query cepat.

## Deferred Ideas

- Auto-konversi approved PR menjadi draft PO
- Notifikasi approval procurement
- Lampiran file quotation atau dokumen pendukung
- Multi-step approval rules per nilai requisition

---

*Phase: 20-purchase-requisition-foundation*
*Context generated: 19 April 2026 via plan-phase*
