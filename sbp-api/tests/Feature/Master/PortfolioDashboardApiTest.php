<?php

namespace Tests\Feature\Master;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PortfolioDashboardApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_portfolio_dashboard_counts_and_classification_are_correct(): void
    {
        $excellentProjectId = $this->seedProjectWithDashboardData(1000, 100, 100, 500);
        $dangerProjectId = $this->seedProjectWithDashboardData(1000, 100, 50, 100);
        $warningProjectId = $this->seedProjectWithDashboardData(1000, 100, 95, 100);
        [, $notStartedProjectId] = $this->seedProjectOnly();

        $response = $this->getJson('/api/dashboard/portfolio');

        $response->assertOk()->assertJsonStructure([
            'summary' => [
                'total_projects',
                'active_projects',
                'completed_projects',
                'total_budget',
                'total_actual_cost',
                'average_progress',
                'average_spi',
                'average_spi_label',
                'average_cpi',
            ],
            'health' => ['not_started', 'excellent', 'warning', 'danger'],
            'projects' => [
                '*' => [
                    'project_id',
                    'progress_percent',
                    'spi',
                    'cpi',
                    'cpi_label',
                    'status',
                    'health',
                    'risk_score',
                    'risk_level',
                    'risk_factors',
                    'recommendations',
                    'priority_score',
                    'top_recommendation',
                    'action_plan' => ['week_1', 'week_2', 'week_3'],
                ],
            ],
            'most_critical_project' => [
                'project_id',
                'progress_percent',
                'spi',
                'cpi',
                'cpi_label',
                'status',
                'health',
                'risk_score',
                'risk_level',
                'risk_factors',
                'recommendations',
                'priority_score',
                'top_recommendation',
                'action_plan' => ['week_1', 'week_2', 'week_3'],
            ],
            'portfolio_health' => ['status', 'message', 'avg_spi'],
            'portfolio_trend' => ['danger_change', 'spi_change', 'progress_change', 'insight'],
            'top_risk_projects' => [
                '*' => [
                    'project_id',
                    'progress_percent',
                    'spi',
                    'cpi',
                    'cpi_label',
                    'status',
                    'health',
                    'risk_score',
                    'risk_level',
                    'risk_factors',
                    'recommendations',
                    'priority_score',
                    'top_recommendation',
                    'action_plan' => ['week_1', 'week_2', 'week_3'],
                ],
            ],
            'priority_actions' => [
                '*' => [
                    'project_id',
                    'progress_percent',
                    'spi',
                    'cpi',
                    'cpi_label',
                    'status',
                    'health',
                    'risk_score',
                    'risk_level',
                    'risk_factors',
                    'recommendations',
                    'priority_score',
                    'top_recommendation',
                    'action_plan' => ['week_1', 'week_2', 'week_3'],
                ],
            ],
        ]);

        $response
            ->assertJsonPath('summary.total_projects', 4)
            ->assertJsonPath('summary.active_projects', 2)
            ->assertJsonPath('summary.completed_projects', 1)
            ->assertJsonPath('summary.total_budget', 3000.0)
            ->assertJsonPath('summary.total_actual_cost', 700.0)
            ->assertJsonPath('health.not_started', 1)
            ->assertJsonPath('health.excellent', 1)
            ->assertJsonPath('health.warning', 1)
            ->assertJsonPath('health.danger', 1);

        $this->assertNotNull($response->json('summary.average_progress'));
        $this->assertNotNull($response->json('summary.average_spi'));
        $this->assertNotNull($response->json('summary.average_cpi'));
        $this->assertSame('Warning', $response->json('summary.average_spi_label'));
        $this->assertSame('Warning', $response->json('portfolio_health.status'));
        $this->assertSame(0.8167, $response->json('portfolio_health.avg_spi'));
        $this->assertSame(0, $response->json('portfolio_trend.danger_change'));
        $this->assertSame(0.0, $response->json('portfolio_trend.spi_change'));
        $this->assertSame(0.0, $response->json('portfolio_trend.progress_change'));
        $this->assertSame('stable', $response->json('portfolio_trend.insight'));

        $projects = collect($response->json('projects'))->keyBy('project_id');
        $projectOrder = collect($response->json('projects'))->pluck('health')->all();
        $topRiskProjectIds = collect($response->json('top_risk_projects'))->pluck('project_id')->all();

        $this->assertSame('excellent', $projects[$excellentProjectId]['health']);
        $this->assertSame('completed', $projects[$excellentProjectId]['status']);

        $this->assertSame('danger', $projects[$dangerProjectId]['health']);
        $this->assertSame('in_progress', $projects[$dangerProjectId]['status']);
        $this->assertSame('high', $projects[$dangerProjectId]['risk_level']);
        $this->assertNotEmpty($projects[$dangerProjectId]['risk_factors']);
        $this->assertNotEmpty($projects[$dangerProjectId]['recommendations']);

        $this->assertSame('warning', $projects[$warningProjectId]['health']);
        $this->assertSame('in_progress', $projects[$warningProjectId]['status']);
        $this->assertSame('low', $projects[$warningProjectId]['risk_level']);
        $this->assertNotEmpty($projects[$warningProjectId]['recommendations']);

        $this->assertSame('not_started', $projects[$notStartedProjectId]['health']);
        $this->assertSame('not_started', $projects[$notStartedProjectId]['status']);
        $this->assertNull($projects[$notStartedProjectId]['cpi']);
        $this->assertSame('No cost data', $projects[$notStartedProjectId]['cpi_label']);
        $this->assertSame('high', $projects[$notStartedProjectId]['risk_level']);
        $this->assertNotEmpty($projects[$notStartedProjectId]['recommendations']);
        $this->assertNotEmpty($projects[$notStartedProjectId]['action_plan']['week_1'] ?? []);
        $this->assertNotEmpty($projects[$notStartedProjectId]['action_plan']['week_2'] ?? []);
        $this->assertNotEmpty($projects[$notStartedProjectId]['action_plan']['week_3'] ?? []);

        $this->assertSame(['not_started', 'danger', 'warning', 'excellent'], $projectOrder);
        $this->assertSame($notStartedProjectId, $response->json('most_critical_project.project_id'));
        $this->assertCount(3, $response->json('top_risk_projects'));
        $this->assertSame([$notStartedProjectId, $dangerProjectId, $warningProjectId], $topRiskProjectIds);

        $projectRiskScores = collect($response->json('projects'))->pluck('risk_score')->all();
        $this->assertSame([65, 55, 20, 0], $projectRiskScores);

        $projectPriorityScores = collect($response->json('projects'))->pluck('priority_score')->all();
        $this->assertSame([165.0, 105.0, 25.0, 0.0], $projectPriorityScores);

        $this->assertSame(
            'Activate schedule recovery plan and allocate additional resources to critical activities.',
            $projects[$notStartedProjectId]['top_recommendation'],
        );
    }

    public function test_portfolio_dashboard_handles_zero_values_without_division_errors(): void
    {
        $this->seedProjectOnly();
        $this->seedProjectWithDashboardData(0, 100, 90, 0);

        $response = $this->getJson('/api/dashboard/portfolio');

        $response->assertOk()
            ->assertJsonPath('summary.total_projects', 2)
            ->assertJsonPath('summary.total_budget', 0.0)
            ->assertJsonPath('summary.total_actual_cost', 0.0)
            ->assertJsonPath('health.not_started', 2)
            ->assertJsonPath('health.warning', 0);

        $projects = collect($response->json('projects'))->keyBy('project_id');

        foreach ($projects as $project) {
            $this->assertIsNumeric($project['spi']);
            $this->assertContains($project['health'], ['not_started', 'excellent', 'warning', 'danger']);
            $this->assertContains($project['status'], ['not_started', 'in_progress', 'completed']);
        }

        foreach ($projects as $project) {
            if ((float) ($project['cpi'] ?? 0) === 0.0 && $project['cpi'] === null) {
                $this->assertSame('No cost data', $project['cpi_label']);
            }
        }
    }

    private function seedProjectWithDashboardData(
        float $rapTotal,
        float $plannedVolume,
        float $actualVolume,
        float $journalDebit,
    ): string {
        [$user, $projectId] = $this->seedProjectOnly();

        $rapHeaderId = (string) Str::uuid();
        DB::table('rap_headers')->insert([
            'id' => $rapHeaderId,
            'project_id' => $projectId,
            'version' => 1,
            'revision_number' => 0,
            'status' => 'draft',
            'total_value' => $rapTotal,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rapItemId = (string) Str::uuid();
        DB::table('rap_items')->insert([
            'id' => $rapItemId,
            'rap_header_id' => $rapHeaderId,
            'parent_id' => null,
            'code' => 'P.1',
            'description' => 'Portfolio dashboard item',
            'unit' => 'm3',
            'volume_planned' => $plannedVolume,
            'sort_order' => 1,
            'level' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dailyReportId = (string) Str::uuid();
        DB::table('daily_reports')->insert([
            'id' => $dailyReportId,
            'project_id' => $projectId,
            'report_date' => '2026-04-20',
            'shift' => 'day',
            'weather' => 'clear',
            'weather_impact' => 'none',
            'created_by' => $user->id,
            'status' => 'draft',
            'approval_level' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('daily_report_work_items')->insert([
            'id' => (string) Str::uuid(),
            'daily_report_id' => $dailyReportId,
            'rap_item_id' => $rapItemId,
            'volume_planned' => $plannedVolume,
            'volume_actual' => $actualVolume,
            'deviation' => $actualVolume - $plannedVolume,
            'cumulative_volume' => $actualVolume,
            'labor_count' => null,
            'calculation_result' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($journalDebit > 0) {
            $coaId = (string) Str::uuid();
            DB::table('coa')->insert([
                'id' => $coaId,
                'code' => '5'.substr(str_replace('-', '', Str::uuid()->toString()), 0, 3),
                'name' => 'Beban Portfolio',
                'parent_id' => null,
                'type' => 'expense',
                'normal_balance' => 'debit',
                'level' => 1,
                'is_active' => true,
            ]);

            $journalEntryId = (string) Str::uuid();
            DB::table('journal_entries')->insert([
                'id' => $journalEntryId,
                'journal_code' => 'JE-'.now()->format('Ymd').'-'.substr(str_replace('-', '', Str::uuid()->toString()), 0, 3),
                'journal_date' => '2026-04-20',
                'description' => 'Portfolio dashboard journal',
                'reference_type' => 'daily_report',
                'reference_id' => $dailyReportId,
                'source' => 'auto',
                'posted' => false,
                'fiscal_month' => 4,
                'fiscal_year' => 2026,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('journal_lines')->insert([
                'id' => (string) Str::uuid(),
                'journal_entry_id' => $journalEntryId,
                'coa_id' => $coaId,
                'dr_amount' => $journalDebit,
                'cr_amount' => 0,
                'project_id' => $projectId,
                'quarry_id' => null,
                'description' => 'Portfolio dashboard actual cost line',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $projectId;
    }

    /**
     * @return array{0: User, 1: string}
     */
    private function seedProjectOnly(): array
    {
        $user = User::query()->create([
            'name' => 'Portfolio Dashboard Tester',
            'email' => sprintf('portfolio-dashboard-%s@example.com', Str::uuid()->toString()),
            'password' => 'secret123',
        ]);

        $projectId = (string) Str::uuid();
        DB::table('projects')->insert([
            'id' => $projectId,
            'name' => 'Portfolio Project '.substr($projectId, 0, 8),
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$user, $projectId];
    }
}
