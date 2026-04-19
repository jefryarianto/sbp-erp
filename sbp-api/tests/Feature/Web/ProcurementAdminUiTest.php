<?php

namespace Tests\Feature\Web;

use App\Domain\Inventory\Models\StockMutation;
use App\Domain\Master\Models\Material;
use App\Domain\Master\Models\MaterialCategory;
use App\Domain\Master\Models\Project;
use App\Domain\Master\Models\Vendor;
use App\Domain\Procurement\Models\GoodsReceipt;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Domain\Procurement\Models\PurchaseRequisition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ProcurementAdminUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $compiledPath = storage_path('framework/testing/views-'.Str::uuid());
        File::ensureDirectoryExists($compiledPath);
        config(['view.compiled' => $compiledPath]);
    }

    public function test_requisition_index_can_be_accessed_with_permission(): void
    {
        [$user] = $this->seedProcurementContext();

        $response = $this->actingAs($user)->get(route('admin.procurement.requisitions.index'));

        $response->assertOk()->assertSee('Purchase Requisitions');
    }

    public function test_order_index_filter_by_vendor_and_status(): void
    {
        [$user, $project, $vendorA, $vendorB, $orderA, $orderB] = $this->seedProcurementContextWithTwoOrders();

        $response = $this->actingAs($user)->get(route('admin.procurement.orders.index', [
            'project_id' => $project->id,
            'vendor_id' => $vendorA->id,
            'status' => 'issued',
        ]));

        $response->assertOk()
            ->assertSee($orderA->document_number)
            ->assertDontSee($orderB->document_number);
    }

    public function test_receipt_show_displays_related_stock_mutation(): void
    {
        [$user, , , , , , $receipt, $mutationCode] = $this->seedProcurementContextWithMutation();

        $response = $this->actingAs($user)->get(route('admin.procurement.receipts.show', $receipt));

        $response->assertOk()
            ->assertSee('Histori Stock Mutation')
            ->assertSee($mutationCode)
            ->assertSee($receipt->document_number);
    }

    public function test_show_page_forbidden_when_user_outside_project_scope(): void
    {
        [, , , , , $order] = $this->seedProcurementContext();
        $outsider = $this->actingAsUserWithPermissions([
            'procurement.requisitions.view',
            'procurement.orders.view',
            'procurement.receipts.view',
        ]);

        $response = $this->actingAs($outsider)->get(route('admin.procurement.orders.show', $order));

        $response->assertForbidden();
    }

    public function test_index_forbidden_without_permission(): void
    {
        [$user] = $this->seedProcurementContext();
        $user->syncPermissions([]);

        $response = $this->actingAs($user)->get(route('admin.procurement.requisitions.index'));

        $response->assertForbidden();
    }

    private function seedProcurementContext(): array
    {
        $user = $this->actingAsUserWithPermissions([
            'procurement.requisitions.view',
            'procurement.orders.view',
            'procurement.receipts.view',
        ]);

        $project = Project::factory()->create(['created_by' => $user->id]);
        $user->assignedProjects()->attach($project->id, ['role' => 'manager', 'notes' => null]);

        $material = $this->createMaterial();
        $vendor = $this->createVendor('Vendor Alpha');

        $requisition = PurchaseRequisition::query()->create([
            'document_number' => 'PR-WEB-'.strtoupper(Str::random(4)),
            'project_id' => $project->id,
            'requested_by' => $user->id,
            'status' => 'approved',
            'submitted_at' => now()->subDays(2),
            'approved_at' => now()->subDay(),
            'notes' => 'PR untuk UI test',
        ]);

        $reqItem = $requisition->items()->create([
            'material_id' => $material->id,
            'quantity_requested' => 10,
            'quantity_ordered' => 10,
        ]);

        $order = PurchaseOrder::query()->create([
            'document_number' => 'PO-WEB-'.strtoupper(Str::random(4)),
            'purchase_requisition_id' => $requisition->id,
            'project_id' => $project->id,
            'vendor_id' => $vendor->id,
            'ordered_by' => $user->id,
            'status' => 'issued',
            'order_date' => now()->toDateString(),
            'issued_at' => now()->subHours(12),
            'total_amount' => 1000000,
        ]);

        $poItem = $order->items()->create([
            'purchase_requisition_item_id' => $reqItem->id,
            'material_id' => $material->id,
            'quantity_ordered' => 10,
            'quantity_received' => 5,
            'unit_price' => 100000,
            'line_total' => 1000000,
        ]);

        $receipt = GoodsReceipt::query()->create([
            'document_number' => 'GR-WEB-'.strtoupper(Str::random(4)),
            'purchase_order_id' => $order->id,
            'project_id' => $project->id,
            'received_by' => $user->id,
            'receipt_date' => now()->toDateString(),
            'status' => 'received',
            'received_at' => now()->subHours(1),
            'notes' => 'Receipt web test',
        ]);

        $receipt->items()->create([
            'purchase_order_item_id' => $poItem->id,
            'material_id' => $material->id,
            'quantity_received' => 5,
            'unit' => 'batang',
            'condition' => 'good',
        ]);

        return [$user, $project, $vendor, $requisition, $reqItem, $order, $receipt, $material];
    }

    private function seedProcurementContextWithTwoOrders(): array
    {
        [$user, $project, $vendorA, $requisition, $reqItem, $orderA] = $this->seedProcurementContext();
        $vendorB = $this->createVendor('Vendor Beta');

        $orderB = PurchaseOrder::query()->create([
            'document_number' => 'PO-WEB-'.strtoupper(Str::random(4)),
            'purchase_requisition_id' => $requisition->id,
            'project_id' => $project->id,
            'vendor_id' => $vendorB->id,
            'ordered_by' => $user->id,
            'status' => 'draft',
            'order_date' => now()->toDateString(),
            'total_amount' => 500000,
        ]);

        $orderB->items()->create([
            'purchase_requisition_item_id' => $reqItem->id,
            'material_id' => $reqItem->material_id,
            'quantity_ordered' => 5,
            'quantity_received' => 0,
            'unit_price' => 100000,
            'line_total' => 500000,
        ]);

        return [$user, $project, $vendorA, $vendorB, $orderA, $orderB];
    }

    private function seedProcurementContextWithMutation(): array
    {
        [$user, $project, $vendor, $requisition, $reqItem, $order, $receipt, $material] = $this->seedProcurementContext();

        $mutationCode = 'SM-WEB-'.strtoupper(Str::random(4));

        StockMutation::query()->create([
            'mutation_code' => $mutationCode,
            'mutation_date' => now(),
            'source_type' => 'vendor',
            'destination_type' => 'stock',
            'material_id' => $material->id,
            'quantity' => 5,
            'reference_type' => 'goods_receipt',
            'reference_id' => $receipt->id,
            'unit_cost' => 100000,
            'created_by' => $user->id,
        ]);

        return [$user, $project, $vendor, $requisition, $reqItem, $order, $receipt, $mutationCode];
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

    private function createVendor(string $name): Vendor
    {
        return Vendor::query()->create([
            'id' => (string) Str::uuid(),
            'code' => 'VND-'.strtoupper(substr((string) Str::uuid(), 0, 6)),
            'name' => $name,
            'type' => 'supplier',
            'phone' => '08123456789',
            'is_active' => true,
        ]);
    }

    private function actingAsUserWithPermissions(array $permissions): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $user = User::query()->create([
            'name' => 'Procurement Web Tester',
            'email' => sprintf('procurement-web-%s@example.com', Str::uuid()->toString()),
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $user->givePermissionTo($permissions);

        return $user;
    }
}
