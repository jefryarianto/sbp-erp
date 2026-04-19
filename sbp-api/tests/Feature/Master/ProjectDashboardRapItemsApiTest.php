<?php

namespace Tests\Feature\Master;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProjectDashboardRapItemsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_rap_item_drilldown_returns_data(): void
    {
        $projectId = $this->seedRapItemDrilldownData(250);

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/rap-items");

        $response->assertOk()
            ->assertJsonStructure([
                '*' => [
                    'rap_item_id',
                    'code',
                    'description',
                    'planned_volume',
                    'actual_volume',
                    'progress_percent',
                    'progress_gap',
                    'planned_cost',
                    'actual_cost',
                    'variance_cost',
                    'cost_ratio',
                    'status',
                    'cost_status',
                    'severity',
                    'performance' => [
                        'cost_efficiency',
                        'progress_health',
                    ],
                ],
            ]);

        $this->assertCount(5, $response->json());
    }

    public function test_progress_and_cost_fields_are_numeric(): void
    {
        $projectId = $this->seedRapItemDrilldownData(250);

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/rap-items");
        $response->assertOk();

        foreach ($response->json() as $item) {
            $this->assertIsNumeric($item['planned_volume']);
            $this->assertIsNumeric($item['actual_volume']);
            $this->assertIsNumeric($item['progress_percent']);
            $this->assertIsNumeric($item['progress_gap']);
            $this->assertIsNumeric($item['planned_cost']);
            $this->assertIsNumeric($item['actual_cost']);
            $this->assertIsNumeric($item['variance_cost']);
            $this->assertIsNumeric($item['cost_ratio']);
        }
    }

    public function test_rap_item_cost_totals_match_dashboard_totals(): void
    {
        $projectId = $this->seedRapItemDrilldownData(250);

        $rapItemsResponse = $this->getJson("/api/projects/{$projectId}/dashboard/rap-items");
        $dashboardResponse = $this->getJson("/api/projects/{$projectId}/dashboard");

        $rapItemsResponse->assertOk();
        $dashboardResponse->assertOk();

        $plannedCostTotal = (float) collect($rapItemsResponse->json())->sum('planned_cost');
        $actualCostTotal = (float) collect($rapItemsResponse->json())->sum('actual_cost');

        $this->assertEqualsWithDelta((float) $dashboardResponse->json('rap_total'), $plannedCostTotal, 0.01);
        $this->assertEqualsWithDelta((float) $dashboardResponse->json('actual_cost'), $actualCostTotal, 0.01);
    }

    public function test_status_is_returned_for_each_item(): void
    {
        $projectId = $this->seedRapItemDrilldownData(250);

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/rap-items");
        $response->assertOk();

        foreach ($response->json() as $item) {
            $this->assertArrayHasKey('status', $item);
            $this->assertContains($item['status'], ['not_started', 'early_stage', 'in_progress', 'near_complete', 'completed']);
        }
    }

    public function test_status_classification_works(): void
    {
        $projectId = $this->seedRapItemDrilldownData(250);

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/rap-items");
        $response->assertOk();

        $itemsByCode = collect($response->json())->keyBy('code');

        $this->assertSame('not_started', $itemsByCode['A.1']['status']);
        $this->assertSame('early_stage', $itemsByCode['A.2']['status']);
        $this->assertSame('in_progress', $itemsByCode['A.3']['status']);
        $this->assertSame('near_complete', $itemsByCode['A.4']['status']);
        $this->assertSame('completed', $itemsByCode['A.5']['status']);
    }

    public function test_cost_status_works(): void
    {
        $underBudgetProjectId = $this->seedRapItemDrilldownData(250);
        $underBudgetResponse = $this->getJson("/api/projects/{$underBudgetProjectId}/dashboard/rap-items");
        $underBudgetResponse->assertOk();

        foreach ($underBudgetResponse->json() as $item) {
            $this->assertSame('under_budget', $item['cost_status']);
        }

        $overBudgetProjectId = $this->seedRapItemDrilldownData(700);
        $overBudgetResponse = $this->getJson("/api/projects/{$overBudgetProjectId}/dashboard/rap-items");
        $overBudgetResponse->assertOk();

        foreach ($overBudgetResponse->json() as $item) {
            $this->assertSame('over_budget', $item['cost_status']);
        }
    }

    public function test_performance_block_exists(): void
    {
        $projectId = $this->seedRapItemDrilldownData(250);

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/rap-items");
        $response->assertOk();

        foreach ($response->json() as $item) {
            $this->assertArrayHasKey('performance', $item);
            $this->assertArrayHasKey('cost_efficiency', $item['performance']);
            $this->assertArrayHasKey('progress_health', $item['performance']);
            $this->assertIsString($item['performance']['cost_efficiency']);
            $this->assertIsString($item['performance']['progress_health']);
        }
    }

    public function test_cost_ratio_calculated_correctly(): void
    {
        $underBudgetProjectId = $this->seedRapItemDrilldownData(250);
        $underBudgetResponse = $this->getJson("/api/projects/{$underBudgetProjectId}/dashboard/rap-items");
        $underBudgetResponse->assertOk();

        $underBudgetItems = collect($underBudgetResponse->json())->keyBy('code');
        $this->assertSame(0.8333, (float) $underBudgetItems['A.3']['cost_ratio']);

        $overBudgetProjectId = $this->seedRapItemDrilldownData(700);
        $overBudgetResponse = $this->getJson("/api/projects/{$overBudgetProjectId}/dashboard/rap-items");
        $overBudgetResponse->assertOk();

        $overBudgetItems = collect($overBudgetResponse->json())->keyBy('code');
        $this->assertSame(2.3333, (float) $overBudgetItems['A.3']['cost_ratio']);
    }

    public function test_severity_assigned_correctly(): void
    {
        $underBudgetProjectId = $this->seedRapItemDrilldownData(250);
        $underBudgetResponse = $this->getJson("/api/projects/{$underBudgetProjectId}/dashboard/rap-items");
        $underBudgetResponse->assertOk();

        $underBudgetItems = collect($underBudgetResponse->json())->keyBy('code');
        $this->assertSame('medium', $underBudgetItems['A.2']['severity']);
        $this->assertSame('low', $underBudgetItems['A.3']['severity']);

        $overBudgetProjectId = $this->seedRapItemDrilldownData(700);
        $overBudgetResponse = $this->getJson("/api/projects/{$overBudgetProjectId}/dashboard/rap-items");
        $overBudgetResponse->assertOk();

        foreach ($overBudgetResponse->json() as $item) {
            $this->assertSame('high', $item['severity']);
        }
    }

    private function seedRapItemDrilldownData(float $journalAmount): string
    {
        $user = User::query()->create([
            'name' => 'Dashboard RAP Tester',
            'email' => sprintf('dashboard-rap-%s@example.com', Str::uuid()->toString()),
            'password' => 'secret123',
        ]);

        $projectId = (string) Str::uuid();

        DB::table('projects')->insert([
            'id' => $projectId,
            'name' => 'Project Dashboard RAP Items',
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rapHeaderId = (string) Str::uuid();

        DB::table('rap_headers')->insert([
            'id' => $rapHeaderId,
            'project_id' => $projectId,
            'version' => 1,
            'revision_number' => 0,
            'status' => 'draft',
            'total_value' => 300,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $parentId = (string) Str::uuid();
        $leafA = (string) Str::uuid();
        $leafB = (string) Str::uuid();
        $leafC = (string) Str::uuid();
        $leafD = (string) Str::uuid();
        $leafE = (string) Str::uuid();

        DB::table('rap_items')->insert([
            [
                'id' => $parentId,
                'rap_header_id' => $rapHeaderId,
                'parent_id' => null,
                'code' => 'A',
                'description' => 'Parent group item',
                'unit' => 'ls',
                'volume_planned' => 1,
                'sort_order' => 1,
                'level' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $leafA,
                'rap_header_id' => $rapHeaderId,
                'parent_id' => $parentId,
                'code' => 'A.1',
                'description' => 'Leaf item no activity',
                'unit' => 'm3',
                'volume_planned' => 100,
                'sort_order' => 2,
                'level' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $leafB,
                'rap_header_id' => $rapHeaderId,
                'parent_id' => $parentId,
                'code' => 'A.2',
                'description' => 'Leaf item with partial progress',
                'unit' => 'm3',
                'volume_planned' => 100,
                'sort_order' => 3,
                'level' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $leafC,
                'rap_header_id' => $rapHeaderId,
                'parent_id' => $parentId,
                'code' => 'A.3',
                'description' => 'Leaf item in progress',
                'unit' => 'm3',
                'volume_planned' => 100,
                'sort_order' => 4,
                'level' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $leafD,
                'rap_header_id' => $rapHeaderId,
                'parent_id' => $parentId,
                'code' => 'A.4',
                'description' => 'Leaf item near complete',
                'unit' => 'm3',
                'volume_planned' => 100,
                'sort_order' => 5,
                'level' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $leafE,
                'rap_header_id' => $rapHeaderId,
                'parent_id' => $parentId,
                'code' => 'A.5',
                'description' => 'Leaf item complete',
                'unit' => 'm3',
                'volume_planned' => 100,
                'sort_order' => 6,
                'level' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('rap_overheads')->insert([
            [
                'id' => (string) Str::uuid(),
                'rap_item_id' => $leafA,
                'description' => 'Leaf A cost',
                'type' => 'fixed',
                'value' => 100,
                'apply_to' => 'subtotal',
                'total_cost' => 100,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'rap_item_id' => $leafB,
                'description' => 'Leaf B cost',
                'type' => 'fixed',
                'value' => 100,
                'apply_to' => 'subtotal',
                'total_cost' => 100,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'rap_item_id' => $leafC,
                'description' => 'Leaf C cost',
                'type' => 'fixed',
                'value' => 100,
                'apply_to' => 'subtotal',
                'total_cost' => 100,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'rap_item_id' => $leafD,
                'description' => 'Leaf D cost',
                'type' => 'fixed',
                'value' => 100,
                'apply_to' => 'subtotal',
                'total_cost' => 100,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'rap_item_id' => $leafE,
                'description' => 'Leaf E cost',
                'type' => 'fixed',
                'value' => 100,
                'apply_to' => 'subtotal',
                'total_cost' => 100,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $dailyReportId = (string) Str::uuid();

        DB::table('daily_reports')->insert([
            'id' => $dailyReportId,
            'project_id' => $projectId,
            'report_date' => '2026-04-12',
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
            [
                'id' => (string) Str::uuid(),
                'daily_report_id' => $dailyReportId,
                'rap_item_id' => $leafB,
                'volume_planned' => 100,
                'volume_actual' => 10,
                'deviation' => -90,
                'cumulative_volume' => 10,
                'labor_count' => null,
                'calculation_result' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'daily_report_id' => $dailyReportId,
                'rap_item_id' => $leafC,
                'volume_planned' => 100,
                'volume_actual' => 40,
                'deviation' => -60,
                'cumulative_volume' => 40,
                'labor_count' => null,
                'calculation_result' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'daily_report_id' => $dailyReportId,
                'rap_item_id' => $leafD,
                'volume_planned' => 100,
                'volume_actual' => 90,
                'deviation' => -10,
                'cumulative_volume' => 90,
                'labor_count' => null,
                'calculation_result' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'daily_report_id' => $dailyReportId,
                'rap_item_id' => $leafE,
                'volume_planned' => 100,
                'volume_actual' => 100,
                'deviation' => 0,
                'cumulative_volume' => 100,
                'labor_count' => null,
                'calculation_result' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $coaId = (string) Str::uuid();
        $coaCode = '5'.substr(str_replace('-', '', Str::uuid()->toString()), 0, 3);

        DB::table('coa')->insert([
            'id' => $coaId,
            'code' => $coaCode,
            'name' => 'Beban Drilldown RAP',
            'parent_id' => null,
            'type' => 'expense',
            'normal_balance' => 'debit',
            'level' => 1,
            'is_active' => true,
        ]);

        $journalEntryId = (string) Str::uuid();
        $journalCode = 'JE-'.now()->format('Ymd').'-'.substr(str_replace('-', '', Str::uuid()->toString()), 0, 3);

        DB::table('journal_entries')->insert([
            'id' => $journalEntryId,
            'journal_code' => $journalCode,
            'journal_date' => '2026-04-12',
            'description' => 'Dashboard RAP item drilldown journal',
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
            'dr_amount' => $journalAmount,
            'cr_amount' => 0,
            'project_id' => $projectId,
            'quarry_id' => null,
            'description' => 'RAP drilldown actual cost line',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $projectId;
    }
}
