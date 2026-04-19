<?php

namespace Tests\Unit\Policies;

use App\Domain\Master\Models\Project;
use App\Models\User;
use App\Policies\ProjectPolicy;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProjectPolicyTest extends TestCase
{
    private ProjectPolicy $policy;

    private Project $project;

    private User $superAdmin;

    private User $admin;

    private User $projectManager;

    private User $projectMember;

    private User $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new ProjectPolicy;
        $this->superAdmin = User::factory()->create();
        $this->admin = User::factory()->create();
        $this->projectManager = User::factory()->create();
        $this->projectMember = User::factory()->create();
        $this->viewer = User::factory()->create();

        $this->superAdmin->assignRole('super_admin');
        $this->admin->assignRole('admin');
        $this->projectManager->assignRole('project_manager');
        $this->projectMember->assignRole('project_member');
        $this->viewer->assignRole('viewer');

        $this->project = Project::make([
            'id' => (string) Str::uuid(),
            'name' => 'Test Project',
            'code' => 'PRJ-POL',
            'created_by' => $this->superAdmin->id,
        ]);
        $this->project->save();
    }

    public function test_view_any_allowed_for_admin(): void
    {
        $this->superAdmin->givePermissionTo('projects.view');

        $result = $this->policy->viewAny($this->superAdmin);

        $this->assertTrue($result);
    }

    public function test_view_allowed_for_project_member(): void
    {
        $this->projectMember->givePermissionTo('projects.view');
        $this->projectMember->assignedProjects()->attach($this->project->id, ['role' => 'project_member']);

        $result = $this->policy->view($this->projectMember, $this->project);

        $this->assertTrue($result);
    }

    public function test_update_requires_proper_permission(): void
    {
        $this->projectManager->givePermissionTo('projects.update');
        $this->projectManager->assignedProjects()->attach($this->project->id, ['role' => 'project_manager']);

        $result = $this->policy->update($this->projectManager, $this->project);

        $this->assertTrue($result);
    }

    public function test_delete_restricted_to_admin(): void
    {
        $this->admin->givePermissionTo('projects.delete');

        $result = $this->policy->delete($this->admin, $this->project);

        $this->assertTrue($result);

        $result = $this->policy->delete($this->projectManager, $this->project);

        $this->assertFalse($result);
    }

    public function test_view_other_project_requires_global_permission(): void
    {
        $otherProject = Project::make([
            'id' => (string) Str::uuid(),
            'name' => 'Other Project',
            'code' => 'PRJ-OTH',
            'created_by' => $this->superAdmin->id,
        ]);
        $otherProject->save();

        $this->projectManager->givePermissionTo('projects.view');
        $this->projectManager->assignedProjects()->attach($this->project->id, ['role' => 'project_manager']);

        $result = $this->policy->view($this->projectManager, $otherProject);

        $this->assertFalse($result);
    }
}
