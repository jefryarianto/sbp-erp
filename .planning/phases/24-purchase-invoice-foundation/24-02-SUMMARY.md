## Self-Check: PASSED

- `PurchaseInvoiceService` sudah diimplementasikan untuk alur create draft, update draft, dan post invoice.
- Validasi integritas referensi dokumen berjalan: item invoice harus sesuai purchase order item dan goods receipt item terkait.
- Validasi duplikasi nomor invoice vendor berjalan di service dengan error terstruktur.
- Operasi create/update/post dijalankan dalam transaksi database sehingga aman dari partial write.
- Feature test service invoice (`PurchaseInvoiceServiceTest`) lulus.
