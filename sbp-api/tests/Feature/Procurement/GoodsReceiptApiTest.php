<?php

namespace Tests\Feature\Procurement;

use App\Domain\Inventory\Services\ApplyGoodsReceiptToStockService;
use App\Domain\Master\Models\Material;
use App\Domain\Master\Models\MaterialCategory;
use App\Domain\Master\Models\Project;
use App\Domain\Master\Models\Vendor;
use App\Domain\Procurement\Models\GoodsReceipt;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Domain\Procurement\Models\PurchaseRequisition;
use App\Models\User;
use Database\Seeders\ApprovalFlowSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class GoodsReceiptApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_goods_receipt_for_issued_purchase_order(): void
    {
        [$manager, $project, $purchaseOrder] = $this->seedIssuedPurchaseOrderContext();
        Sanctum::actingAs($manager);

        $poItem = $purchaseOrder->items()->firstOrFail();

        $response = $this->postJson("/api/projects/{$project->id}/purchase-orders/{$purchaseOrder->id}/goods-receipts", [
            'receipt_date' => '2026-04-19',
            'notes' => 'Penerimaan batch pertama',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'quantity_received' => 4,
                    'condition' => 'good',
                ],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('project_id', $project->id)
            ->assertJsonPath('purchase_order_id', $purchaseOrder->id)
            ->assertJsonPath('status', 'draft')
            ->assertJsonPath('items.0.quantity_received', '4.0000');

        $this->assertDatabaseHas('goods_receipts', [
            'project_id' => $project->id,
            'purchase_order_id' => $purchaseOrder->id,
            'status' => 'draft',
        ]);
    }

    public function test_cannot_over_receipt_quantity(): void
    {
        [$manager, $project, $purchaseOrder] = $this->seedIssuedPurchaseOrderContext();
        Sanctum::actingAs($manager);

        $poItem = $purchaseOrder->items()->firstOrFail();

        $response = $this->postJson("/api/projects/{$project->id}/purchase-orders/{$purchaseOrder->id}/goods-receipts", [
            'receipt_date' => '2026-04-19',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'quantity_received' => 11,
                    'condition' => 'good',
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.quantity_received']);
    }

    public function test_can_receive_goods_and_update_stock_and_po_status_to_partial(): void
    {
        [$manager, $project, $purchaseOrder] = $this->seedIssuedPurchaseOrderContext();
        Sanctum::actingAs($manager);
        $poItem = $purchaseOrder->items()->firstOrFail();

        $create = $this->postJson("/api/projects/{$project->id}/purchase-orders/{$purchaseOrder->id}/goods-receipts", [
            'receipt_date' => '2026-04-19',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'quantity_received' => 4,
                    'condition' => 'good',
                ],
            ],
        ])->assertCreated();

        $receiptId = $create->json('id');
        $this->postJson("/api/projects/{$project->id}/goods-receipts/{$receiptId}/receive")
            ->assertOk()
            ->assertJsonPath('status', 'received');

        $this->assertDatabaseHas('stocks', [
            'location_type' => 'project',
            'location_id' => $project->id,
            'material_id' => $poItem->material_id,
            'quantity' => 4,
        ]);

        $this->assertDatabaseHas('stock_mutations', [
            'reference_type' => 'goods_receipt',
            'reference_id' => $receiptId,
            'material_id' => $poItem->material_id,
            'quantity' => 4,
        ]);

        $this->assertDatabaseHas('purchase_order_items', [
            'id' => $poItem->id,
            'quantity_received' => 4,
        ]);

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'status' => 'partially_received',
        ]);
    }

    public function test_can_update_draft_goods_receipt(): void
    {
        [$manager, $project, $purchaseOrder] = $this->seedIssuedPurchaseOrderContext();
        Sanctum::actingAs($manager);
        $poItem = $purchaseOrder->items()->firstOrFail();

        $create = $this->postJson("/api/projects/{$project->id}/purchase-orders/{$purchaseOrder->id}/goods-receipts", [
            'receipt_date' => '2026-04-19',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'quantity_received' => 3,
                    'condition' => 'good',
                ],
            ],
        ])->assertCreated();

        $receiptId = $create->json('id');

        $this->putJson("/api/projects/{$project->id}/goods-receipts/{$receiptId}", [
            'receipt_date' => '2026-04-20',
            'notes' => 'Revisi quantity',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'quantity_received' => 5,
                    'condition' => 'good',
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('items.0.quantity_received', '5.0000');

        $this->assertDatabaseHas('goods_receipts', [
            'id' => $receiptId,
            'status' => 'draft',
            'receipt_date' => '2026-04-20',
        ]);
    }

    public function test_cannot_update_received_goods_receipt(): void
    {
        [$manager, $project, $purchaseOrder] = $this->seedIssuedPurchaseOrderContext();
        Sanctum::actingAs($manager);
        $poItem = $purchaseOrder->items()->firstOrFail();

        $create = $this->postJson("/api/projects/{$project->id}/purchase-orders/{$purchaseOrder->id}/goods-receipts", [
            'receipt_date' => '2026-04-19',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'quantity_received' => 3,
                    'condition' => 'good',
                ],
            ],
        ])->assertCreated();

        $receiptId = $create->json('id');
        $this->postJson("/api/projects/{$project->id}/goods-receipts/{$receiptId}/receive")->assertOk();

        $this->putJson("/api/projects/{$project->id}/goods-receipts/{$receiptId}", [
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'quantity_received' => 2,
                    'condition' => 'good',
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_can_cancel_draft_goods_receipt(): void
    {
        [$manager, $project, $purchaseOrder] = $this->seedIssuedPurchaseOrderContext();
        Sanctum::actingAs($manager);
        $poItem = $purchaseOrder->items()->firstOrFail();

        $create = $this->postJson("/api/projects/{$project->id}/purchase-orders/{$purchaseOrder->id}/goods-receipts", [
            'receipt_date' => '2026-04-19',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'quantity_received' => 2,
                    'condition' => 'good',
                ],
            ],
        ])->assertCreated();

        $receiptId = $create->json('id');

        $this->postJson("/api/projects/{$project->id}/goods-receipts/{$receiptId}/cancel", [
            'reason' => 'Dokumen supplier salah',
        ])->assertOk()
            ->assertJsonPath('status', 'cancelled');
    }

    public function test_user_without_scope_cannot_create_goods_receipt(): void
    {
        [$manager, $project, $purchaseOrder] = $this->seedIssuedPurchaseOrderContext();
        $outsider = User::factory()->create(['is_active' => true]);
        $outsider->givePermissionTo('procurement.receipts.create');
        Sanctum::actingAs($outsider);

        $poItem = $purchaseOrder->items()->firstOrFail();

        $this->postJson("/api/projects/{$project->id}/purchase-orders/{$purchaseOrder->id}/goods-receipts", [
            'receipt_date' => '2026-04-19',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'quantity_received' => 1,
                    'condition' => 'good',
                ],
            ],
        ])->assertForbidden();
    }

    public function test_receive_rolls_back_when_stock_apply_fails(): void
    {
        [$manager, $project, $purchaseOrder] = $this->seedIssuedPurchaseOrderContext();
        Sanctum::actingAs($manager);
        $poItem = $purchaseOrder->items()->firstOrFail();

        $create = $this->postJson("/api/projects/{$project->id}/purchase-orders/{$purchaseOrder->id}/goods-receipts", [
            'receipt_date' => '2026-04-19',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'quantity_received' => 2,
                    'condition' => 'good',
                ],
            ],
        ])->assertCreated();

        $receiptId = $create->json('id');

        $this->app->bind(ApplyGoodsReceiptToStockService::class, function () {
            return new class extends ApplyGoodsReceiptToStockService
            {
                public function execute(string $goodsReceiptId, ?string $actorUserId = null): GoodsReceipt
                {
                    throw new \RuntimeException('Simulated stock apply failure.');
                }
            };
        });

        $this->postJson("/api/projects/{$project->id}/goods-receipts/{$receiptId}/receive")
            ->assertStatus(500);

        $this->assertDatabaseHas('goods_receipts', [
            'id' => $receiptId,
            'status' => 'draft',
        ]);

        $this->assertDatabaseMissing('stock_mutations', [
            'reference_type' => 'goods_receipt',
            'reference_id' => $receiptId,
        ]);
    }

    private function seedIssuedPurchaseOrderContext(): array
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(ApprovalFlowSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('project_manager');
        $manager->givePermissionTo([
            'procurement.requisitions.view',
            'procurement.requisitions.create',
            'procurement.requisitions.submit',
            'procurement.orders.view',
            'procurement.orders.create',
            'procurement.orders.issue',
            'procurement.orders.cancel',
            'procurement.receipts.view',
            'procurement.receipts.create',
            'procurement.receipts.receive',
            'procurement.receipts.cancel',
        ]);

        $project = Project::factory()->create(['created_by' => $manager->id]);
        $manager->assignedProjects()->attach($project->id, ['role' => 'manager', 'notes' => null]);

        $material = $this->createMaterial();
        $vendor = $this->createVendor();

        $requisition = PurchaseRequisition::query()->create([
            'document_number' => 'PR-TEST-'.strtoupper(Str::random(3)),
            'project_id' => $project->id,
            'requested_by' => $manager->id,
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        $reqItem = $requisition->items()->create([
            'material_id' => $material->id,
            'quantity_requested' => 10,
            'quantity_ordered' => 10,
        ]);

        $purchaseOrder = PurchaseOrder::query()->create([
            'document_number' => 'PO-TEST-'.strtoupper(Str::random(3)),
            'purchase_requisition_id' => $requisition->id,
            'project_id' => $project->id,
            'vendor_id' => $vendor->id,
            'ordered_by' => $manager->id,
            'status' => 'issued',
            'order_date' => now()->toDateString(),
            'total_amount' => 1000000,
        ]);

        $purchaseOrder->items()->create([
            'purchase_requisition_item_id' => $reqItem->id,
            'material_id' => $material->id,
            'quantity_ordered' => 10,
            'quantity_received' => 0,
            'unit_price' => 100000,
            'line_total' => 1000000,
        ]);

        return [$manager, $project, $purchaseOrder];
    }

    private function createMaterial(): Material
    {
        $category = MaterialCategory::query()->create([
            'id' => (string) Str::uuid(),
            'name' => 'Bahan Struktur',
        ]);

        return Material::query()->create([
            'id' => (string) Str::uuid(),
            'code' => 'MAT-'.strtoupper(substr((string) Str::uuid(), 0, 6)),
            'name' => 'Baja Ringan',
            'category_id' => $category->id,
            'unit' => 'batang',
            'cost_method' => 'fifo',
            'is_active' => true,
        ]);
    }

    private function createVendor(): Vendor
    {
        return Vendor::query()->create([
            'id' => (string) Str::uuid(),
            'code' => 'VND-'.strtoupper(substr((string) Str::uuid(), 0, 6)),
            'name' => 'PT Supplier Beton',
            'type' => 'supplier',
            'phone' => '08123456789',
            'is_active' => true,
        ]);
    }
}
