---
phase: 22-goods-receipt-and-stock-integration
plan: "02"
wave: 2
subsystem: procurement
tags: [goods-receipt, procurement, stock, services, api]
dependency_graph:
  requires:
    - 22-01-goods-receipt-schema
  provides:
    - record-goods-receipt-service
    - apply-goods-receipt-to-stock-service
    - goods-receipt-api
  affects:
    - procurement
    - inventory
tech_stack:
  added:
    - RecordGoodsReceiptService
    - ApplyGoodsReceiptToStockService
    - GoodsReceiptController
    - CreateGoodsReceiptRequest
  patterns:
    - DB::transaction() with lockForUpdate()
    - Weighted average cost calculation
    - UUID primary keys
key_files:
  created:
    - sbp-api/app/Http/Requests/Api/CreateGoodsReceiptRequest.php
    - sbp-api/app/Domain/Procurement/Services/RecordGoodsReceiptService.php
    - sbp-api/app/Domain/Inventory/Services/ApplyGoodsReceiptToStockService.php
    - sbp-api/app/Http/Controllers/Api/GoodsReceiptController.php
  modified:
    - sbp-api/routes/api.php
decisions:
  - Uses weighted average cost formula for stock updates
  - PO status auto-updated to received/partially_received after receipt
  - Routes use nested pattern under purchase orders
metrics:
  duration: ~10 minutes
  completed_date: 19 April 2026
---

# Phase 22 Plan 02: Goods Receipt and Stock Integration - Summary

## Objective

Membangun service transactional untuk mencatat penerimaan barang dan mengupdate stock.

## Completed Tasks

| Task | Name | Status |
|-----|------|-------|
| 1 | Buat CreateGoodsReceiptRequest validation | ✅ |
| 2 | Buat RecordGoodsReceiptService | ✅ |
| 3 | Buat ApplyGoodsReceiptToStockService | ✅ |
| 4 | Buat GoodsReceiptController | ✅ |
| 5 | Tambahkan route goods receipt | ✅ |

## Artifacts Created

### CreateGoodsReceiptRequest

**File:** `sbp-api/app/Http/Requests/Api/CreateGoodsReceiptRequest.php`

Validasi:
- `purchase_order_id`: required, exists dengan status issued/partially_received
- `receipt_date`: required, date
- `received_by`: nullable, uuid
- `notes`: nullable, string
- `items`: required, array, min:1
- `items.*.purchase_order_item_id`: required, uuid, exists
- `items.*.quantity_received`: required, numeric, gt:0
- `items.*.condition`: required, in:good,damaged,partial

### RecordGoodsReceiptService

**File:** `sbp-api/app/Domain/Procurement/Services/RecordGoodsReceiptService.php`

Fungsi:
- `create(PurchaseOrder, data, User)`: Buat goods receipt dalam transaction
- Validasi PO status Issued/Partially_Received
- Generate document number: GR-{YYYYMMDD}-{NNN}
- lockForUpdate() pada PO
- Load dengan relasi setelah create

### ApplyGoodsReceiptToStockService

**File:** `sbp-api/app/Domain/Inventory/Services/ApplyGoodsReceiptToStockService.php`

Fungsi:
- `execute(goodsReceiptId, actorUserId)`: Apply receipt ke stock dalam transaction
- Untuk setiap item:
  - Cari atau create Stock di project location
  - Tambah quantity dengan bcadd
  - Hitung weighted average cost: ((current_qty * current_cost) + (new_qty * new_cost)) / (current_qty + new_qty)
  - Buat StockMutation dengan reference_type=goods_receipt
- Update PO item quantity_received
- Update PO status: received jika all received, partially_received jika partial
- Update receipt status ke received

Weighted Average Cost Formula:
```php
$newWeightedCost = bcdiv(
    bcadd(
        bcmul($currentQuantity, $currentUnitCost, 4),
        bcmul($newQuantity, $newUnitCost, 4),
        4
    ),
    bcadd($currentQuantity, $newQuantity, 4),
    2
);
```

### GoodsReceiptController

**File:** `sbp-api/app/Http/Controllers/Api/GoodsReceiptController.php`

Endpoints:
- `GET /projects/{project}/goods-receipts` - List receipts
- `POST /projects/{project}/purchase-orders/{purchaseOrder}/goods-receipts` - Create receipt
- `GET /projects/{project}/goods-receipts/{goodsReceipt}` - Detail receipt
- `POST /projects/{project}/goods-receipts/{goodsReceipt}/receive` - Apply to stock

### Route Updates

**File:** `sbp-api/routes/api.php`

Added routes di v1 dan legacy sections:
- Route import untuk GoodsReceiptController
- Nested routes under purchase orders pattern

## Must Haves Verification

| Truth | Status |
|-------|--------|
| Service dapat mencatat receipt terhadap PO issued | ✅ RecordGoodsReceiptService.create() |
| Setiap receipt item menambah stock secara transaksional | ✅ ApplyGoodsReceiptToStockService.execute() dalam transaction |
| Stock mutation tercipta terhubung ke dokumen receipt | ✅ reference_type=goods_receipt |
| PO status diupdate otomatis setelah receipt | ✅ updatePurchaseOrderStatus() |

## Threat Mitigations Applied

1. ✅ Stock tidak terupdate bila receipt insert gagal - jalankan di DB::transaction()
2. ✅ PO status tidak sinkron dengan receipt - update dalam transaction yang sama
3. ✅ Duplicate receipt untuk PO item sama - ensureNotAlreadyApplied() check

## API Usage

### Create Goods Receipt

```bash
POST /api/v1/projects/{projectId}/purchase-orders/{poId}/goods-receipts
Authorization: Bearer {token}

{
  "receipt_date": "2026-04-19",
  "received_by": "user-uuid",
  "notes": "Barang diterima sesuai PO",
  "items": [
    {
      "purchase_order_item_id": "po-item-uuid",
      "quantity_received": 100,
      "condition": "good",
      "notes": ""
    }
  ]
}
```

### Apply Receipt to Stock

```bash
POST /api/v1/projects/{projectId}/goods-receipts/{receiptId}/receive
Authorization: Bearer {token}
```

## Deviations from Plan

- Task 5 (Tambahkan route goods receipt) dieksekusi bersama Task 4 untuk efisiensi
- Routes ditambahkan di v1 dan legacy section untuk backward compatibility