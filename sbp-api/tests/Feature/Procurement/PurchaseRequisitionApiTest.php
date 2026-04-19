<?php

namespace Tests\Feature\Procurement;

use App\Domain\Approval\Models\ApprovalFlow;
use App\Domain\Master\Models\Material;
use App\Domain\Master\Models\MaterialCategory;
use App\Domain\Master\Models\Project;
use App\Domain\Procurement\Models\PurchaseRequisition;
use App\Models\User;
use Database\Seeders\ApprovalFlowSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PurchaseRequisitionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_manager_can_create_purchase_requisition_draft(): void
    {
        [$user, $project, $material] = $this->seedProcurementContext();

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/projects/{$project->id}/purchase-requisitions", [
            'notes' => 'Butuh material pondasi',
            'items' => [
                [
                    'material_id' => $material->id,
                    'quantity_requested' => 12.5,
                    'notes' => 'Prioritas tinggi',
                ],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('project_id', $project->id)
            ->assertJsonPath('requested_by', $user->id)
            ->assertJsonPath('status', 'draft');

        $this->assertDatabaseHas('purchase_requisitions', [
            'project_id' => $project->id,
            'requested_by' => $user->id,
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('purchase_requisition_items', [
            'material_id' => $material->id,
            'quantity_requested' => 12.5,
        ]);
    }

    public function test_purchase_requisition_create_rejects_non_positive_quantity(): void
    {
        [$user, $project, $material] = $this->seedProcurementContext();

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/projects/{$project->id}/purchase-requisitions", [
            'items' => [
                [
                    'material_id' => $material->id,
                    'quantity_requested' => 0,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.quantity_requested']);
    }

    public function test_project_manager_can_submit_purchase_requisition(): void
    {
        [$user, $project, $material] = $this->seedProcurementContext();
        $requisition = $this->createDraftRequisition($project, $user, $material);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/projects/{$project->id}/purchase-requisitions/{$requisition->id}/submit");

        $response->assertOk()
            ->assertJsonPath('status', 'submitted')
            ->assertJsonPath('approval.status', 'pending');

        $this->assertDatabaseHas('approvals', [
            'approvable_type' => 'purchase_requisitions',
            'approvable_id' => $requisition->id,
            'status' => 'pending',
            'current_level' => 1,
        ]);
    }

    public function test_admin_can_approve_purchase_requisition(): void
    {
        [$requester, $project, $material] = $this->seedProcurementContext();
        $admin = $this->createApproverForProject($project);
        $requisition = $this->createDraftRequisition($project, $requester, $material);

        Sanctum::actingAs($requester);
        $this->postJson("/api/projects/{$project->id}/purchase-requisitions/{$requisition->id}/submit")->assertOk();

        Sanctum::actingAs($admin);

        $response = $this->postJson("/api/projects/{$project->id}/purchase-requisitions/{$requisition->id}/approve", [
            'comments' => 'Silakan proses pembelian',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'approved')
            ->assertJsonPath('approval.status', 'approved');

        $this->assertDatabaseHas('approval_history', [
            'approver_user_id' => $admin->id,
            'action' => 'approved',
            'comments' => 'Silakan proses pembelian',
        ]);
    }

    public function test_admin_can_reject_purchase_requisition(): void
    {
        [$requester, $project, $material] = $this->seedProcurementContext();
        $admin = $this->createApproverForProject($project);
        $requisition = $this->createDraftRequisition($project, $requester, $material);

        Sanctum::actingAs($requester);
        $this->postJson("/api/projects/{$project->id}/purchase-requisitions/{$requisition->id}/submit")->assertOk();

        Sanctum::actingAs($admin);

        $response = $this->postJson("/api/projects/{$project->id}/purchase-requisitions/{$requisition->id}/reject", [
            'comments' => 'Lengkapi spesifikasi dulu',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'rejected')
            ->assertJsonPath('approval.status', 'rejected');

        $this->assertDatabaseHas('approval_history', [
            'approver_user_id' => $admin->id,
            'action' => 'rejected',
        ]);
    }

    public function test_user_without_project_scope_cannot_create_purchase_requisition(): void
    {
        [$user, $project, $material] = $this->seedProcurementContext();
        $outsider = User::factory()->create(['is_active' => true]);
        $outsider->givePermissionTo('procurement.requisitions.create');

        Sanctum::actingAs($outsider);

        $response = $this->postJson("/api/projects/{$project->id}/purchase-requisitions", [
            'items' => [
                [
                    'material_id' => $material->id,
                    'quantity_requested' => 3,
                ],
            ],
        ]);

        $response->assertForbidden();
    }

    public function test_only_same_project_requisitions_are_listed(): void
    {
        [$user, $project, $material] = $this->seedProcurementContext();
        $otherProject = Project::factory()->create(['created_by' => $user->id]);
        $user->assignedProjects()->attach($otherProject->id, ['role' => 'manager', 'notes' => null]);
        $otherMaterial = $this->createMaterial();

        $first = $this->createDraftRequisition($project, $user, $material);
        $this->createDraftRequisition($otherProject, $user, $otherMaterial);

        Sanctum::actingAs($user);

        $response = $this->getJson("/api/projects/{$project->id}/purchase-requisitions");

        $response->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $first->id);
    }

    public function test_submitted_purchase_requisition_cannot_be_updated(): void
    {
        [$user, $project, $material] = $this->seedProcurementContext();
        $requisition = $this->createDraftRequisition($project, $user, $material);

        Sanctum::actingAs($user);
        $this->postJson("/api/projects/{$project->id}/purchase-requisitions/{$requisition->id}/submit")->assertOk();

        $response = $this->putJson("/api/projects/{$project->id}/purchase-requisitions/{$requisition->id}", [
            'notes' => 'Update setelah submit',
            'items' => [
                [
                    'material_id' => $material->id,
                    'quantity_requested' => 20,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_procurement_approval_flow_seeder_exists(): void
    {
        $this->seed(ApprovalFlowSeeder::class);

        $this->assertDatabaseHas('approval_flows', [
            'module' => 'purchase_requisition',
        ]);

        $this->assertNotNull(ApprovalFlow::query()->where('module', 'purchase_requisition')->first());
    }

    private function seedProcurementContext(): array
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(ApprovalFlowSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('project_manager');
        $user->givePermissionTo([
            'procurement.requisitions.view',
            'procurement.requisitions.create',
            'procurement.requisitions.submit',
        ]);

        $project = Project::factory()->create(['created_by' => $user->id]);
        $user->assignedProjects()->attach($project->id, ['role' => 'manager', 'notes' => null]);

        $material = $this->createMaterial();

        return [$user, $project, $material];
    }

    private function createApproverForProject(Project $project): User
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('admin');
        $admin->givePermissionTo([
            'procurement.requisitions.view',
            'procurement.requisitions.approve',
            'procurement.requisitions.reject',
        ]);
        $admin->assignedProjects()->attach($project->id, ['role' => 'manager', 'notes' => null]);

        return $admin;
    }

    private function createDraftRequisition(Project $project, User $user, Material $material): PurchaseRequisition
    {
        $requisition = PurchaseRequisition::query()->create([
            'document_number' => 'PR-TEST-'.str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT),
            'project_id' => $project->id,
            'requested_by' => $user->id,
            'status' => 'draft',
            'notes' => 'Draft test',
        ]);

        $requisition->items()->create([
            'material_id' => $material->id,
            'quantity_requested' => 10,
            'quantity_ordered' => 0,
        ]);

        return $requisition;
    }

    private function createMaterial(): Material
    {
        $category = MaterialCategory::query()->create([
            'id' => (string) Str::uuid(),
            'name' => 'Bahan Utama',
        ]);

        return Material::query()->create([
            'id' => (string) Str::uuid(),
            'code' => 'MAT-'.strtoupper(substr((string) Str::uuid(), 0, 6)),
            'name' => 'Semen Portland',
            'category_id' => $category->id,
            'unit' => 'sak',
            'cost_method' => 'fifo',
            'is_active' => true,
        ]);
    }
}
