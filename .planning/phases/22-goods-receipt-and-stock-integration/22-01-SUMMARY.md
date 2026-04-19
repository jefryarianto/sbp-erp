---
phase: 22-goods-receipt-and-stock-integration
plan: "01"
wave: 1
subsystem: procurement
tags: [goods-receipt, procurement, stock, schema]
dependency_graph:
  requires:
    - 21-01-purchase-order-management
  provides:
    - goods-receipt-schema
    - goods-receipt-models
  affects:
    - procurement
    - inventory
tech_stack:
  added:
    - GoodsReceipt model
    - GoodsReceiptItem model
    - goods_receipts migration
    - goods_receipt_items migration
  patterns:
    - UUID primary keys
    - Laravel 11 Fillable attribute
    - Status lifecycle enum
key_files:
  created:
    - sbp-api/database/migrations/2026_04_19_192000_create_goods_receipts_tables.php
    - sbp-api/app/Domain/Procurement/Models/GoodsReceipt.php
    - sbp-api/app/Domain/Procurement/Models/GoodsReceiptItem.php
  modified:
    - sbp-api/app/Domain/Procurement/Models/PurchaseOrder.php
    - sbp-api/app/Domain/Procurement/Models/PurchaseOrderItem.php
    - sbp-api/database/seeders/PermissionSeeder.php
decisions:
  - Uses enum for status lifecycle (draft, received, cancelled)
  - Stores unit from PO item at receipt time
  - Condition enum for item quality tracking
metrics:
  duration: ~15 minutes
  completed_date: 19 April 2026
---

# Phase 22 Plan 01: Goods Receipt Schema - Summary

## Objective

Membangun fondasi schema dan model goods receipt untuk mencatat penerimaan barang terhadap purchase order.

## Completed Tasks

| Task | Name | Status |
|-----|------|--------|
| 1 | Buat migration goods receipts dan items | ✅ |
| 2 | Buat model GoodsReceipt dan GoodsReceiptItem | ✅ |
| 3 | Tambah relasi goods receipt ke PO | ✅ |
| 4 | Tambah permission goods receipt | ✅ |

## Artifacts Created

### Migration: goods_receipts dan goods_receipt_items

**File:** `sbp-api/database/migrations/2026_04_19_192000_create_goods_receipts_tables.php`

**goods_receipts:**
- `id` UUID primary key
- `document_number` unik
- `purchase_order_id` foreignUuid ke purchase_orders
- `project_id` foreignUuid ke projects
- `received_by` foreignUuid ke users
- `receipt_date` date
- `status` enum: draft, received, cancelled
- `received_at`, `cancelled_at` nullable timestamps
- `notes` text nullable

**goods_receipt_items:**
- `id` UUID primary key
- `goods_receipt_id` foreignUuid
- `purchase_order_item_id` foreignUuid
- `material_id` foreignUuid
- `quantity_received` decimal(18,4)
- `unit` string(20)
- `condition` enum: good, damaged, partial
- `notes` text nullable

### Model: GoodsReceipt

**File:** `sbp-api/app/Domain/Procurement/Models/GoodsReceipt.php`

**Relationships:**
- belongsTo purchaseOrder
- belongsTo project
- belongsTo receiver (User)
- hasMany items

**Helpers:**
- `isDraft()`: cek status draft
- `isReceived()`: cek status received
- `isCancelled()`: cek status cancelled
- `isFinalized()`: cek status received/cancelled

### Model: GoodsReceiptItem

**File:** `sbp-api/app/Domain/Procurement/Models/GoodsReceiptItem.php`

**Relationships:**
- belongsTo goodsReceipt
- belongsTo purchaseOrderItem
- belongsTo material

**Helpers:**
- `isGood()`: cek condition good
- `isDamaged()`: cek condition damaged
- `isPartial()`: cek condition partial

### Model Updates: PurchaseOrder

**Added:**
- `goodsReceipts()`: hasMany ke GoodsReceipt

### Model Updates: PurchaseOrderItem

**Added:**
- `goodsReceiptItems()`: hasMany ke GoodsReceiptItem

### PermissionSeeder Updates

**Added permissions:**
- `procurement.receipts.view`
- `procurement.receipts.create`
- `procurement.receipts.receive`
- `procurement.receipts.cancel`

**Role mapping:**
- super_admin: all
- admin: view, create, receive, cancel
- project_manager: view, create, receive

## Must Haves Verification

| Truth | Status |
|-------|--------|
| Schema goods receipt dan receipt items tersedia | ✅ Migration ready |
| Receipt terhubung ke purchase order dan item PO | ✅ Foreign keys configured |
| Status lifecycle receipt tersedia | ✅ enum draft/received/cancelled |
| Permission goods receipt tersedia | ✅ Seeder updated |

## Threat Mitigations Applied

1. ✅ Schema menyimpan referensi ke purchase_order_item dan quantity_received
2. ✅ Status enum untuk tracking visibility
3. ✅ Permission seeder sudah ditambahkan