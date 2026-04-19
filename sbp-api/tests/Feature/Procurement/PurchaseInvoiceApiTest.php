<?php

namespace Tests\Feature\Procurement;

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

class PurchaseInvoiceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_purchase_invoice_draft(): void
    {
        [$manager, $project, $purchaseOrder, $goodsReceiptItem] = $this->seedInvoiceContext();
        Sanctum::actingAs($manager);

        $poItem = $purchaseOrder->items()->firstOrFail();

        $response = $this->postJson("/api/projects/{$project->id}/purchase-invoices", [
            'purchase_order_id' => $purchaseOrder->id,
            'vendor_id' => $purchaseOrder->vendor_id,
            'invoice_number' => 'INV-VND-001',
            'invoice_date' => '2026-04-20',
            'due_date' => '2026-05-20',
            'currency_code' => 'IDR',
            'notes' => 'Invoice termin pertama',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'goods_receipt_item_id' => $goodsReceiptItem->id,
                    'quantity' => 4,
                    'unit_price' => 100000,
                    'discount_amount' => 5000,
                    'tax_amount' => 11000,
                ],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('project_id', $project->id)
            ->assertJsonPath('status', 'draft')
            ->assertJsonPath('matching_status', 'matched')
            ->assertJsonPath('invoice_number', 'INV-VND-001')
            ->assertJsonPath('total_amount', '406000.00');

        $this->assertDatabaseHas('purchase_invoices', [
            'project_id' => $project->id,
            'purchase_order_id' => $purchaseOrder->id,
            'invoice_number' => 'INV-VND-001',
            'status' => 'draft',
        ]);
    }

    public function test_rejects_duplicate_vendor_invoice_number(): void
    {
        [$manager, $project, $purchaseOrder, $goodsReceiptItem] = $this->seedInvoiceContext();
        Sanctum::actingAs($manager);
        $poItem = $purchaseOrder->items()->firstOrFail();

        $payload = [
            'purchase_order_id' => $purchaseOrder->id,
            'vendor_id' => $purchaseOrder->vendor_id,
            'invoice_number' => 'INV-DUP-001',
            'invoice_date' => '2026-04-20',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'goods_receipt_item_id' => $goodsReceiptItem->id,
                    'quantity' => 3,
                    'unit_price' => 100000,
                ],
            ],
        ];

        $this->postJson("/api/projects/{$project->id}/purchase-invoices", $payload)->assertCreated();
        $this->postJson("/api/projects/{$project->id}/purchase-invoices", $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['invoice_number']);
    }

    public function test_can_update_draft_purchase_invoice(): void
    {
        [$manager, $project, $purchaseOrder, $goodsReceiptItem] = $this->seedInvoiceContext();
        Sanctum::actingAs($manager);
        $poItem = $purchaseOrder->items()->firstOrFail();

        $create = $this->postJson("/api/projects/{$project->id}/purchase-invoices", [
            'purchase_order_id' => $purchaseOrder->id,
            'vendor_id' => $purchaseOrder->vendor_id,
            'invoice_number' => 'INV-UPD-001',
            'invoice_date' => '2026-04-20',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'goods_receipt_item_id' => $goodsReceiptItem->id,
                    'quantity' => 2,
                    'unit_price' => 100000,
                ],
            ],
        ])->assertCreated();

        $invoiceId = $create->json('id');

        $this->putJson("/api/projects/{$project->id}/purchase-invoices/{$invoiceId}", [
            'vendor_id' => $purchaseOrder->vendor_id,
            'invoice_number' => 'INV-UPD-001-R1',
            'invoice_date' => '2026-04-21',
            'due_date' => '2026-05-21',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'goods_receipt_item_id' => $goodsReceiptItem->id,
                    'quantity' => 5,
                    'unit_price' => 100000,
                    'discount_amount' => 10000,
                    'tax_amount' => 25000,
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('invoice_number', 'INV-UPD-001-R1')
            ->assertJsonPath('matching_status', 'mismatch')
            ->assertJsonPath('total_amount', '515000.00');
    }

    public function test_cannot_update_posted_purchase_invoice(): void
    {
        [$manager, $project, $purchaseOrder, $goodsReceiptItem] = $this->seedInvoiceContext();
        Sanctum::actingAs($manager);
        $poItem = $purchaseOrder->items()->firstOrFail();

        $create = $this->postJson("/api/projects/{$project->id}/purchase-invoices", [
            'purchase_order_id' => $purchaseOrder->id,
            'vendor_id' => $purchaseOrder->vendor_id,
            'invoice_number' => 'INV-LOCK-001',
            'invoice_date' => '2026-04-20',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'goods_receipt_item_id' => $goodsReceiptItem->id,
                    'quantity' => 2,
                    'unit_price' => 100000,
                ],
            ],
        ])->assertCreated();

        $invoiceId = $create->json('id');
        $this->postJson("/api/projects/{$project->id}/purchase-invoices/{$invoiceId}/post")->assertOk();

        $this->putJson("/api/projects/{$project->id}/purchase-invoices/{$invoiceId}", [
            'vendor_id' => $purchaseOrder->vendor_id,
            'invoice_number' => 'INV-LOCK-001-R1',
            'invoice_date' => '2026-04-21',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'goods_receipt_item_id' => $goodsReceiptItem->id,
                    'quantity' => 1,
                    'unit_price' => 100000,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_can_post_purchase_invoice(): void
    {
        [$manager, $project, $purchaseOrder, $goodsReceiptItem] = $this->seedInvoiceContext();
        Sanctum::actingAs($manager);
        $poItem = $purchaseOrder->items()->firstOrFail();

        $create = $this->postJson("/api/projects/{$project->id}/purchase-invoices", [
            'purchase_order_id' => $purchaseOrder->id,
            'vendor_id' => $purchaseOrder->vendor_id,
            'invoice_number' => 'INV-POST-001',
            'invoice_date' => '2026-04-20',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'goods_receipt_item_id' => $goodsReceiptItem->id,
                    'quantity' => 2,
                    'unit_price' => 100000,
                ],
            ],
        ])->assertCreated();

        $invoiceId = $create->json('id');

        $this->postJson("/api/projects/{$project->id}/purchase-invoices/{$invoiceId}/post")
            ->assertOk()
            ->assertJsonPath('status', 'posted')
            ->assertJsonPath('matching_status', 'matched');

        $this->assertDatabaseHas('purchase_invoices', [
            'id' => $invoiceId,
            'status' => 'posted',
        ]);
    }

    public function test_user_without_project_scope_cannot_create_purchase_invoice(): void
    {
        [, $project, $purchaseOrder, $goodsReceiptItem] = $this->seedInvoiceContext();
        $outsider = User::factory()->create(['is_active' => true]);
        $outsider->givePermissionTo('procurement.invoices.create');
        Sanctum::actingAs($outsider);

        $poItem = $purchaseOrder->items()->firstOrFail();

        $this->postJson("/api/projects/{$project->id}/purchase-invoices", [
            'purchase_order_id' => $purchaseOrder->id,
            'vendor_id' => $purchaseOrder->vendor_id,
            'invoice_number' => 'INV-FORBIDDEN-001',
            'invoice_date' => '2026-04-20',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'goods_receipt_item_id' => $goodsReceiptItem->id,
                    'quantity' => 1,
                    'unit_price' => 100000,
                ],
            ],
        ])->assertForbidden();
    }

    private function seedInvoiceContext(): array
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(ApprovalFlowSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('project_manager');
        $manager->givePermissionTo([
            'procurement.orders.view',
            'procurement.orders.create',
            'procurement.orders.issue',
            'procurement.receipts.view',
            'procurement.receipts.create',
            'procurement.receipts.receive',
            'procurement.invoices.view',
            'procurement.invoices.create',
            'procurement.invoices.update',
            'procurement.invoices.post',
            'procurement.invoices.mismatch.approve',
            'procurement.invoices.mismatch.reject',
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

        $requisitionItem = $requisition->items()->create([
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

        $purchaseOrderItem = $purchaseOrder->items()->create([
            'purchase_requisition_item_id' => $requisitionItem->id,
            'material_id' => $material->id,
            'quantity_ordered' => 10,
            'quantity_received' => 4,
            'unit_price' => 100000,
            'line_total' => 1000000,
        ]);

        $goodsReceipt = GoodsReceipt::query()->create([
            'document_number' => 'GR-TEST-'.strtoupper(Str::random(3)),
            'purchase_order_id' => $purchaseOrder->id,
            'project_id' => $project->id,
            'received_by' => $manager->id,
            'receipt_date' => now()->toDateString(),
            'status' => 'received',
            'received_at' => now(),
        ]);

        $goodsReceiptItem = $goodsReceipt->items()->create([
            'purchase_order_item_id' => $purchaseOrderItem->id,
            'material_id' => $material->id,
            'quantity_received' => 4,
            'unit' => 'sak',
            'condition' => 'good',
        ]);

        return [$manager, $project, $purchaseOrder->fresh('items'), $goodsReceiptItem];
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
            'unit' => 'sak',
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
