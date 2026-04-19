# Summary 25-02

- Menambahkan guard posting di `PurchaseInvoiceService::post()`:
  - otomatis re-evaluate matching sebelum posting,
  - hanya mengizinkan posting untuk `matching_status` = `matched` atau `overridden`.
- Menambahkan workflow override mismatch:
  - `approveMismatch()` menyimpan actor/waktu/alasan dan ubah status ke `overridden`.
  - `rejectMismatch()` menyimpan actor/waktu/alasan penolakan dan mempertahankan status `mismatch`.
- Menambahkan request validation `ApprovePurchaseInvoiceMismatchRequest` (`reason` wajib).
- Menambahkan permission baru di `PermissionSeeder`:
  - `procurement.invoices.mismatch.approve`
  - `procurement.invoices.mismatch.reject`
