# Phase 20: Purchase Requisition Foundation - Catatan Riset

**Gathered:** 19 April 2026

## Temuan Utama

- Repo sudah punya pola write yang transactional di service layer dengan `DB::transaction()` dan `lockForUpdate()`.
- Approval generik sudah tersedia dan cocok untuk modul baru tanpa membuat tabel approval khusus procurement.
- Authorization proyek sudah tersedia di `ProjectAuthorization`, jadi logic procurement sebaiknya reuse trait itu, bukan membuat aturan akses baru.
- Permission procurement belum ada di `PermissionSeeder`, jadi fase ini perlu menambah permission baru agar PR bisa dibatasi dengan jelas.

## Pola yang Harus Diikuti

### Transactional write
- `DailyReportApprovalService` menunjukkan pola submit/approve/reject yang aman:
  - lock record utama
  - validasi status
  - tulis approval history
  - update status
- Pola yang sama cocok untuk purchase requisition.

### Approval reuse
- Tabel `approvals` memakai `approvable_type` dan `approvable_id`.
- Modul approval dikonfigurasi lewat `approval_flows.module`.
- Untuk procurement, pendekatan paling ringan adalah menambah flow `purchase_requisition` dan menyimpan approvable type `purchase_requisitions`.

### Inventory-friendly design
- Walau stok baru disentuh di Phase 22, struktur PR sebaiknya sudah menyimpan referensi `project_id` dan `material_id` yang jelas.
- Quantity sebaiknya `decimal` agar konsisten dengan pola stok/material usage.

## Risiko dan Mitigasi

- **Race condition submit/approve**: gunakan `lockForUpdate()` pada header requisition dan approval record.
- **Bypass authorization project**: semua controller/service harus cek project scope user, bukan hanya permission global.
- **Over-complex schema terlalu dini**: tahan vendor pricing, quotation, tax, dan receipt linkage untuk phase berikutnya.
- **Approval flow belum dikonfigurasi**: service submit harus gagal jelas bila `approval_flows.module = purchase_requisition` belum tersedia.

## Implikasi ke Planning

- Plan 01 fokus schema + model + permission procurement.
- Plan 02 fokus service workflow dan approval integration.
- Plan 03 fokus request validation, API/controller, dan feature test end-to-end.

## Validasi Minimum

- Feature test draft/create requisition berhasil.
- Submit requisition membuat approval record dan ubah status.
- Approve/reject menulis approval history dan status akhir.
- User tanpa akses project atau permission tidak bisa memproses requisition.

---

*Research completed: 19 April 2026*
