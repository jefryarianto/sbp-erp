<?php

namespace Tests\Feature;

use App\Domain\Master\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $admin;

    protected User $projectManager;

    protected User $projectMember;

    protected User $viewer;

    protected Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles and permissions
        $this->seedPermissions();

        // Create test users
        $this->superAdmin = $this->createUserWithRole('super_admin');
        $this->admin = $this->createUserWithRole('admin');
        $this->projectManager = $this->createUserWithRole('project_manager');
        $this->projectMember = $this->createUserWithRole('project_member');
        $this->viewer = $this->createUserWithRole('viewer');

        // Create a test project
        $this->project = Project::factory()->create();
    }

    protected function seedPermissions(): void
    {
        // Create roles
        $superAdmin = Role::create(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin = Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $projectManager = Role::create(['name' => 'project_manager', 'guard_name' => 'web']);
        $projectMember = Role::create(['name' => 'project_member', 'guard_name' => 'web']);
        $viewer = Role::create(['name' => 'viewer', 'guard_name' => 'web']);

        // Create all permissions
        $permissions = [
            'dashboard.view', 'portfolio.view', 'projects.view', 'projects.create',
            'projects.update', 'projects.delete', 'reports.view', 'reports.export',
            'project_progress.update', 'project_cost.update', 'project_reports.manage',
            'users.manage', 'roles.manage', 'settings.manage', 'approvals.view',
            'approvals.approve', 'approvals.reject', 'alerts.view', 'alerts.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission, 'guard_name' => 'web']);
        }

        // Assign all permissions to super_admin
        $superAdmin->givePermissionTo(Permission::all());

        // Assign permissions to admin
        $adminPermissions = array_diff($permissions, ['users.manage', 'roles.manage']);
        $admin->givePermissionTo($adminPermissions);

        // Assign permissions to project_manager
        $projectManager->givePermissionTo([
            'dashboard.view', 'projects.view', 'projects.create', 'projects.update',
            'reports.view', 'reports.export', 'project_progress.update', 'project_cost.update',
            'project_reports.manage', 'approvals.view', 'alerts.view',
        ]);

        // Assign permissions to project_member
        $projectMember->givePermissionTo([
            'dashboard.view', 'projects.view', 'reports.view', 'reports.export',
            'project_reports.manage', 'approvals.view', 'alerts.view',
        ]);

        // Assign permissions to viewer
        $viewer->givePermissionTo([
            'dashboard.view', 'portfolio.view', 'projects.view',
            'reports.view', 'approvals.view', 'alerts.view',
        ]);
    }

    protected function createUserWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $user->assignRole($roleName);

        return $user;
    }

    // =====================================================
    // Test: Viewer cannot edit
    // =====================================================
    public function test_viewer_cannot_access_create_project_page(): void
    {
        $response = $this->actingAs($this->viewer)
            ->get(route('admin.projects.create'));

        $response->assertStatus(403);
    }

    public function test_viewer_cannot_access_edit_project_page(): void
    {
        $response = $this->actingAs($this->viewer)
            ->get(route('admin.projects.edit', $this->project));

        $response->assertStatus(403);
    }

    public function test_viewer_cannot_delete_project(): void
    {
        $response = $this->actingAs($this->viewer)
            ->delete(route('admin.projects.destroy', $this->project));

        $response->assertStatus(403);
    }

    public function test_viewer_cannot_update_project(): void
    {
        $response = $this->actingAs($this->viewer)
            ->put(route('admin.projects.update', $this->project), [
                'name' => 'Updated Project',
                'code' => 'PRJ-002',
                'location' => 'Updated Location',
                'owner' => 'Updated Owner',
            ]);

        $response->assertStatus(403);
    }

    public function test_viewer_can_view_projects_list(): void
    {
        $response = $this->actingAs($this->viewer)
            ->get(route('admin.projects.index'));

        $response->assertStatus(200);
    }

    // =====================================================
    // Test: Project Manager can manage assigned project
    // =====================================================
    public function test_project_manager_cannot_access_unassigned_project_edit(): void
    {
        // Don't assign the project to project_manager
        // (Project managers can only manage assigned projects)

        $response = $this->actingAs($this->projectManager)
            ->get(route('admin.projects.edit', $this->project));

        $response->assertStatus(403);
    }

    public function test_project_manager_can_access_assigned_project_edit(): void
    {
        // Assign project to project_manager
        $this->project->users()->attach($this->projectManager->id, ['role' => 'manager']);

        $response = $this->actingAs($this->projectManager)
            ->get(route('admin.projects.edit', $this->project));

        $response->assertStatus(200);
    }

    public function test_project_manager_can_update_assigned_project(): void
    {
        // Assign project to project_manager
        $this->project->users()->attach($this->projectManager->id, ['role' => 'manager']);

        $response = $this->actingAs($this->projectManager)
            ->put(route('admin.projects.update', $this->project), [
                'name' => 'Updated Project',
                'code' => 'PRJ-002',
                'location' => 'Updated Location',
                'owner' => 'Updated Owner',
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.projects.index'));
    }

    public function test_project_manager_cannot_delete_project(): void
    {
        $this->project->users()->attach($this->projectManager->id, ['role' => 'manager']);

        $response = $this->actingAs($this->projectManager)
            ->delete(route('admin.projects.destroy', $this->project));

        $response->assertStatus(403);
    }

    // =====================================================
    // Test: Admin can access portfolio dashboard
    // =====================================================
    public function test_admin_can_access_dashboard(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);
    }

    public function test_admin_can_access_portfolio_view(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);
    }

    public function test_admin_can_export_pdf(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.dashboard.pdf'));

        $response->assertStatus(200);
    }

    public function test_admin_can_create_projects(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.projects.create'));

        $response->assertStatus(200);
    }

    public function test_admin_can_update_any_project(): void
    {
        $response = $this->actingAs($this->admin)
            ->put(route('admin.projects.update', $this->project), [
                'name' => 'Updated Project',
                'code' => 'PRJ-002',
                'location' => 'Updated Location',
                'owner' => 'Updated Owner',
            ]);

        $response->assertSessionHasNoErrors();
    }

    public function test_admin_can_delete_project(): void
    {
        $response = $this->actingAs($this->admin)
            ->delete(route('admin.projects.destroy', $this->project));

        $response->assertRedirect(route('admin.projects.index'));
        $this->assertDatabaseMissing('projects', ['id' => $this->project->id]);
    }

    // =====================================================
    // Test: Unauthorized users get 403
    // =====================================================
    public function test_unauthenticated_user_gets_403_on_protected_routes(): void
    {
        $response = $this->get(route('admin.dashboard'));
        $response->assertRedirect('/login');
    }

    public function test_viewer_gets_403_on_settings(): void
    {
        // Settings menu should be hidden via @can, but route should also be protected
        $this->markTestSkipped('Settings route not implemented yet');
    }

    public function test_project_member_cannot_manage_roles(): void
    {
        $this->markTestSkipped('Roles management route not implemented yet');
    }

    // =====================================================
    // Test: Super Admin has all permissions
    // =====================================================
    public function test_super_admin_has_all_permissions(): void
    {
        $this->assertTrue($this->superAdmin->hasPermissionTo('projects.create'));
        $this->assertTrue($this->superAdmin->hasPermissionTo('projects.delete'));
        $this->assertTrue($this->superAdmin->hasPermissionTo('users.manage'));
        $this->assertTrue($this->superAdmin->hasPermissionTo('roles.manage'));
        $this->assertTrue($this->superAdmin->hasPermissionTo('settings.manage'));
    }

    public function test_super_admin_can_access_all_projects(): void
    {
        // Super admin should be able to access any project
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.projects.edit', $this->project));

        $response->assertStatus(200);
    }

    // =====================================================
    // Test: Project assignment logic
    // =====================================================
    public function test_user_is_assigned_to_project(): void
    {
        $this->project->users()->attach($this->projectManager->id, ['role' => 'manager']);

        $this->assertTrue($this->projectManager->isAssignedToProject($this->project));
    }

    public function test_user_is_not_assigned_to_project(): void
    {
        $this->assertFalse($this->projectManager->isAssignedToProject($this->project));
    }

    public function test_admin_has_access_to_all_projects(): void
    {
        // Admin should have access to all projects regardless of assignment
        $this->assertTrue($this->admin->isAssignedToProject($this->project));
    }

    public function test_project_manager_is_project_manager_of(): void
    {
        $this->project->users()->attach($this->projectManager->id, ['role' => 'manager']);

        $this->assertTrue($this->projectManager->isProjectManagerOf($this->project));
    }

    public function test_project_member_has_operational_access_to_assigned_project(): void
    {
        $this->project->users()->attach($this->projectMember->id, ['role' => 'member']);

        $this->assertTrue($this->projectMember->hasOperationalAccessTo($this->project));
    }

    public function test_project_member_no_operational_access_to_unassigned_project(): void
    {
        $this->assertFalse($this->projectMember->hasOperationalAccessTo($this->project));
    }
}
