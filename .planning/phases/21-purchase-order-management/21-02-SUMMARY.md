## Self-Check: PASSED

- `PurchaseOrderService` menangani create from requisition, issue, dan cancel
- Validasi requisition approved, vendor aktif, dan over-order berjalan
- `quantity_ordered` requisition sinkron saat create dan rollback saat cancel
- Lifecycle PO `draft`, `issued`, `cancelled` terproteksi
