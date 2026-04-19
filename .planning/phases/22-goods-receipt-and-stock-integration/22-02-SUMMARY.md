## Self-Check: PASSED

- Service goods receipt tersedia untuk create, update, receive, dan cancel dengan guard status draft/received/cancelled.
- Integrasi stok berjalan transaksional melalui `ApplyGoodsReceiptToStockService` dan membuat `stock_mutations` bertipe `goods_receipt`.
- Endpoint API goods receipt tersedia di `/api` dan `/api/v1` untuk list, create, show, update, receive, dan cancel.
- Validasi item goods receipt memastikan item milik PO yang benar, quantity positif, dan tidak melebihi sisa quantity PO.
