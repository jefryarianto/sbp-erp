# Summary 25-03

- Menambahkan endpoint API:
  - `POST /purchase-invoices/{id}/approve-mismatch`
  - `POST /purchase-invoices/{id}/reject-mismatch`
  - `GET /purchase-invoices/{id}/matching-history`
- Memperluas response detail invoice untuk memuat `matchResults` agar audit trail bisa ditelusuri.
- Menambahkan test end-to-end baru `PurchaseInvoiceMatchingApiTest` mencakup:
  - mismatch terdeteksi otomatis,
  - posting mismatch ditolak,
  - override approval mengizinkan posting,
  - history endpoint mengembalikan variance item-level,
  - otorisasi approval mismatch.
- Memperluas regression `PurchaseInvoiceApiTest` untuk assertion `matching_status`.
