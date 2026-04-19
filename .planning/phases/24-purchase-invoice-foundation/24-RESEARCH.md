# Phase 24: Purchase Invoice Foundation - Catatan Riset

**Gathered:** 20 April 2026

## Temuan Utama

- Domain procurement sudah stabil di PR, PO, dan goods receipt; invoice pembelian paling aman ditambahkan sebagai ekstensi domain yang sama.
- Pola service transaksional dan controller tipis sudah konsisten di codebase, sehingga fondasi invoice harus mengikuti pola ini agar risiko regresi rendah.
- Data PO item dan goods receipt item sudah cukup untuk menyiapkan linkage invoice item sebelum engine three-way matching detail dibangun di phase berikutnya.
- Validasi unik nomor invoice vendor per vendor wajib diterapkan di level aplikasi dan database untuk mencegah duplikasi kewajiban.

## Pola yang Harus Diikuti

### Data modeling
- Buat tabel `purchase_invoices` dan `purchase_invoice_items`.
- Header minimal: `project_id`, `vendor_id`, `invoice_number`, `invoice_date`, `due_date`, `status`, `notes`.
- Item minimal: `purchase_invoice_id`, `purchase_order_item_id`, `goods_receipt_item_id`, `material_id`, `quantity`, `unit_price`, `discount_amount`, `tax_amount`, `line_total`.

### Transactional write
- Create/update invoice + sinkronisasi item harus dalam satu transaksi.
- Gunakan lock pada header invoice saat update item untuk mencegah lost update.
- Posting invoice di phase ini tetap validasi status dokumen saja; posting AP dilakukan di phase 26.

### Authorization
- Permission granular yang direkomendasikan:
  - `procurement.invoices.view`
  - `procurement.invoices.create`
  - `procurement.invoices.update`
  - `procurement.invoices.post`
- Tetap validasi scope project pada akses detail dan aksi mutasi.

### API contract
- Endpoint v1 dan default API harus konsisten dengan modul procurement lain.
- Gunakan Form Request khusus untuk create/update/post agar validasi tetap terstruktur.

## Risiko dan Mitigasi

- **Duplikasi nomor invoice vendor**: tambah unique index komposit `(vendor_id, invoice_number)` + validasi request.
- **Invoice item tidak sinkron dengan PO/GR**: validasi referensi `purchase_order_item_id` dan `goods_receipt_item_id` berada dalam project/vendor yang sama.
- **Data parsial tersimpan saat update item gagal**: bungkus create/update header+item dalam satu `DB::transaction()`.
- **Posting invoice pada status tidak valid**: enforce state transition `draft -> posted` dan tolak status lain.

## Implikasi ke Planning

- Plan 24-01 fokus schema + model + relation + enum status invoice.
- Plan 24-02 fokus service create/update/post dan validasi integritas referensi dokumen.
- Plan 24-03 fokus API/admin endpoints, request validation, dan feature test.

## Validasi Minimum

- Invoice draft dapat dibuat dengan item valid.
- Nomor invoice vendor duplikat ditolak.
- Invoice dapat diupdate selama status draft.
- Posting hanya untuk invoice draft dan mengubah status ke posted.
- Semua test phase 24 lulus untuk skenario create/update/post + guard authorization.

---

*Research completed: 20 April 2026*
