<?php

namespace Tests\Feature\Master;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProjectDashboardApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_returns_expected_structure(): void
    {
        [$projectId] = $this->seedDashboardDataSet();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk()->assertJsonStructure([
            'project_id',
            'rap_total',
            'actual_cost',
            'progress_raw',
            'progress_percent',
            'remaining_budget',
            'cost_variance',
            'spi',
            'cpi',
            'spi_label',
            'cpi_label',
            'project_health' => ['status', 'tone', 'message'],
            'cost_breakdown' => ['material', 'labor', 'equipment'],
            'alerts' => [
                '*' => ['type', 'level', 'message'],
            ],
            'prediction' => ['delay_gap', 'delay_risk', 'message'],
            'predictive_insight' => ['delay_risk', 'message'],
            'recommendations',
        ]);
    }

    public function test_dashboard_values_are_numeric(): void
    {
        [$projectId] = $this->seedDashboardDataSet();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");
        $response->assertOk();

        $payload = $response->json();

        $this->assertIsString($payload['project_id']);
        $this->assertIsNumeric($payload['rap_total']);
        $this->assertIsNumeric($payload['actual_cost']);
        $this->assertIsNumeric($payload['progress_raw']);
        $this->assertIsNumeric($payload['progress_percent']);
        $this->assertIsNumeric($payload['remaining_budget']);
        $this->assertIsNumeric($payload['cost_variance']);
        $this->assertIsNumeric($payload['spi']);
        $this->assertIsNumeric($payload['cpi']);

        $response
            ->assertJsonPath('rap_total', 1000)
            ->assertJsonPath('actual_cost', 300)
            ->assertJsonPath('progress_raw', 8)
            ->assertJsonPath('progress_percent', 8)
            ->assertJsonPath('remaining_budget', 700)
            ->assertJsonPath('cost_variance', 700)
            ->assertJsonPath('spi', 0.08)
            ->assertJsonPath('cpi', 0.2667);
    }

    public function test_dashboard_does_not_crash_when_data_is_missing(): void
    {
        [, $projectId] = $this->seedProjectOnly();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk()
            ->assertJsonPath('rap_total', 0)
            ->assertJsonPath('actual_cost', 0)
            ->assertJsonPath('progress_raw', 0)
            ->assertJsonPath('progress_percent', 0)
            ->assertJsonPath('remaining_budget', 0)
            ->assertJsonPath('cost_variance', 0)
            ->assertJsonPath('spi', 0)
            ->assertJsonPath('cpi', 0)
            ->assertJsonPath('warning', 'No RAP data found for this project');
    }

    public function test_alerts_appear_when_cpi_is_below_point_nine(): void
    {
        [$projectId] = $this->seedDashboardDataSet();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk();

        $costAlert = collect($response->json('alerts'))->firstWhere('type', 'cost');

        $this->assertNotNull($costAlert);
        $this->assertSame('danger', $costAlert['level']);
        $this->assertStringContainsString('CPI 0.2667', $costAlert['message']);
    }

    public function test_alerts_appear_when_spi_is_below_zero_point_eight(): void
    {
        [$projectId] = $this->seedDashboardDataSet();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk();

        $progressAlert = collect($response->json('alerts'))->firstWhere('type', 'progress');

        $this->assertNotNull($progressAlert);
        $this->assertSame('danger', $progressAlert['level']);
        $this->assertStringContainsString('SPI 0.0800', $progressAlert['message']);
    }

    public function test_dashboard_includes_metric_labels_and_project_health(): void
    {
        [$projectId] = $this->seedDashboardDataSetWithValidHighCpi();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk()
            ->assertJsonPath('spi', 1)
            ->assertJsonPath('spi_label', 'On Schedule')
            ->assertJsonPath('cpi', 20)
            ->assertJsonPath('cpi_label', 'Very Efficient')
            ->assertJsonPath('cpi_note', 'Very High (check cost completeness)')
            ->assertJsonPath('project_health.status', 'Excellent');
    }

    public function test_predictive_insight_returns_high_delay_risk(): void
    {
        [$projectId] = $this->seedDashboardDataSet();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk()
            ->assertJsonPath('predictive_insight.delay_risk', 'high')
            ->assertJsonPath('prediction.delay_risk', 'high')
            ->assertJsonPath('prediction.message', 'Project is significantly behind schedule');

        $this->assertSame(92.0, (float) $response->json('prediction.delay_gap'));
    }

    public function test_predictive_insight_returns_medium_delay_risk(): void
    {
        [$projectId] = $this->seedDashboardDataSetWithMediumDelayGap();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk()
            ->assertJsonPath('predictive_insight.delay_risk', 'medium')
            ->assertJsonPath('prediction.delay_risk', 'medium')
            ->assertJsonPath('prediction.message', 'Project is slightly behind schedule');

        $this->assertSame(15.0, (float) $response->json('prediction.delay_gap'));
    }

    public function test_predictive_insight_returns_low_delay_risk(): void
    {
        [$projectId] = $this->seedDashboardDataSetWithValidHighCpi();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk()
            ->assertJsonPath('predictive_insight.delay_risk', 'low')
            ->assertJsonPath('prediction.delay_risk', 'low')
            ->assertJsonPath('prediction.message', 'Project progress is within acceptable range');
    }

    public function test_recommendations_include_delay_and_over_budget_when_spi_and_cpi_are_low(): void
    {
        [$projectId] = $this->seedDashboardDataSet();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");
        $response->assertOk();

        $recommendations = $response->json('recommendations');

        $this->assertIsArray($recommendations);
        $this->assertCount(2, $recommendations);
        $this->assertSame('Project is delayed, consider adding field resources or revising execution plan', (string) $recommendations[0]);
        $this->assertSame('Project is over budget, review major cost drivers', (string) $recommendations[1]);
    }

    public function test_recommendations_include_cost_anomaly_when_cpi_is_above_two(): void
    {
        [$projectId] = $this->seedDashboardDataSetWithValidHighCpi();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");
        $response->assertOk();

        $recommendations = $response->json('recommendations');

        $this->assertIsArray($recommendations);
        $this->assertCount(1, $recommendations);
        $this->assertSame('Cost efficiency is unusually high, review cost completeness and data quality', (string) $recommendations[0]);
    }

    public function test_alerts_array_always_exists(): void
    {
        [, $projectId] = $this->seedProjectOnly();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");
        $response->assertOk();

        $this->assertIsArray($response->json('alerts'));
    }

    public function test_cost_breakdown_exists_and_values_are_numeric(): void
    {
        [$projectId] = $this->seedDashboardDataSet();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");
        $response->assertOk();

        $response->assertJsonStructure([
            'cost_breakdown' => ['material', 'labor', 'equipment'],
        ]);

        $this->assertIsNumeric($response->json('cost_breakdown.material'));
        $this->assertIsNumeric($response->json('cost_breakdown.labor'));
        $this->assertIsNumeric($response->json('cost_breakdown.equipment'));
    }

    public function test_cost_breakdown_total_matches_actual_cost(): void
    {
        [$projectId] = $this->seedDashboardDataSet();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");
        $response->assertOk();

        $material = (float) $response->json('cost_breakdown.material');
        $labor = (float) $response->json('cost_breakdown.labor');
        $equipment = (float) $response->json('cost_breakdown.equipment');
        $actualCost = (float) $response->json('actual_cost');

        $this->assertEqualsWithDelta($actualCost, $material + $labor + $equipment, 0.0001);
    }

    public function test_dashboard_returns_zero_values_when_no_rap(): void
    {
        [, $projectId] = $this->seedProjectOnly();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk()
            ->assertJsonPath('rap_total', 0)
            ->assertJsonPath('progress_raw', 0)
            ->assertJsonPath('progress_percent', 0)
            ->assertJsonPath('remaining_budget', 0)
            ->assertJsonPath('cost_variance', 0)
            ->assertJsonPath('spi', 0)
            ->assertJsonPath('cpi', 0)
            ->assertJsonPath('warning', 'No RAP data found for this project');
    }

    public function test_progress_never_exceeds_100(): void
    {
        [$projectId] = $this->seedDashboardDataSetWithOverProgress();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk()
            ->assertJsonPath('progress_percent', 100);
    }

    public function test_dashboard_returns_progress_raw(): void
    {
        [$projectId] = $this->seedDashboardDataSetWithOverProgress();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk()
            ->assertJsonPath('progress_raw', 120);
    }

    public function test_dashboard_adds_warning_when_raw_progress_exceeds_100(): void
    {
        [$projectId] = $this->seedDashboardDataSetWithOverProgress();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk()
            ->assertJsonPath('warning', 'Actual volume exceeds planned volume');
    }

    public function test_actual_cost_is_positive_when_journals_exist(): void
    {
        [$projectId] = $this->seedDashboardDataSet();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");
        $response->assertOk();

        $this->assertGreaterThan(0, (float) $response->json('actual_cost'));
    }

    public function test_rap_total_is_positive_when_rap_exists(): void
    {
        [$projectId] = $this->seedDashboardDataSet();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");
        $response->assertOk();

        $this->assertGreaterThan(0, (float) $response->json('rap_total'));
    }

    public function test_dashboard_excludes_data_from_another_project(): void
    {
        [$projectId] = $this->seedDashboardDataSet();
        [, $otherProjectId] = $this->seedProjectOnly();

        $otherRapHeaderId = (string) Str::uuid();
        DB::table('rap_headers')->insert([
            'id' => $otherRapHeaderId,
            'project_id' => $otherProjectId,
            'version' => 1,
            'revision_number' => 0,
            'status' => 'draft',
            'total_value' => 5000,
            'created_by' => DB::table('projects')->where('id', $otherProjectId)->value('created_by'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $otherRapItemId = (string) Str::uuid();
        DB::table('rap_items')->insert([
            'id' => $otherRapItemId,
            'rap_header_id' => $otherRapHeaderId,
            'parent_id' => null,
            'code' => 'B.1',
            'description' => 'Other project item',
            'unit' => 'm3',
            'volume_planned' => 200,
            'sort_order' => 1,
            'level' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $otherDailyReportId = (string) Str::uuid();
        DB::table('daily_reports')->insert([
            'id' => $otherDailyReportId,
            'project_id' => $otherProjectId,
            'report_date' => '2026-04-12',
            'shift' => 'day',
            'weather' => 'clear',
            'weather_impact' => 'none',
            'created_by' => DB::table('projects')->where('id', $otherProjectId)->value('created_by'),
            'status' => 'draft',
            'approval_level' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('daily_report_work_items')->insert([
            'id' => (string) Str::uuid(),
            'daily_report_id' => $otherDailyReportId,
            'rap_item_id' => $otherRapItemId,
            'volume_planned' => 200,
            'volume_actual' => 200,
            'deviation' => 0,
            'cumulative_volume' => 200,
            'labor_count' => null,
            'calculation_result' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $otherCoaId = (string) Str::uuid();
        DB::table('coa')->insert([
            'id' => $otherCoaId,
            'code' => '5109',
            'name' => 'Beban Other',
            'parent_id' => null,
            'type' => 'expense',
            'normal_balance' => 'debit',
            'level' => 1,
            'is_active' => true,
        ]);

        $otherJournalEntryId = (string) Str::uuid();
        DB::table('journal_entries')->insert([
            'id' => $otherJournalEntryId,
            'journal_code' => 'JE-20260412-002',
            'journal_date' => '2026-04-12',
            'description' => 'Other project journal',
            'reference_type' => 'manual',
            'reference_id' => (string) Str::uuid(),
            'source' => 'manual',
            'posted' => false,
            'fiscal_month' => 4,
            'fiscal_year' => 2026,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('journal_lines')->insert([
            'id' => (string) Str::uuid(),
            'journal_entry_id' => $otherJournalEntryId,
            'coa_id' => $otherCoaId,
            'dr_amount' => 9999,
            'cr_amount' => 0,
            'project_id' => $otherProjectId,
            'quarry_id' => null,
            'description' => 'Other project cost line',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk()
            ->assertJsonPath('rap_total', 1000)
            ->assertJsonPath('actual_cost', 300)
            ->assertJsonPath('progress_percent', 8);
    }

    public function test_progress_is_never_100_when_rap_total_is_zero(): void
    {
        [$projectId] = $this->seedDashboardDataSetWithZeroRapTotalAndProgress();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk()
            ->assertJsonPath('rap_total', 0)
            ->assertJsonPath('progress_percent', 0)
            ->assertJsonPath('warning', 'No RAP data found for this project');
    }

    public function test_progress_is_not_100_when_no_work_is_recorded(): void
    {
        [$projectId] = $this->seedDashboardDataSetWithoutWorkProgress();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk()
            ->assertJsonPath('progress_percent', 0)
            ->assertJsonMissingPath('warning');
    }

    public function test_progress_decreases_when_actual_is_small(): void
    {
        [$projectId] = $this->seedDashboardDataSetWithSmallActual();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk()
            ->assertJsonPath('progress_percent', 1)
            ->assertJsonPath('spi', 0.01);
    }

    public function test_progress_is_not_100_unless_actual_reaches_planned(): void
    {
        [$projectId] = $this->seedDashboardDataSetBelowPlannedActual();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");
        $response->assertOk();

        $this->assertLessThan(100.0, (float) $response->json('progress_percent'));
    }

    public function test_progress_ignores_cumulative_volume_and_uses_volume_actual(): void
    {
        [$projectId] = $this->seedDashboardDataSetWithCumulativeMismatch();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk()
            ->assertJsonPath('progress_percent', 1)
            ->assertJsonPath('spi', 0.01);
    }

    public function test_cpi_stays_in_reasonable_range_for_normal_dataset(): void
    {
        [$projectId] = $this->seedDashboardDataSet();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");
        $response->assertOk();

        $cpi = (float) $response->json('cpi');
        $this->assertLessThanOrEqual(10.0, $cpi);
    }

    public function test_cpi_can_be_high_when_earned_value_is_validly_much_higher_than_cost(): void
    {
        [$projectId] = $this->seedDashboardDataSetWithValidHighCpi();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");
        $response->assertOk();

        $cpi = (float) $response->json('cpi');
        $this->assertGreaterThan(10.0, $cpi);
    }

    public function test_all_kpi_are_zero_when_rap_total_is_zero_even_with_cost_and_work(): void
    {
        [$projectId] = $this->seedDashboardDataSetWithZeroRapTotalButWithCostAndWork();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard");

        $response->assertOk()
            ->assertJsonPath('rap_total', 0)
            ->assertJsonPath('progress_percent', 0)
            ->assertJsonPath('remaining_budget', 0)
            ->assertJsonPath('cost_variance', 0)
            ->assertJsonPath('spi', 0)
            ->assertJsonPath('cpi', 0)
            ->assertJsonPath('warning', 'No RAP data found for this project');
    }

    public function test_risk_trend_endpoint_returns_ordered_data_change_and_insight(): void
    {
        [, $projectId] = $this->seedProjectOnly();

        DB::table('project_risk_snapshots')->insert([
            [
                'id' => (string) Str::uuid(),
                'project_id' => $projectId,
                'snapshot_date' => '2026-04-11',
                'progress_percent' => 10,
                'spi' => 0.9000,
                'cpi' => 1.0000,
                'risk_score' => 40,
                'risk_level' => 'moderate',
                'status' => 'in_progress',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'project_id' => $projectId,
                'snapshot_date' => '2026-04-12',
                'progress_percent' => 15,
                'spi' => 0.8500,
                'cpi' => 0.9300,
                'risk_score' => 55,
                'risk_level' => 'high',
                'status' => 'in_progress',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->getJson("/api/projects/{$projectId}/risk-trend");

        $response->assertOk()
            ->assertJsonPath('project_id', $projectId)
            ->assertJsonCount(2, 'trend')
            ->assertJsonPath('trend.0.snapshot_date', '2026-04-11')
            ->assertJsonPath('trend.1.snapshot_date', '2026-04-12')
            ->assertJsonPath('trend.0.risk_score', 40)
            ->assertJsonPath('trend.1.risk_score', 55)
            ->assertJsonPath('change', 15.0)
            ->assertJsonPath('insight', 'risk increasing')
            ->assertJsonPath('risk_alert_level', 'danger')
            ->assertJsonPath('risk_alert_message', 'Risk increased sharply by 15.00 points');
    }

    public function test_risk_trend_endpoint_returns_stable_insight_when_only_one_snapshot_exists(): void
    {
        [, $projectId] = $this->seedProjectOnly();

        DB::table('project_risk_snapshots')->insert([
            'id' => (string) Str::uuid(),
            'project_id' => $projectId,
            'snapshot_date' => '2026-04-12',
            'progress_percent' => 12,
            'spi' => 0.9100,
            'cpi' => 1.0400,
            'risk_score' => 33,
            'risk_level' => 'moderate',
            'status' => 'in_progress',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->getJson("/api/projects/{$projectId}/risk-trend");

        $response->assertOk()
            ->assertJsonPath('project_id', $projectId)
            ->assertJsonCount(1, 'trend')
            ->assertJsonPath('trend.0.snapshot_date', '2026-04-12')
            ->assertJsonPath('change', null)
            ->assertJsonPath('insight', 'stable')
            ->assertJsonPath('risk_alert_level', null)
            ->assertJsonPath('risk_alert_message', null);
    }

    /**
     * @return array{string}
     */
    private function seedDashboardDataSet(): array
    {
        [$user, $projectId] = $this->seedProjectOnly();

        DB::table('rap_headers')->insert([
            'id' => (string) Str::uuid(),
            'project_id' => $projectId,
            'version' => 1,
            'revision_number' => 0,
            'status' => 'draft',
            'total_value' => 1000,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rapItemId = (string) Str::uuid();
        DB::table('rap_items')->insert([
            'id' => $rapItemId,
            'rap_header_id' => DB::table('rap_headers')->where('project_id', $projectId)->value('id'),
            'parent_id' => null,
            'code' => 'A.1',
            'description' => 'Work item dashboard',
            'unit' => 'm3',
            'volume_planned' => 100,
            'sort_order' => 1,
            'level' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dailyReportId = (string) Str::uuid();
        DB::table('daily_reports')->insert([
            'id' => $dailyReportId,
            'project_id' => $projectId,
            'report_date' => '2026-04-11',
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
            'volume_planned' => 10,
            'volume_actual' => 8,
            'deviation' => -2,
            'cumulative_volume' => 8,
            'labor_count' => null,
            'calculation_result' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $coaId = (string) Str::uuid();
        DB::table('coa')->insert([
            'id' => $coaId,
            'code' => '5101',
            'name' => 'Beban Material',
            'parent_id' => null,
            'type' => 'expense',
            'normal_balance' => 'debit',
            'level' => 1,
            'is_active' => true,
        ]);

        $journalEntryId = (string) Str::uuid();
        DB::table('journal_entries')->insert([
            'id' => $journalEntryId,
            'journal_code' => 'JE-20260411-001',
            'journal_date' => '2026-04-11',
            'description' => 'Dashboard test entry',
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
            'dr_amount' => 300,
            'cr_amount' => 0,
            'project_id' => $projectId,
            'quarry_id' => null,
            'description' => 'Dashboard test cost line',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$projectId];
    }

    /**
     * @return array{string}
     */
    private function seedDashboardDataSetWithOverProgress(): array
    {
        [$user, $projectId] = $this->seedProjectOnly();

        $rapHeaderId = (string) Str::uuid();
        DB::table('rap_headers')->insert([
            'id' => $rapHeaderId,
            'project_id' => $projectId,
            'version' => 1,
            'revision_number' => 0,
            'status' => 'draft',
            'total_value' => 1000,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $parentRapItemId = (string) Str::uuid();
        DB::table('rap_items')->insert([
            'id' => $parentRapItemId,
            'rap_header_id' => $rapHeaderId,
            'parent_id' => null,
            'code' => 'A',
            'description' => 'Parent work item',
            'unit' => 'm3',
            'volume_planned' => 100,
            'sort_order' => 1,
            'level' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $leafRapItemId = (string) Str::uuid();
        DB::table('rap_items')->insert([
            'id' => $leafRapItemId,
            'rap_header_id' => $rapHeaderId,
            'parent_id' => $parentRapItemId,
            'code' => 'A.1',
            'description' => 'Leaf work item',
            'unit' => 'm3',
            'volume_planned' => 50,
            'sort_order' => 2,
            'level' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dailyReportId = (string) Str::uuid();
        DB::table('daily_reports')->insert([
            'id' => $dailyReportId,
            'project_id' => $projectId,
            'report_date' => '2026-04-11',
            'shift' => 'day',
            'weather' => 'clear',
            'weather_impact' => 'none',
            'created_by' => $user->id,
            'status' => 'draft',
            'approval_level' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Parent item should be ignored by leaf-only progress query.
        DB::table('daily_report_work_items')->insert([
            'id' => (string) Str::uuid(),
            'daily_report_id' => $dailyReportId,
            'rap_item_id' => $parentRapItemId,
            'volume_planned' => 100,
            'volume_actual' => 100,
            'deviation' => 0,
            'cumulative_volume' => 100,
            'labor_count' => null,
            'calculation_result' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Leaf item has >100% progress; API should cap to 100.
        DB::table('daily_report_work_items')->insert([
            'id' => (string) Str::uuid(),
            'daily_report_id' => $dailyReportId,
            'rap_item_id' => $leafRapItemId,
            'volume_planned' => 10,
            'volume_actual' => 60,
            'deviation' => 50,
            'cumulative_volume' => 60,
            'labor_count' => null,
            'calculation_result' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$projectId];
    }

    /**
     * @return array{string}
     */
    private function seedDashboardDataSetWithZeroRapTotalAndProgress(): array
    {
        [$user, $projectId] = $this->seedProjectOnly();

        $rapHeaderId = (string) Str::uuid();
        DB::table('rap_headers')->insert([
            'id' => $rapHeaderId,
            'project_id' => $projectId,
            'version' => 1,
            'revision_number' => 0,
            'status' => 'draft',
            'total_value' => 0,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rapItemId = (string) Str::uuid();
        DB::table('rap_items')->insert([
            'id' => $rapItemId,
            'rap_header_id' => $rapHeaderId,
            'parent_id' => null,
            'code' => 'Z.1',
            'description' => 'Zero RAP total item',
            'unit' => 'm3',
            'volume_planned' => 10,
            'sort_order' => 1,
            'level' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dailyReportId = (string) Str::uuid();
        DB::table('daily_reports')->insert([
            'id' => $dailyReportId,
            'project_id' => $projectId,
            'report_date' => '2026-04-13',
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
            'volume_planned' => 10,
            'volume_actual' => 100,
            'deviation' => 90,
            'cumulative_volume' => 100,
            'labor_count' => null,
            'calculation_result' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$projectId];
    }

    /**
     * @return array{string}
     */
    private function seedDashboardDataSetWithoutWorkProgress(): array
    {
        [$user, $projectId] = $this->seedProjectOnly();

        $rapHeaderId = (string) Str::uuid();
        DB::table('rap_headers')->insert([
            'id' => $rapHeaderId,
            'project_id' => $projectId,
            'version' => 1,
            'revision_number' => 0,
            'status' => 'draft',
            'total_value' => 1000,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('rap_items')->insert([
            'id' => (string) Str::uuid(),
            'rap_header_id' => $rapHeaderId,
            'parent_id' => null,
            'code' => 'NW.1',
            'description' => 'No work progress item',
            'unit' => 'm3',
            'volume_planned' => 100,
            'sort_order' => 1,
            'level' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$projectId];
    }

    /**
     * @return array{string}
     */
    private function seedDashboardDataSetWithValidHighCpi(): array
    {
        [$user, $projectId] = $this->seedProjectOnly();

        $rapHeaderId = (string) Str::uuid();
        DB::table('rap_headers')->insert([
            'id' => $rapHeaderId,
            'project_id' => $projectId,
            'version' => 1,
            'revision_number' => 0,
            'status' => 'draft',
            'total_value' => 2000,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rapItemId = (string) Str::uuid();
        DB::table('rap_items')->insert([
            'id' => $rapItemId,
            'rap_header_id' => $rapHeaderId,
            'parent_id' => null,
            'code' => 'HC.1',
            'description' => 'High CPI valid item',
            'unit' => 'm3',
            'volume_planned' => 100,
            'sort_order' => 1,
            'level' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dailyReportId = (string) Str::uuid();
        DB::table('daily_reports')->insert([
            'id' => $dailyReportId,
            'project_id' => $projectId,
            'report_date' => '2026-04-14',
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
            'volume_planned' => 100,
            'volume_actual' => 100,
            'deviation' => 0,
            'cumulative_volume' => 100,
            'labor_count' => null,
            'calculation_result' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $coaId = (string) Str::uuid();
        DB::table('coa')->insert([
            'id' => $coaId,
            'code' => '5110',
            'name' => 'Beban High CPI',
            'parent_id' => null,
            'type' => 'expense',
            'normal_balance' => 'debit',
            'level' => 1,
            'is_active' => true,
        ]);

        $journalEntryId = (string) Str::uuid();
        DB::table('journal_entries')->insert([
            'id' => $journalEntryId,
            'journal_code' => 'JE-20260414-001',
            'journal_date' => '2026-04-14',
            'description' => 'Valid high CPI journal entry',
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
            'dr_amount' => 100,
            'cr_amount' => 0,
            'project_id' => $projectId,
            'quarry_id' => null,
            'description' => 'Valid high CPI cost line',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$projectId];
    }

    /**
     * @return array{string}
     */
    private function seedDashboardDataSetWithSmallActual(): array
    {
        [$user, $projectId] = $this->seedProjectOnly();

        $rapHeaderId = (string) Str::uuid();
        DB::table('rap_headers')->insert([
            'id' => $rapHeaderId,
            'project_id' => $projectId,
            'version' => 1,
            'revision_number' => 0,
            'status' => 'draft',
            'total_value' => 1000,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rapItemId = (string) Str::uuid();
        DB::table('rap_items')->insert([
            'id' => $rapItemId,
            'rap_header_id' => $rapHeaderId,
            'parent_id' => null,
            'code' => 'SA.1',
            'description' => 'Small actual item',
            'unit' => 'm3',
            'volume_planned' => 100,
            'sort_order' => 1,
            'level' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dailyReportId = (string) Str::uuid();
        DB::table('daily_reports')->insert([
            'id' => $dailyReportId,
            'project_id' => $projectId,
            'report_date' => '2026-04-16',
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
            'volume_planned' => 100,
            'volume_actual' => 1,
            'deviation' => -99,
            'cumulative_volume' => 1,
            'labor_count' => null,
            'calculation_result' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$projectId];
    }

    /**
     * @return array{string}
     */
    private function seedDashboardDataSetBelowPlannedActual(): array
    {
        [$user, $projectId] = $this->seedProjectOnly();

        $rapHeaderId = (string) Str::uuid();
        DB::table('rap_headers')->insert([
            'id' => $rapHeaderId,
            'project_id' => $projectId,
            'version' => 1,
            'revision_number' => 0,
            'status' => 'draft',
            'total_value' => 1500,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rapItemId = (string) Str::uuid();
        DB::table('rap_items')->insert([
            'id' => $rapItemId,
            'rap_header_id' => $rapHeaderId,
            'parent_id' => null,
            'code' => 'BP.1',
            'description' => 'Below planned actual',
            'unit' => 'm3',
            'volume_planned' => 100,
            'sort_order' => 1,
            'level' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dailyReportId = (string) Str::uuid();
        DB::table('daily_reports')->insert([
            'id' => $dailyReportId,
            'project_id' => $projectId,
            'report_date' => '2026-04-17',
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
            'volume_planned' => 100,
            'volume_actual' => 99,
            'deviation' => -1,
            'cumulative_volume' => 99,
            'labor_count' => null,
            'calculation_result' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$projectId];
    }

    /**
     * @return array{string}
     */
    private function seedDashboardDataSetWithCumulativeMismatch(): array
    {
        [$user, $projectId] = $this->seedProjectOnly();

        $rapHeaderId = (string) Str::uuid();
        DB::table('rap_headers')->insert([
            'id' => $rapHeaderId,
            'project_id' => $projectId,
            'version' => 1,
            'revision_number' => 0,
            'status' => 'draft',
            'total_value' => 1000,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rapItemId = (string) Str::uuid();
        DB::table('rap_items')->insert([
            'id' => $rapItemId,
            'rap_header_id' => $rapHeaderId,
            'parent_id' => null,
            'code' => 'CM.1',
            'description' => 'Cumulative mismatch item',
            'unit' => 'm3',
            'volume_planned' => 100,
            'sort_order' => 1,
            'level' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dailyReportId = (string) Str::uuid();
        DB::table('daily_reports')->insert([
            'id' => $dailyReportId,
            'project_id' => $projectId,
            'report_date' => '2026-04-18',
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
            'volume_planned' => 100,
            'volume_actual' => 1,
            'deviation' => -99,
            'cumulative_volume' => 999,
            'labor_count' => null,
            'calculation_result' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$projectId];
    }

    /**
     * @return array{string}
     */
    private function seedDashboardDataSetWithZeroRapTotalButWithCostAndWork(): array
    {
        [$user, $projectId] = $this->seedProjectOnly();

        $rapHeaderId = (string) Str::uuid();
        DB::table('rap_headers')->insert([
            'id' => $rapHeaderId,
            'project_id' => $projectId,
            'version' => 1,
            'revision_number' => 0,
            'status' => 'draft',
            'total_value' => 0,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rapItemId = (string) Str::uuid();
        DB::table('rap_items')->insert([
            'id' => $rapItemId,
            'rap_header_id' => $rapHeaderId,
            'parent_id' => null,
            'code' => 'ZR.1',
            'description' => 'Zero RAP with work and cost',
            'unit' => 'm3',
            'volume_planned' => 100,
            'sort_order' => 1,
            'level' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dailyReportId = (string) Str::uuid();
        DB::table('daily_reports')->insert([
            'id' => $dailyReportId,
            'project_id' => $projectId,
            'report_date' => '2026-04-15',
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
            'volume_planned' => 100,
            'volume_actual' => 90,
            'deviation' => -10,
            'cumulative_volume' => 90,
            'labor_count' => null,
            'calculation_result' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $coaId = (string) Str::uuid();
        DB::table('coa')->insert([
            'id' => $coaId,
            'code' => '5111',
            'name' => 'Beban Zero RAP',
            'parent_id' => null,
            'type' => 'expense',
            'normal_balance' => 'debit',
            'level' => 1,
            'is_active' => true,
        ]);

        $journalEntryId = (string) Str::uuid();
        DB::table('journal_entries')->insert([
            'id' => $journalEntryId,
            'journal_code' => 'JE-20260415-001',
            'journal_date' => '2026-04-15',
            'description' => 'Zero RAP but with costs',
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
            'dr_amount' => 500,
            'cr_amount' => 0,
            'project_id' => $projectId,
            'quarry_id' => null,
            'description' => 'Cost line while RAP total is zero',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$projectId];
    }

    /**
     * @return array{string}
     */
    private function seedDashboardDataSetWithMediumDelayGap(): array
    {
        [$user, $projectId] = $this->seedProjectOnly();

        $rapHeaderId = (string) Str::uuid();
        DB::table('rap_headers')->insert([
            'id' => $rapHeaderId,
            'project_id' => $projectId,
            'version' => 1,
            'revision_number' => 0,
            'status' => 'draft',
            'total_value' => 1000,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rapItemId = (string) Str::uuid();
        DB::table('rap_items')->insert([
            'id' => $rapItemId,
            'rap_header_id' => $rapHeaderId,
            'parent_id' => null,
            'code' => 'MD.1',
            'description' => 'Medium delay gap item',
            'unit' => 'm3',
            'volume_planned' => 100,
            'sort_order' => 1,
            'level' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dailyReportId = (string) Str::uuid();
        DB::table('daily_reports')->insert([
            'id' => $dailyReportId,
            'project_id' => $projectId,
            'report_date' => '2026-04-19',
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
            'volume_planned' => 100,
            'volume_actual' => 85,
            'deviation' => -15,
            'cumulative_volume' => 85,
            'labor_count' => null,
            'calculation_result' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$projectId];
    }

    /**
     * @return array{0: User, 1: string}
     */
    private function seedProjectOnly(): array
    {
        $user = User::query()->create([
            'name' => 'Dashboard Tester',
            'email' => sprintf('dashboard-%s@example.com', Str::uuid()->toString()),
            'password' => 'secret123',
        ]);

        $projectId = (string) Str::uuid();
        DB::table('projects')->insert([
            'id' => $projectId,
            'name' => 'Project Dashboard',
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$user, $projectId];
    }
}
