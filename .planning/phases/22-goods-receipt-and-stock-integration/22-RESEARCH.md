# Phase 22: Goods Receipt and Stock Integration - Catatan Riset

**Gathered:** 19 April 2026

## Temuan Utama

- Fondasi procurement dari Phase 20-21 sudah menyediakan source of truth yang cukup: requisition menjaga `quantity_ordered`, sedangkan PO item sudah punya `quantity_received`.
- Domain inventory sudah memiliki pola write stok yang aman dan transaksional melalui service yang memakai `DB::transaction()` dan `lockForUpdate()`.
- Stock mutation sudah menjadi jejak audit yang tepat untuk menghubungkan receipt ke perubahan stok proyek.
- Lifecycle PO sudah menyiapkan status `partially_received` dan `received`, jadi Phase 22 cukup menyambungkan perubahan status itu ke proses receipt tanpa mengubah kontrak Phase 21.

## Pola yang Harus Diikuti

### Transactional receipt-to-stock
- Pencatatan receipt dan update stok harus satu transaksi:
  - lock purchase order dan item terkait
  - validasi sisa quantity yang masih boleh diterima
  - buat header dan item goods receipt
  - update `quantity_received` pada PO item
  - apply stock dan buat stock mutation
  - sinkronkan status receipt dan PO

### Quantity control
- Validasi inti harus memakai rumus:
  - `remaining = quantity_ordered - quantity_received`
- Partial receipt diperbolehkan selama `quantity_received` baru tidak melebihi `remaining`.
- Over-receipt harus gagal sebelum ada perubahan stok atau dokumen yang tersimpan sebagian.

### Stock integration
- Receipt sebaiknya memakai pola serupa `ApplyDailyReportMaterialUsageToStockService`, tetapi arahnya menambah stok, bukan mengurangi.
- Mutation harus cukup kaya untuk audit:
  - `reference_type = goods_receipt`
  - `reference_id = goods_receipt_id`
  - keterkaitan ke project dan material tetap eksplisit

### Authorization
- Sama seperti phase procurement sebelumnya, akses harus kombinasi:
  - permission global `procurement.receipts.*`
  - scope project actor
- User tanpa akses proyek tidak boleh melihat atau memproses receipt walaupun punya permission global.

## Risiko dan Mitigasi

- **Over-receipt pada item PO**: gunakan `lockForUpdate()` pada PO dan PO item lalu validasi sisa quantity tepat sebelum write.
- **Stok bertambah tetapi receipt gagal final**: receipt creation, stock mutation, dan update quantity PO wajib dalam satu `DB::transaction()`.
- **Status PO tidak sinkron setelah receipt parsial**: hitung ulang status PO dari agregat `quantity_received` seluruh item.
- **Duplicate receipt item untuk PO item yang sama dalam request**: validasi item request unik per `purchase_order_item_id`.
- **Rollback tidak lengkap saat stock service melempar exception**: bungkus seluruh alur apply receipt di service orkestrator tunggal, bukan transaksi terpisah.

## Implikasi ke Planning

- Plan 01 fokus schema, model, relasi PO ke receipt, dan permission baru.
- Plan 02 fokus service record receipt, apply ke stock, endpoint API, dan sinkronisasi status PO.
- Plan 03 fokus validasi over-receipt, update/cancel draft receipt, rollback, dan regression test.

## Validasi Minimum

- Receipt dapat dibuat untuk PO `issued` dan `partially_received`.
- Partial receipt berhasil dan memperbarui sisa quantity PO dengan benar.
- Over-receipt ditolak dengan pesan validasi yang jelas.
- Stock bertambah dan stock mutation tercatat saat receipt diterima.
- Jika apply receipt gagal, receipt, stok, dan quantity PO tetap rollback penuh.

---

*Research completed: 19 April 2026*
