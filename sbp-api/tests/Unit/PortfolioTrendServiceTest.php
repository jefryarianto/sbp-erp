<?php

namespace Tests\Unit;

use App\Domain\Master\Models\PortfolioSnapshot;
use App\Domain\Master\Services\PortfolioTrendService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PortfolioTrendServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_stable_when_snapshots_are_not_enough(): void
    {
        PortfolioSnapshot::query()->create([
            'snapshot_date' => '2026-04-12',
            'total_projects' => 10,
            'active_projects' => 8,
            'completed_projects' => 2,
            'not_started' => 0,
            'excellent' => 3,
            'warning' => 4,
            'danger' => 3,
            'avg_spi' => 0.95,
            'avg_cpi' => 0.97,
            'avg_progress' => 62.50,
        ]);

        $result = app(PortfolioTrendService::class)->compareLatestVsPrevious();

        $this->assertSame(0, $result['danger_change']);
        $this->assertSame(0.0, $result['spi_change']);
        $this->assertSame(0.0, $result['progress_change']);
        $this->assertSame('stable', $result['insight']);
        $this->assertNull($result['latest_snapshot']);
        $this->assertNull($result['previous_snapshot']);
    }

    public function test_it_calculates_changes_and_insight_from_latest_two_snapshots(): void
    {
        PortfolioSnapshot::query()->create([
            'snapshot_date' => '2026-04-11',
            'total_projects' => 10,
            'active_projects' => 8,
            'completed_projects' => 2,
            'not_started' => 0,
            'excellent' => 3,
            'warning' => 4,
            'danger' => 3,
            'avg_spi' => 0.95,
            'avg_cpi' => 0.97,
            'avg_progress' => 62.50,
        ]);

        PortfolioSnapshot::query()->create([
            'snapshot_date' => '2026-04-12',
            'total_projects' => 10,
            'active_projects' => 7,
            'completed_projects' => 3,
            'not_started' => 0,
            'excellent' => 4,
            'warning' => 4,
            'danger' => 2,
            'avg_spi' => 0.98,
            'avg_cpi' => 1.01,
            'avg_progress' => 66.00,
        ]);

        $result = app(PortfolioTrendService::class)->compareLatestVsPrevious();

        $this->assertSame(-1, $result['danger_change']);
        $this->assertSame(0.03, $result['spi_change']);
        $this->assertSame(3.5, $result['progress_change']);
        $this->assertSame('performance improving', $result['insight']);
        $this->assertSame('2026-04-12', $result['latest_snapshot']['snapshot_date'] ?? null);
        $this->assertSame('2026-04-11', $result['previous_snapshot']['snapshot_date'] ?? null);
    }

    public function test_it_returns_stable_when_portfolio_snapshots_table_is_missing(): void
    {
        Schema::drop('portfolio_snapshots');

        $result = app(PortfolioTrendService::class)->compareLatestVsPrevious();

        $this->assertSame(0, $result['danger_change']);
        $this->assertSame(0.0, $result['spi_change']);
        $this->assertSame(0.0, $result['progress_change']);
        $this->assertSame('stable', $result['insight']);
        $this->assertNull($result['latest_snapshot']);
        $this->assertNull($result['previous_snapshot']);
    }
}
