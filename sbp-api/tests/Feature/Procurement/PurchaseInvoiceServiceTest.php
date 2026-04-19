<?php

namespace Tests\Feature\Procurement;

use App\Domain\Master\Models\Material;
use App\Domain\Master\Models\MaterialCategory;
use App\Domain\Master\Models\Project;
use App\Domain\Master\Models\Vendor;
use App\Domain\Procurement\Models\GoodsReceipt;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Domain\Procurement\Models\PurchaseRequisition;
use App\Domain\Procurement\Services\PurchaseInvoiceService;
use App\Models\User;
use Database\Seeders\ApprovalFlowSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PurchaseInvoiceServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_draft_rolls_back_when_goods_receipt_item_invalid(): void
    {
        [$manager, $project, $purchaseOrder] = $this->seedInvoiceContext();
        $service = app(PurchaseInvoiceService::class);
        $poItem = $purchaseOrder->items()->firstOrFail();

        try {
            $service->createDraft($project, [
                'purchase_order_id' => $purchaseOrder->id,
                'vendor_id' => $purchaseOrder->vendor_id,
                'invoice_number' => 'INV-SVC-001',
                'invoice_date' => '2026-04-20',
                'items' => [
                    [
                        'purchase_order_item_id' => $poItem->id,
                        'goods_receipt_item_id' => (string) Str::uuid(),
                        'quantity' => 2,
                        'unit_price' => 100000,
                    ],
                ],
            ], $manager);

            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.goods_receipt_item_id', $exception->errors());
        }

        $this->assertDatabaseCount('purchase_invoices', 0);
        $this->assertDatabaseCount('purchase_invoice_items', 0);
    }

    public function test_post_marks_invoice_as_posted_with_actor(): void
    {
        [$manager, $project, $purchaseOrder, $goodsReceiptItem] = $this->seedInvoiceContext();
        $service = app(PurchaseInvoiceService::class);
        $poItem = $purchaseOrder->items()->firstOrFail();

        $invoice = $service->createDraft($project, [
            'purchase_order_id' => $purchaseOrder->id,
            'vendor_id' => $purchaseOrder->vendor_id,
            'invoice_number' => 'INV-SVC-POST-001',
            'invoice_date' => '2026-04-20',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'goods_receipt_item_id' => $goodsReceiptItem->id,
                    'quantity' => 2,
                    'unit_price' => 100000,
                ],
            ],
        ], $manager);

        $posted = $service->post($invoice, $manager);

        $this->assertSame('posted', $posted->status);
        $this->assertSame($manager->id, $posted->posted_by);
        $this->assertNotNull($posted->posted_at);
    }

    private function seedInvoiceContext(): array
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(ApprovalFlowSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('project_manager');
        $manager->givePermissionTo([
            'procurement.invoices.create',
            'procurement.invoices.update',
            'procurement.invoices.post',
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
