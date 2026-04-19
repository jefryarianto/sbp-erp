## Self-Check: PASSED

- Migration `purchase_invoices` dan `purchase_invoice_items` sudah ditambahkan dengan UUID PK, foreign key, index, dan unique constraint nomor invoice per vendor.
- Model `PurchaseInvoice` dan `PurchaseInvoiceItem` sudah dibuat dengan relasi ke project, vendor, purchase order, purchase order item, dan goods receipt item.
- Relasi balik invoice item sudah ditambahkan ke `PurchaseOrder`, `PurchaseOrderItem`, dan `GoodsReceiptItem`.
- Fondasi data invoice siap untuk dipakai service layer tanpa mengubah schema object procurement yang sudah ada.
