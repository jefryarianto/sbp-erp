<?php

namespace Tests\Feature\Master;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CreateProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_can_be_created_via_api(): void
    {
        $user = User::query()->create([
            'name' => 'Project Creator',
            'email' => sprintf('project-creator-%s@example.com', Str::uuid()->toString()),
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/projects', [
            'name' => 'Project Postman Flow',
            'created_by' => $user->id,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('name', 'Project Postman Flow')
            ->assertJsonPath('created_by', $user->id)
            ->assertJsonPath('creator.id', $user->id);

        $this->assertDatabaseHas('projects', [
            'name' => 'Project Postman Flow',
            'created_by' => $user->id,
        ]);
    }
}
