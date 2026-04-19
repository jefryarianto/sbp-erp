## Self-Check: PASSED

- Guard over-receipt aktif melalui `ValidateGoodsReceiptService` dan diuji pada skenario quantity melebihi sisa.
- Rollback saat proses receive gagal sudah terverifikasi lewat test `receive rolls back when stock apply fails`.
- Pembaruan draft goods receipt dibatasi hanya untuk status draft; receipt yang sudah received ditolak untuk diubah.
- Regression test procurement mencakup 25 test (99 assertion) untuk PR, PO, dan Goods Receipt, seluruhnya lulus.
