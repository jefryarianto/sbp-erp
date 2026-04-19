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

class PurchaseInvoiceMatchingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_mismatch_is_blocked_until_override_approved(): void
    {
        [$manager, $project, $purchaseOrder, $goodsReceiptItem] = $this->seedInvoiceContext();
        Sanctum::actingAs($manager);

        $poItem = $purchaseOrder->items()->firstOrFail();
        $createResponse = $this->postJson("/api/projects/{$project->id}/purchase-invoices", [
            'purchase_order_id' => $purchaseOrder->id,
            'vendor_id' => $purchaseOrder->vendor_id,
            'invoice_number' => 'INV-MSM-001',
            'invoice_date' => '2026-04-21',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'goods_receipt_item_id' => $goodsReceiptItem->id,
                    'quantity' => 5,
                    'unit_price' => 110000,
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('matching_status', 'mismatch');

        $invoiceId = $createResponse->json('id');

        $this->postJson("/api/projects/{$project->id}/purchase-invoices/{$invoiceId}/post")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['matching_status']);

        $this->postJson("/api/projects/{$project->id}/purchase-invoices/{$invoiceId}/approve-mismatch", [
            'reason' => 'Selisih kuantitas karena split delivery minggu berikutnya',
        ])->assertOk()
            ->assertJsonPath('matching_status', 'overridden')
            ->assertJsonPath('mismatch_reason', 'Selisih kuantitas karena split delivery minggu berikutnya');

        $this->postJson("/api/projects/{$project->id}/purchase-invoices/{$invoiceId}/post")
            ->assertOk()
            ->assertJsonPath('status', 'posted')
            ->assertJsonPath('matching_status', 'overridden');

        $this->assertDatabaseHas('purchase_invoices', [
            'id' => $invoiceId,
            'matching_status' => 'overridden',
            'status' => 'posted',
        ]);
    }

    public function test_matching_history_endpoint_returns_item_level_variance(): void
    {
        [$manager, $project, $purchaseOrder, $goodsReceiptItem] = $this->seedInvoiceContext();
        Sanctum::actingAs($manager);

        $poItem = $purchaseOrder->items()->firstOrFail();
        $createResponse = $this->postJson("/api/projects/{$project->id}/purchase-invoices", [
            'purchase_order_id' => $purchaseOrder->id,
            'vendor_id' => $purchaseOrder->vendor_id,
            'invoice_number' => 'INV-HIS-001',
            'invoice_date' => '2026-04-21',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'goods_receipt_item_id' => $goodsReceiptItem->id,
                    'quantity' => 4,
                    'unit_price' => 100000,
                ],
            ],
        ])->assertCreated();

        $invoiceId = $createResponse->json('id');

        $historyResponse = $this->getJson("/api/projects/{$project->id}/purchase-invoices/{$invoiceId}/matching-history")
            ->assertOk()
            ->assertJsonPath('0.status_item', 'matched')
            ->assertJsonPath('0.qty_variance', '0.0000')
            ->assertJsonPath('0.price_variance', '0.00');

        $this->assertSame($invoiceId, $historyResponse->json('0.purchase_invoice_id'));
    }

    public function test_user_without_mismatch_permission_cannot_approve_override(): void
    {
        [$manager, $project, $purchaseOrder, $goodsReceiptItem] = $this->seedInvoiceContext();
        Sanctum::actingAs($manager);

        $poItem = $purchaseOrder->items()->firstOrFail();
        $invoiceId = $this->postJson("/api/projects/{$project->id}/purchase-invoices", [
            'purchase_order_id' => $purchaseOrder->id,
            'vendor_id' => $purchaseOrder->vendor_id,
            'invoice_number' => 'INV-MSM-002',
            'invoice_date' => '2026-04-21',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'goods_receipt_item_id' => $goodsReceiptItem->id,
                    'quantity' => 5,
                    'unit_price' => 100000,
                ],
            ],
        ])->assertCreated()->json('id');

        $reviewer = User::factory()->create(['is_active' => true]);
        $reviewer->assignRole('project_member');
        $reviewer->givePermissionTo('procurement.invoices.view');
        $reviewer->assignedProjects()->attach($project->id, ['role' => 'member', 'notes' => null]);
        Sanctum::actingAs($reviewer);

        $this->postJson("/api/projects/{$project->id}/purchase-invoices/{$invoiceId}/approve-mismatch", [
            'reason' => 'Coba approve tanpa izin',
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
