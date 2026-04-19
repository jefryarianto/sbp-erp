# Phase 21: Purchase Order Management - Catatan Riset

**Gathered:** 19 April 2026

## Temuan Utama

- Fondasi requisition dari Phase 20 sudah cukup kuat untuk menjadi source of truth PO.
- `purchase_requisition_items.quantity_ordered` sudah ada dan tepat untuk mengendalikan sisa quantity yang masih boleh dipesan.
- Vendor master sudah tersedia tetapi belum punya relasi ke procurement, sehingga Phase 21 perlu menghubungkannya langsung pada schema PO.
- Repo belum punya pola total harga pembelian, jadi total order sebaiknya dihitung dari item dan tidak menggantung ke layer UI.

## Pola yang Harus Diikuti

### Transactional conversion
- Pembuatan PO dari PR approved harus satu transaksi:
  - lock requisition dan requisition items
  - validasi status requisition
  - validasi vendor aktif
  - buat header dan item PO
  - update `quantity_ordered` pada item requisition

### Status lifecycle
- Status `draft` cocok untuk tahap persiapan harga/vendor
- `issued` menandai PO sudah keluar dan siap diterima barangnya
- `partially_received` dan `received` dipakai Phase 22, tetapi enum perlu sudah disiapkan sekarang
- `cancelled` hanya valid jika belum fully received

### Authorization
- Sama seperti Phase 20, semua aksi harus kombinasi permission global dan scope project
- `view/create/issue/cancel` perlu permission procurement order baru

## Risiko dan Mitigasi

- **Over-order dari PR yang sama**: pakai `lockForUpdate()` pada requisition items dan validasi sisa quantity.
- **PO dibuat dari PR yang belum approved**: service harus menolak selain status `approved`.
- **Vendor nonaktif tetap bisa dipilih**: request + service wajib cek `is_active = true`.
- **Total harga tidak konsisten**: hitung total di service dari `quantity_ordered * unit_price`.
- **Cancel PO merusak sisa quantity requisition**: jika cancel mengembalikan quantity ke requisition, lakukan transactional dan hanya untuk PO yang belum received.

## Implikasi ke Planning

- Plan 01 fokus schema/model/permission PO.
- Plan 02 fokus service create-from-requisition, issue, cancel, dan sync quantity requisition.
- Plan 03 fokus API request/controller dan feature test lifecycle.

## Validasi Minimum

- PO dapat dibuat dari requisition `approved`.
- Quantity PO tidak bisa melebihi sisa quantity requisition.
- `quantity_ordered` requisition items ter-update setelah PO dibuat.
- User tanpa scope project tidak bisa create/issue/cancel PO.
- PO `cancelled` dan `issued` mengikuti aturan status yang benar.

---

*Research completed: 19 April 2026*
