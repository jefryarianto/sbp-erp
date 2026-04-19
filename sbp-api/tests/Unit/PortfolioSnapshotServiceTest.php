<?php

namespace Tests\Unit;

use App\Domain\Master\Services\PortfolioSnapshotService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PortfolioSnapshotServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_stores_daily_portfolio_snapshot(): void
    {
        $snapshot = app(PortfolioSnapshotService::class)->storeDailySnapshot('2026-04-13');

        $this->assertSame('2026-04-13', (string) $snapshot->snapshot_date);

        $this->assertDatabaseHas('portfolio_snapshots', [
            'snapshot_date' => '2026-04-13',
            'total_projects' => 0,
            'active_projects' => 0,
            'completed_projects' => 0,
            'not_started' => 0,
            'excellent' => 0,
            'warning' => 0,
            'danger' => 0,
            'avg_spi' => 0,
            'avg_cpi' => null,
            'avg_progress' => 0,
        ]);
    }

    public function test_it_upserts_snapshot_for_same_date(): void
    {
        $this->createProject('Snapshot Project A');

        app(PortfolioSnapshotService::class)->storeDailySnapshot('2026-04-13');

        $this->createProject('Snapshot Project B');

        app(PortfolioSnapshotService::class)->storeDailySnapshot('2026-04-13');

        $this->assertDatabaseCount('portfolio_snapshots', 1);
        $this->assertDatabaseHas('portfolio_snapshots', [
            'snapshot_date' => '2026-04-13',
            'total_projects' => 2,
            'not_started' => 2,
        ]);
    }

    private function createProject(string $name): string
    {
        $user = User::query()->create([
            'name' => 'Snapshot Tester',
            'email' => sprintf('snapshot-%s@example.com', Str::uuid()->toString()),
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
