# Summary 25-01

- Menambahkan migrasi `purchase_invoice_match_results` untuk menyimpan hasil matching item-level per evaluasi (append-only by `evaluation_batch_id` + `evaluated_at`).
- Menambahkan kolom header matching pada `purchase_invoices`: `matching_status`, `matched_at`, metadata approve/reject mismatch.
- Menambahkan model `PurchaseInvoiceMatchResult` + relasi `PurchaseInvoice::matchResults()` dan `PurchaseInvoiceItem::matchResults()`.
- Implementasi `PurchaseInvoiceMatchingService`:
  - lock invoice + items secara transaksional,
  - hitung variance qty/harga dari PO/GR/Invoice,
  - simpan hasil item-level,
  - update status header menjadi `matched`/`mismatch`/`pending`.
