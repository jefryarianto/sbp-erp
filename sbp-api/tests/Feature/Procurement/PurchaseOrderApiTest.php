<?php

namespace Tests\Feature\Procurement;

use App\Domain\Master\Models\Material;
use App\Domain\Master\Models\MaterialCategory;
use App\Domain\Master\Models\Project;
use App\Domain\Master\Models\Vendor;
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

class PurchaseOrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_purchase_order_from_approved_requisition(): void
    {
        [$manager, $project, $vendor, $requisition] = $this->seedApprovedRequisitionContext();
        Sanctum::actingAs($manager);

        $item = $requisition->items()->firstOrFail();

        $response = $this->postJson("/api/projects/{$project->id}/purchase-requisitions/{$requisition->id}/purchase-orders", [
            'vendor_id' => $vendor->id,
            'order_date' => '2026-04-19',
            'notes' => 'PO material pondasi',
            'items' => [
                [
                    'purchase_requisition_item_id' => $item->id,
                    'quantity_ordered' => 8,
                    'unit_price' => 125000,
                ],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('purchase_requisition_id', $requisition->id)
            ->assertJsonPath('project_id', $project->id)
            ->assertJsonPath('vendor_id', $vendor->id)
            ->assertJsonPath('status', 'draft')
            ->assertJsonPath('total_amount', '1000000.00');

        $this->assertDatabaseHas('purchase_orders', [
            'purchase_requisition_id' => $requisition->id,
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('purchase_order_items', [
            'purchase_requisition_item_id' => $item->id,
            'quantity_ordered' => 8,
            'unit_price' => 125000,
            'line_total' => 1000000,
        ]);

        $this->assertDatabaseHas('purchase_requisition_items', [
            'id' => $item->id,
            'quantity_ordered' => 8,
        ]);
    }

    public function test_cannot_create_purchase_order_from_non_approved_requisition(): void
    {
        [$manager, $project, $vendor, $requisition] = $this->seedApprovedRequisitionContext(false);
        Sanctum::actingAs($manager);

        $item = $requisition->items()->firstOrFail();

        $response = $this->postJson("/api/projects/{$project->id}/purchase-requisitions/{$requisition->id}/purchase-orders", [
            'vendor_id' => $vendor->id,
            'order_date' => '2026-04-19',
            'items' => [
                [
                    'purchase_requisition_item_id' => $item->id,
                    'quantity_ordered' => 5,
                    'unit_price' => 100000,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['purchase_requisition']);
    }

    public function test_cannot_over_order_requisition_item(): void
    {
        [$manager, $project, $vendor, $requisition] = $this->seedApprovedRequisitionContext();
        Sanctum::actingAs($manager);

        $item = $requisition->items()->firstOrFail();

        $response = $this->postJson("/api/projects/{$project->id}/purchase-requisitions/{$requisition->id}/purchase-orders", [
            'vendor_id' => $vendor->id,
            'order_date' => '2026-04-19',
            'items' => [
                [
                    'purchase_requisition_item_id' => $item->id,
                    'quantity_ordered' => 12,
                    'unit_price' => 100000,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items']);
    }

    public function test_can_issue_purchase_order(): void
    {
        [$manager, $project, , $requisition, $order] = $this->seedPurchaseOrderContext();
        Sanctum::actingAs($manager);

        $response = $this->postJson("/api/projects/{$project->id}/purchase-orders/{$order->id}/issue");

        $response->assertOk()
            ->assertJsonPath('status', 'issued');

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $order->id,
            'status' => 'issued',
        ]);
    }

    public function test_can_cancel_purchase_order_and_restore_requisition_quantity(): void
    {
        [$manager, $project, , $requisition, $order] = $this->seedPurchaseOrderContext();
        Sanctum::actingAs($manager);

        $item = $requisition->items()->firstOrFail();

        $response = $this->postJson("/api/projects/{$project->id}/purchase-orders/{$order->id}/cancel", [
            'reason' => 'Vendor tidak bisa penuhi lead time',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'cancelled');

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $order->id,
            'status' => 'cancelled',
        ]);

        $this->assertDatabaseHas('purchase_requisition_items', [
            'id' => $item->id,
            'quantity_ordered' => 0,
        ]);
    }

    public function test_cannot_cancel_received_purchase_order(): void
    {
        [$manager, $project, , , $order] = $this->seedPurchaseOrderContext();
        $order->update(['status' => 'received']);
        Sanctum::actingAs($manager);

        $response = $this->postJson("/api/projects/{$project->id}/purchase-orders/{$order->id}/cancel", [
            'reason' => 'Tidak relevan',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_only_same_project_orders_are_listed(): void
    {
        [$manager, $project, , , $order] = $this->seedPurchaseOrderContext();
        $otherProject = Project::factory()->create(['created_by' => $manager->id]);
        $manager->assignedProjects()->attach($otherProject->id, ['role' => 'manager', 'notes' => null]);
        $otherMaterial = $this->createMaterial();
        $otherVendor = $this->createVendor();
        $otherRequisition = PurchaseRequisition::query()->create([
            'document_number' => 'PR-TEST-'.strtoupper(Str::random(3)),
            'project_id' => $otherProject->id,
            'requested_by' => $manager->id,
            'status' => 'approved',
            'approved_at' => now(),
        ]);
        $otherRequisition->items()->create([
            'material_id' => $otherMaterial->id,
            'quantity_requested' => 9,
            'quantity_ordered' => 0,
        ]);

        Sanctum::actingAs($manager);
        $this->postJson("/api/projects/{$otherProject->id}/purchase-requisitions/{$otherRequisition->id}/purchase-orders", [
            'vendor_id' => $otherVendor->id,
            'order_date' => '2026-04-19',
            'items' => [
                [
                    'purchase_requisition_item_id' => $otherRequisition->items()->firstOrFail()->id,
                    'quantity_ordered' => 4,
                    'unit_price' => 98000,
                ],
            ],
        ]);

        $response = $this->getJson("/api/projects/{$project->id}/purchase-orders");

        $response->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $order->id);
    }

    public function test_user_without_scope_cannot_create_purchase_order(): void
    {
        [$manager, $project, $vendor, $requisition] = $this->seedApprovedRequisitionContext();
        $outsider = User::factory()->create(['is_active' => true]);
        $outsider->givePermissionTo('procurement.orders.create');
        Sanctum::actingAs($outsider);

        $response = $this->postJson("/api/projects/{$project->id}/purchase-requisitions/{$requisition->id}/purchase-orders", [
            'vendor_id' => $vendor->id,
            'order_date' => '2026-04-19',
            'items' => [
                [
                    'purchase_requisition_item_id' => $requisition->items()->firstOrFail()->id,
                    'quantity_ordered' => 2,
                    'unit_price' => 100000,
                ],
            ],
        ]);

        $response->assertForbidden();
    }

    private function seedApprovedRequisitionContext(bool $approved = true): array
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
        ]);

        $project = Project::factory()->create(['created_by' => $manager->id]);
        $manager->assignedProjects()->attach($project->id, ['role' => 'manager', 'notes' => null]);

        $material = $this->createMaterial();
        $vendor = $this->createVendor();
        $requisition = PurchaseRequisition::query()->create([
            'document_number' => 'PR-TEST-'.strtoupper(Str::random(3)),
            'project_id' => $project->id,
            'requested_by' => $manager->id,
            'status' => $approved ? 'approved' : 'draft',
            'approved_at' => $approved ? now() : null,
        ]);

        $requisition->items()->create([
            'material_id' => $material->id,
            'quantity_requested' => 10,
            'quantity_ordered' => 0,
        ]);

        return [$manager, $project, $vendor, $requisition];
    }

    private function seedPurchaseOrderContext(): array
    {
        [$manager, $project, $vendor, $requisition] = $this->seedApprovedRequisitionContext();

        Sanctum::actingAs($manager);

        $this->postJson("/api/projects/{$project->id}/purchase-requisitions/{$requisition->id}/purchase-orders", [
            'vendor_id' => $vendor->id,
            'order_date' => '2026-04-19',
            'items' => [
                [
                    'purchase_requisition_item_id' => $requisition->items()->firstOrFail()->id,
                    'quantity_ordered' => 6,
                    'unit_price' => 110000,
                ],
            ],
        ])->assertCreated();

        $order = PurchaseOrder::query()->latest()->firstOrFail();

        return [$manager, $project, $vendor, $requisition->fresh('items'), $order];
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
