<?php

namespace Tests\Unit;

use App\Domain\Master\Services\ProjectRiskSnapshotService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProjectRiskSnapshotServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_stores_snapshot_for_each_project(): void
    {
        $projectA = $this->createProject('Risk Snapshot A');
        $projectB = $this->createProject('Risk Snapshot B');

        $stored = app(ProjectRiskSnapshotService::class)->storeDailySnapshots('2026-04-13');

        $this->assertSame(2, $stored);
        $this->assertDatabaseCount('project_risk_snapshots', 2);
        $this->assertDatabaseHas('project_risk_snapshots', [
            'project_id' => $projectA,
            'snapshot_date' => '2026-04-13',
            'status' => 'not_started',
        ]);
        $this->assertDatabaseHas('project_risk_snapshots', [
            'project_id' => $projectB,
            'snapshot_date' => '2026-04-13',
            'status' => 'not_started',
        ]);
    }

    public function test_it_upserts_snapshot_on_same_date(): void
    {
        $projectId = $this->createProject('Risk Snapshot Upsert');

        app(ProjectRiskSnapshotService::class)->storeDailySnapshots('2026-04-13');
        app(ProjectRiskSnapshotService::class)->storeDailySnapshots('2026-04-13');

        $this->assertDatabaseCount('project_risk_snapshots', 1);
        $this->assertDatabaseHas('project_risk_snapshots', [
            'project_id' => $projectId,
            'snapshot_date' => '2026-04-13',
        ]);
    }

    private function createProject(string $name): string
    {
        $user = User::query()->create([
            'name' => 'Project Risk Snapshot Tester',
            'email' => sprintf('project-risk-snapshot-%s@example.com', Str::uuid()->toString()),
            'password' => 'secret123',
        ]);

        $projectId = (string) Str::uuid();
        DB::table('projects')->insert([
            'id' => $projectId,
            'name' => $name,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $projectId;
    }
}
