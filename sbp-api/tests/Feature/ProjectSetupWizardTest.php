<?php

namespace Tests\Feature;

use App\Domain\Master\Models\Project;
use App\Models\ProjectSetupDraft;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProjectSetupWizardTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function user_can_save_draft_in_step_1()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test('project-setup-wizard')
            ->set('name', 'Proyek Test')
            ->set('code', 'PRJ-001')
            ->call('autoSaveDraft');

        $this->assertDatabaseHas('project_setup_drafts', [
            'user_id' => $user->id,
            'current_step' => 1,
        ]);

        $draft = ProjectSetupDraft::first();
        $this->assertEquals('Proyek Test', $draft->data['name']);
        $this->assertEquals('PRJ-001', $draft->data['code']);
    }

    /** @test */
    public function user_can_resume_saved_draft()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        ProjectSetupDraft::create([
            'user_id' => $user->id,
            'current_step' => 2,
            'data' => [
                'name' => 'Proyek Draft',
                'code' => 'PRJ-002',
            ],
            'last_saved_at' => now(),
        ]);

        Livewire::test('project-setup-wizard')
            ->assertSet('name', 'Proyek Draft')
            ->assertSet('code', 'PRJ-002')
            ->assertSet('currentStep', 2);
    }

    /** @test */
    public function cannot_access_other_user_draft()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        ProjectSetupDraft::create([
            'user_id' => $user1->id,
            'current_step' => 1,
            'data' => ['name' => 'Proyek Rahasia'],
        ]);

        $this->actingAs($user2);

        Livewire::test('project-setup-wizard')
            ->assertSet('name', '')
            ->assertSet('currentStep', 1);
    }

    /** @test */
    public function no_duplicate_draft_per_user()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        ProjectSetupDraft::create([
            'user_id' => $user->id,
            'current_step' => 1,
            'data' => ['name' => 'Draft Lama'],
        ]);

        Livewire::test('project-setup-wizard')
            ->set('name', 'Draft Baru')
            ->call('saveDraft');

        $this->assertCount(1, ProjectSetupDraft::where('user_id', $user->id)->get());
    }

    /** @test */
    public function draft_is_deleted_after_successfull_creation()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test('project-setup-wizard')
            ->set('name', 'Proyek Final')
            ->set('code', 'PRJ-FINAL')
            ->set('start_date', now()->addDay()->toDateString())
            ->set('end_date', now()->addMonth()->toDateString())
            ->call('submit');

        $this->assertDatabaseHas('projects', [
            'name' => 'Proyek Final',
            'code' => 'PRJ-FINAL',
        ]);

        $this->assertDatabaseMissing('project_setup_drafts', [
            'user_id' => $user->id,
        ]);
    }
}