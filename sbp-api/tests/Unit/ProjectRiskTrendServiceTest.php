<?php

namespace Tests\Unit;

use App\Domain\Master\Models\ProjectRiskSnapshot;
use App\Domain\Master\Services\ProjectRiskTrendService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProjectRiskTrendServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_ordered_trend_and_insight_for_increasing_risk(): void
    {
        $projectId = (string) Str::uuid();
        $this->createProject($projectId);

        ProjectRiskSnapshot::query()->create([
            'project_id' => $projectId,
            'snapshot_date' => '2026-04-11',
            'progress_percent' => 10,
            'spi' => 0.95,
            'cpi' => 0.98,
            'risk_score' => 20,
            'risk_level' => 'low',
            'status' => 'in_progress',
        ]);

        ProjectRiskSnapshot::query()->create([
            'project_id' => $projectId,
            'snapshot_date' => '2026-04-12',
            'progress_percent' => 12,
            'spi' => 0.90,
            'cpi' => 0.95,
            'risk_score' => 35,
            'risk_level' => 'moderate',
            'status' => 'in_progress',
        ]);

        $result = app(ProjectRiskTrendService::class)->getProjectRiskTrend($projectId);

        $this->assertSame($projectId, $result['project_id']);
        $this->assertCount(2, $result['trend']);
        $this->assertSame('2026-04-11', $result['trend'][0]['snapshot_date']);
        $this->assertSame('2026-04-12', $result['trend'][1]['snapshot_date']);
        $this->assertSame(15.0, $result['change']);
        $this->assertSame('risk increasing', $result['insight']);
        $this->assertSame('danger', $result['risk_alert_level']);
        $this->assertSame('Risk increased sharply by 15.00 points', $result['risk_alert_message']);
    }

    public function test_it_returns_null_change_when_only_one_snapshot_exists(): void
    {
        $projectId = (string) Str::uuid();
        $this->createProject($projectId);

        ProjectRiskSnapshot::query()->create([
            'project_id' => $projectId,
            'snapshot_date' => '2026-04-12',
            'progress_percent' => 10,
            'spi' => 0.95,
            'cpi' => 0.98,
            'risk_score' => 20,
            'risk_level' => 'low',
            'status' => 'in_progress',
        ]);

        $result = app(ProjectRiskTrendService::class)->getProjectRiskTrend($projectId);

        $this->assertNull($result['change']);
        $this->assertSame('stable', $result['insight']);
        $this->assertNull($result['risk_alert_level']);
        $this->assertNull($result['risk_alert_message']);
    }

    public function test_it_returns_good_alert_when_risk_is_improving(): void
    {
        $projectId = (string) Str::uuid();
        $this->createProject($projectId);

        ProjectRiskSnapshot::query()->create([
            'project_id' => $projectId,
            'snapshot_date' => '2026-04-11',
            'progress_percent' => 10,
            'spi' => 0.80,
            'cpi' => 0.85,
            'risk_score' => 50,
            'risk_level' => 'high',
            'status' => 'in_progress',
        ]);

        ProjectRiskSnapshot::query()->create([
            'project_id' => $projectId,
            'snapshot_date' => '2026-04-12',
            'progress_percent' => 12,
            'spi' => 0.92,
            'cpi' => 0.96,
            'risk_score' => 40,
            'risk_level' => 'moderate',
            'status' => 'in_progress',
        ]);

        $result = app(ProjectRiskTrendService::class)->getProjectRiskTrend($projectId);

        $this->assertSame(-10.0, $result['change']);
        $this->assertSame('good', $result['risk_alert_level']);
        $this->assertSame('Risk improved by 10.00 points', $result['risk_alert_message']);
    }

    public function test_it_returns_warning_alert_when_risk_increase_is_moderate(): void
    {
        $projectId = (string) Str::uuid();
        $this->createProject($projectId);

        ProjectRiskSnapshot::query()->create([
            'project_id' => $projectId,
            'snapshot_date' => '2026-04-11',
            'progress_percent' => 20,
            'spi' => 0.90,
            'cpi' => 0.92,
            'risk_score' => 40,
            'risk_level' => 'moderate',
            'status' => 'in_progress',
        ]);

        ProjectRiskSnapshot::query()->create([
            'project_id' => $projectId,
            'snapshot_date' => '2026-04-12',
            'progress_percent' => 22,
            'spi' => 0.86,
            'cpi' => 0.90,
            'risk_score' => 49,
            'risk_level' => 'moderate',
            'status' => 'in_progress',
        ]);

        $result = app(ProjectRiskTrendService::class)->getProjectRiskTrend($projectId);

        $this->assertSame(9.0, $result['change']);
        $this->assertSame('warning', $result['risk_alert_level']);
        $this->assertSame('Risk increased by 9.00 points', $result['risk_alert_message']);
    }

    public function test_it_returns_neutral_alert_when_risk_is_stable(): void
    {
        $projectId = (string) Str::uuid();
        $this->createProject($projectId);

        ProjectRiskSnapshot::query()->create([
            'project_id' => $projectId,
            'snapshot_date' => '2026-04-11',
            'progress_percent' => 30,
            'spi' => 0.95,
            'cpi' => 1.00,
            'risk_score' => 35,
            'risk_level' => 'moderate',
            'status' => 'in_progress',
        ]);

        ProjectRiskSnapshot::query()->create([
            'project_id' => $projectId,
            'snapshot_date' => '2026-04-12',
            'progress_percent' => 33,
            'spi' => 0.96,
            'cpi' => 1.01,
            'risk_score' => 35,
            'risk_level' => 'moderate',
            'status' => 'in_progress',
        ]);

        $result = app(ProjectRiskTrendService::class)->getProjectRiskTrend($projectId);

        $this->assertSame(0.0, $result['change']);
        $this->assertSame('neutral', $result['risk_alert_level']);
        $this->assertSame('Risk remains stable', $result['risk_alert_message']);
    }

    public function test_it_returns_significant_good_alert_when_risk_drop_is_large(): void
    {
        $projectId = (string) Str::uuid();
        $this->createProject($projectId);

        ProjectRiskSnapshot::query()->create([
            'project_id' => $projectId,
            'snapshot_date' => '2026-04-11',
            'progress_percent' => 25,
            'spi' => 0.78,
            'cpi' => 0.82,
            'risk_score' => 70,
            'risk_level' => 'high',
            'status' => 'in_progress',
        ]);

        ProjectRiskSnapshot::query()->create([
            'project_id' => $projectId,
            'snapshot_date' => '2026-04-12',
            'progress_percent' => 31,
            'spi' => 0.95,
            'cpi' => 0.98,
            'risk_score' => 54,
            'risk_level' => 'high',
            'status' => 'in_progress',
        ]);

        $result = app(ProjectRiskTrendService::class)->getProjectRiskTrend($projectId);

        $this->assertSame(-16.0, $result['change']);
        $this->assertSame('good', $result['risk_alert_level']);
        $this->assertSame('Risk improved significantly by 16.00 points', $result['risk_alert_message']);
    }

    private function createProject(string $projectId): void
    {
        $user = User::query()->create([
            'name' => 'Risk Trend Tester',
            'email' => sprintf('risk-trend-%s@example.com', Str::uuid()->toString()),
            'password' => 'secret123',
        ]);

        DB::table('projects')->insert([
            'id' => $projectId,
            'name' => 'Risk Trend Project',
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
