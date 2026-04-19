<?php

namespace Tests\Unit\Services;

use App\Domain\Master\Services\PortfolioDashboardReportingService;
use App\Domain\Master\Services\PortfolioDashboardService;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PortfolioDashboardReportingServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_build_returns_expected_metrics_from_portfolio_and_database(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-30 10:00:00'));

        $resources = $this->seedResourceCatalog();

        [$completedProjectId, $completedDailyReportId] = $this->seedProjectWithDashboardData(
            name: 'Completed Project',
            rapTotal: 1000,
            plannedVolume: 100,
            actualVolume: 100,
            reportDate: '2026-04-20',
            reportStatus: 'draft',
        );

        [$activeProjectId] = $this->seedProjectWithDashboardData(
            name: 'Active Project',
            rapTotal: 1000,
            plannedVolume: 100,
            actualVolume: 50,
            reportDate: '2026-04-29',
            reportStatus: 'draft',
        );

        [$onHoldProjectId] = $this->seedProjectWithDashboardData(
            name: 'On Hold Project',
            rapTotal: 1000,
            plannedVolume: 100,
            actualVolume: 50,
            reportDate: '2026-04-01',
            reportStatus: 'approved',
        );

        DB::table('daily_report_labor')->insert([
            'id' => (string) Str::uuid(),
            'daily_report_id' => $completedDailyReportId,
            'labor_type_id' => $resources['labor_type_id'],
            'quantity' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('daily_report_equipment')->insert([
            'id' => (string) Str::uuid(),
            'daily_report_id' => $completedDailyReportId,
            'equipment_id' => $resources['equipment_id'],
            'hm_start' => 0,
            'hm_end' => 2.5,
            'hm_used' => 2.5,
            'condition' => 'normal',
            'operator_name' => 'Operator 1',
            'fuel_filled' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('daily_report_material_usage')->insert([
            'id' => (string) Str::uuid(),
            'daily_report_id' => $completedDailyReportId,
            'material_id' => $resources['material_id'],
            'quantity' => 7.25,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $oldDailyReportId = (string) Str::uuid();
        DB::table('daily_reports')->insert([
            'id' => $oldDailyReportId,
            'project_id' => $activeProjectId,
            'report_date' => '2026-03-15',
            'shift' => 'day',
            'weather' => 'clear',
            'weather_impact' => 'none',
            'created_by' => null,
            'status' => 'approved',
            'approval_level' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('daily_report_labor')->insert([
            'id' => (string) Str::uuid(),
            'daily_report_id' => $oldDailyReportId,
            'labor_type_id' => $resources['labor_type_id'],
            'quantity' => 99,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $revenueCoaId = (string) Str::uuid();
        $expenseCoaId = (string) Str::uuid();

        DB::table('coa')->insert([
            [
                'id' => $revenueCoaId,
                'code' => '4'.substr(str_replace('-', '', Str::uuid()->toString()), 0, 3),
                'name' => 'Pendapatan Jasa',
                'parent_id' => null,
                'type' => 'revenue',
                'normal_balance' => 'credit',
                'level' => 1,
                'is_active' => true,
            ],
            [
                'id' => $expenseCoaId,
                'code' => '5'.substr(str_replace('-', '', Str::uuid()->toString()), 0, 3),
                'name' => 'Beban Operasional',
                'parent_id' => null,
                'type' => 'expense',
                'normal_balance' => 'debit',
                'level' => 1,
                'is_active' => true,
            ],
        ]);

        $postedEntryId = (string) Str::uuid();
        DB::table('journal_entries')->insert([
            'id' => $postedEntryId,
            'journal_code' => 'JE-'.now()->format('Ymd').'-'.substr(str_replace('-', '', Str::uuid()->toString()), 0, 3),
            'journal_date' => '2026-04-25',
            'description' => 'Posted entry for dashboard reporting',
            'reference_type' => null,
            'reference_id' => null,
            'source' => 'manual',
            'posted' => true,
            'fiscal_month' => 4,
            'fiscal_year' => 2026,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('journal_lines')->insert([
            [
                'id' => (string) Str::uuid(),
                'journal_entry_id' => $postedEntryId,
                'coa_id' => $revenueCoaId,
                'dr_amount' => 0,
                'cr_amount' => 1000,
                'project_id' => $completedProjectId,
                'quarry_id' => null,
                'description' => 'Revenue line',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'journal_entry_id' => $postedEntryId,
                'coa_id' => $expenseCoaId,
                'dr_amount' => 300,
                'cr_amount' => 0,
                'project_id' => $completedProjectId,
                'quarry_id' => null,
                'description' => 'Expense line',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $unpostedEntryId = (string) Str::uuid();
        DB::table('journal_entries')->insert([
            'id' => $unpostedEntryId,
            'journal_code' => 'JE-'.now()->format('Ymd').'-'.substr(str_replace('-', '', Str::uuid()->toString()), 0, 3),
            'journal_date' => '2026-04-25',
            'description' => 'Unposted entry should be excluded',
            'reference_type' => null,
            'reference_id' => null,
            'source' => 'manual',
            'posted' => false,
            'fiscal_month' => 4,
            'fiscal_year' => 2026,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('journal_lines')->insert([
            'id' => (string) Str::uuid(),
            'journal_entry_id' => $unpostedEntryId,
            'coa_id' => $revenueCoaId,
            'dr_amount' => 0,
            'cr_amount' => 999,
            'project_id' => $completedProjectId,
            'quarry_id' => null,
            'description' => 'Revenue line excluded',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $portfolio = app(PortfolioDashboardService::class)->getPortfolioDashboard();
        $reporting = app(PortfolioDashboardReportingService::class)->build($portfolio);

        $statusData = $reporting['statusDistribution']['data'] ?? [];
        $this->assertSame(1, $statusData['completed'] ?? null);
        $this->assertSame(1, $statusData['on_hold'] ?? null);
        $this->assertSame(1, $statusData['active'] ?? null);

        $utilization = $reporting['resourceUtilization'] ?? [];
        $this->assertSame(30, $utilization['period_days'] ?? null);
        $this->assertEqualsWithDelta(10.0, (float) ($utilization['labor_quantity'] ?? 0), 0.0001);
        $this->assertEqualsWithDelta(2.5, (float) ($utilization['equipment_hm_used'] ?? 0), 0.0001);
        $this->assertEqualsWithDelta(7.25, (float) ($utilization['material_quantity'] ?? 0), 0.0001);

        $financial = $reporting['financialSummary'] ?? [];
        $this->assertEqualsWithDelta(1000.0, (float) ($financial['total_revenue'] ?? 0), 0.0001);
        $this->assertEqualsWithDelta(300.0, (float) ($financial['total_expenses'] ?? 0), 0.0001);
        $this->assertEqualsWithDelta(70.0, (float) ($financial['profit_margin'] ?? 0), 0.0001);

        $kpi = $reporting['kpiWidgets'] ?? [];
        $this->assertSame((int) (($portfolio['health']['excellent'] ?? 0)), (int) ($kpi['projects_on_track'] ?? -1));
        $this->assertSame(1, (int) ($kpi['overdue_daily_reports'] ?? -1));

        $totalBudget = (float) ($portfolio['summary']['total_budget'] ?? 0);
        $totalActualCost = (float) ($portfolio['summary']['total_actual_cost'] ?? 0);
        $expectedVariance = $totalBudget > 0
            ? round((($totalBudget - $totalActualCost) / $totalBudget) * 100, 2)
            : 0.0;
        $this->assertEqualsWithDelta($expectedVariance, (float) ($kpi['budget_variance'] ?? 0), 0.0001);

        $this->assertTrue(in_array($completedProjectId, collect($portfolio['projects'] ?? [])->pluck('project_id')->all(), true));
        $this->assertTrue(in_array($onHoldProjectId, collect($portfolio['projects'] ?? [])->pluck('project_id')->all(), true));
    }

    /**
     * @return array{labor_type_id: string, equipment_id: string, material_id: string}
     */
    private function seedResourceCatalog(): array
    {
        $laborTypeId = (string) Str::uuid();
        DB::table('labor_types')->insert([
            'id' => $laborTypeId,
            'code' => 'LAB-'.substr(str_replace('-', '', Str::uuid()->toString()), 0, 4),
            'name' => 'Pekerja Harian',
            'daily_rate' => 100000,
        ]);

        $materialCategoryId = (string) Str::uuid();
        DB::table('material_categories')->insert([
            'id' => $materialCategoryId,
            'name' => 'Material Umum',
            'parent_id' => null,
        ]);

        $materialId = (string) Str::uuid();
        DB::table('materials')->insert([
            'id' => $materialId,
            'code' => 'MAT-'.substr(str_replace('-', '', Str::uuid()->toString()), 0, 4),
            'name' => 'Semen',
            'category_id' => $materialCategoryId,
            'unit' => 'sak',
            'cost_method' => 'fifo',
            'is_active' => true,
        ]);

        $equipmentCategoryId = (string) Str::uuid();
        DB::table('equipment_categories')->insert([
            'id' => $equipmentCategoryId,
            'name' => 'Alat Berat',
        ]);

        $equipmentId = (string) Str::uuid();
        DB::table('equipment')->insert([
            'id' => $equipmentId,
            'code' => 'EQ-'.substr(str_replace('-', '', Str::uuid()->toString()), 0, 4),
            'name' => 'Excavator',
            'category_id' => $equipmentCategoryId,
            'type' => 'excavator',
            'ownership' => 'own',
            'hourly_rate' => 50000,
            'fuel_rate' => 0,
            'status' => 'available',
        ]);

        return [
            'labor_type_id' => $laborTypeId,
            'equipment_id' => $equipmentId,
            'material_id' => $materialId,
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function seedProjectWithDashboardData(
        string $name,
        float $rapTotal,
        float $plannedVolume,
        float $actualVolume,
        string $reportDate,
        string $reportStatus,
    ): array {
        $user = User::query()->create([
            'name' => 'Dashboard Reporting Tester',
            'email' => sprintf('dashboard-reporting-%s@example.com', Str::uuid()->toString()),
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
            'report_date' => $reportDate,
            'shift' => 'day',
            'weather' => 'clear',
            'weather_impact' => 'none',
            'created_by' => $user->id,
            'status' => $reportStatus,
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

        return [$projectId, $dailyReportId];
    }
}
