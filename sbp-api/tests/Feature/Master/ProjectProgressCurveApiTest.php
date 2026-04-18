<?php

namespace Tests\Feature\Master;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProjectProgressCurveApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoint_returns_ordered_dates(): void
    {
        $projectId = $this->seedProgressCurveData();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/progress-curve");
        $response->assertOk();

        $dates = array_column($response->json('curve'), 'date');
        $sortedDates = $dates;
        sort($sortedDates);

        $this->assertSame($sortedDates, $dates);
    }

    public function test_curve_entries_contain_required_numeric_fields(): void
    {
        $projectId = $this->seedProgressCurveData();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/progress-curve");
        $response->assertOk()->assertJsonStructure([
            'project_id',
            'curve' => [
                '*' => [
                    'date',
                    'planned_progress',
                    'actual_progress',
                    'planned_cost',
                    'actual_cost',
                    'earned_value',
                    'spi',
                    'cpi',
                ],
            ],
            'summary' => [
                'latest_planned_progress',
                'latest_actual_progress',
                'latest_planned_cost',
                'latest_actual_cost',
            ],
            'forecast' => [
                'eac',
                'etc',
                'variance',
            ],
        ]);

        foreach ($response->json('curve') as $point) {
            $this->assertIsNumeric($point['planned_progress']);
            $this->assertIsNumeric($point['actual_progress']);
            $this->assertIsNumeric($point['planned_cost']);
            $this->assertIsNumeric($point['actual_cost']);
            $this->assertIsNumeric($point['earned_value']);
            $this->assertTrue(is_numeric($point['spi']) || $point['spi'] === null);
            $this->assertTrue(is_numeric($point['cpi']) || $point['cpi'] === null);
        }
    }

    public function test_latest_summary_matches_last_curve_point(): void
    {
        $projectId = $this->seedProgressCurveData();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/progress-curve");
        $response->assertOk();

        $curve = $response->json('curve');
        $lastPoint = $curve[count($curve) - 1];

        $response
            ->assertJsonPath('summary.latest_planned_progress', $lastPoint['planned_progress'])
            ->assertJsonPath('summary.latest_actual_progress', $lastPoint['actual_progress'])
            ->assertJsonPath('summary.latest_planned_cost', $lastPoint['planned_cost'])
            ->assertJsonPath('summary.latest_actual_cost', $lastPoint['actual_cost']);
    }

    public function test_actual_progress_never_exceeds_100(): void
    {
        $projectId = $this->seedProgressCurveData();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/progress-curve");
        $response->assertOk();

        foreach ($response->json('curve') as $point) {
            $this->assertLessThanOrEqual(100.0, (float) $point['actual_progress']);
        }
    }

    public function test_curve_has_more_than_one_entry_when_multiple_reports_exist(): void
    {
        $projectId = $this->seedProgressCurveData();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/progress-curve");
        $response->assertOk();

        $this->assertGreaterThan(1, count($response->json('curve')));
    }

    public function test_actual_progress_is_cumulative(): void
    {
        $projectId = $this->seedNonCompleteProgressCurveData();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/progress-curve");
        $response->assertOk();

        $actualProgresses = array_map(
            static fn (array $point): float => (float) $point['actual_progress'],
            $response->json('curve'),
        );

        $this->assertSame([10.0, 25.0, 45.0], $actualProgresses);
    }

    public function test_progress_never_jumps_to_100_unless_truly_complete(): void
    {
        $projectId = $this->seedNonCompleteProgressCurveData();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/progress-curve");
        $response->assertOk();

        foreach ($response->json('curve') as $point) {
            $this->assertLessThan(100.0, (float) $point['actual_progress']);
        }
    }

    public function test_earned_value_is_calculated_correctly(): void
    {
        $projectId = $this->seedProgressCurveData();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/progress-curve");
        $response->assertOk();

        $curve = $response->json('curve');

        $this->assertSame(166.67, $curve[0]['earned_value']);
        $this->assertSame(800.0, $curve[1]['earned_value']);
        $this->assertSame(1200.0, $curve[2]['earned_value']);
    }

    public function test_spi_and_cpi_are_valid_for_curve_points(): void
    {
        $projectId = $this->seedProgressCurveData();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/progress-curve");
        $response->assertOk();

        $curve = $response->json('curve');

        $this->assertSame(1.25, $curve[0]['spi']);
        $this->assertSame(1.5, $curve[1]['spi']);
        $this->assertSame(1.0, $curve[2]['spi']);

        $this->assertSame(0.8333, $curve[0]['cpi']);
        $this->assertSame(1.6, $curve[1]['cpi']);
        $this->assertSame(2.0, $curve[2]['cpi']);
    }

    public function test_no_division_errors_when_planned_or_actual_cost_is_zero(): void
    {
        $projectId = $this->seedProgressCurveWithoutCostsData();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/progress-curve");
        $response->assertOk();

        $curve = $response->json('curve');

        $this->assertSame(0.0, $curve[0]['planned_progress']);
        $this->assertSame(0.0, $curve[0]['actual_progress']);
        $this->assertSame(0.0, $curve[0]['earned_value']);
        $this->assertNull($curve[0]['spi']);
        $this->assertNull($curve[0]['cpi']);
        $this->assertNull($response->json('forecast.eac'));
        $this->assertNull($response->json('forecast.etc'));
        $this->assertNull($response->json('forecast.variance'));
    }

    public function test_eac_is_calculated_correctly(): void
    {
        $projectId = $this->seedProgressCurveData();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/progress-curve");
        $response->assertOk();

        $this->assertSame(600.0, $response->json('forecast.eac'));
    }

    public function test_etc_is_calculated_correctly(): void
    {
        $projectId = $this->seedProgressCurveData();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/progress-curve");
        $response->assertOk();

        $this->assertSame(0.0, $response->json('forecast.etc'));
    }

    public function test_etc_has_no_floating_precision_issues(): void
    {
        $projectId = $this->seedForecastPrecisionData();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/progress-curve");
        $response->assertOk();

        $this->assertSame(101.25, $response->json('forecast.etc'));
        $this->assertGreaterThanOrEqual(0, $response->json('forecast.etc'));
    }

    public function test_variance_is_calculated_correctly(): void
    {
        $projectId = $this->seedProgressCurveData();

        $response = $this->getJson("/api/projects/{$projectId}/dashboard/progress-curve");
        $response->assertOk();

        $this->assertSame(600.0, $response->json('forecast.variance'));
    }

    private function seedProgressCurveData(): string
    {
        $user = User::query()->create([
            'name' => 'Progress Curve Tester',
            'email' => sprintf('progress-curve-%s@example.com', Str::uuid()->toString()),
            'password' => 'secret123',
        ]);

        $projectId = (string) Str::uuid();
        DB::table('projects')->insert([
            'id' => $projectId,
            'name' => 'Project Progress Curve',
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
            'total_value' => 1200,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rapItemId = (string) Str::uuid();
        DB::table('rap_items')->insert([
            'id' => $rapItemId,
            'rap_header_id' => $rapHeaderId,
            'parent_id' => null,
            'code' => 'PC.1',
            'description' => 'Progress Curve Item',
            'unit' => 'm3',
            'volume_planned' => 120,
            'sort_order' => 1,
            'level' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $reports = [
            ['date' => '2026-04-12', 'actual_volume' => 30],
            ['date' => '2026-04-10', 'actual_volume' => 50],
            ['date' => '2026-04-11', 'actual_volume' => 80],
        ];

        $coaId = (string) Str::uuid();
        DB::table('coa')->insert([
            'id' => $coaId,
            'code' => '5199',
            'name' => 'Beban Progress Curve',
            'parent_id' => null,
            'type' => 'expense',
            'normal_balance' => 'debit',
            'level' => 1,
            'is_active' => true,
        ]);

        foreach ($reports as $index => $report) {
            $dailyReportId = (string) Str::uuid();

            DB::table('daily_reports')->insert([
                'id' => $dailyReportId,
                'project_id' => $projectId,
                'report_date' => $report['date'],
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
                'volume_planned' => 40,
                'volume_actual' => $report['actual_volume'],
                'deviation' => $report['actual_volume'] - 40,
                'cumulative_volume' => $report['actual_volume'],
                'labor_count' => null,
                'calculation_result' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $journalEntryId = (string) Str::uuid();
            DB::table('journal_entries')->insert([
                'id' => $journalEntryId,
                'journal_code' => sprintf('JE-2026041%d-00%d', $index, $index + 1),
                'journal_date' => $report['date'],
                'description' => 'Progress curve daily cost',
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
                'dr_amount' => 100 * ($index + 1),
                'cr_amount' => 0,
                'project_id' => $projectId,
                'quarry_id' => null,
                'description' => 'Progress curve cost line',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $projectId;
    }

    private function seedNonCompleteProgressCurveData(): string
    {
        $user = User::query()->create([
            'name' => 'Progress Curve Non Complete Tester',
            'email' => sprintf('progress-curve-incomplete-%s@example.com', Str::uuid()->toString()),
            'password' => 'secret123',
        ]);

        $projectId = (string) Str::uuid();
        DB::table('projects')->insert([
            'id' => $projectId,
            'name' => 'Project Progress Curve Incomplete',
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
            'code' => 'PC.2',
            'description' => 'Progress Curve Incomplete Item',
            'unit' => 'm3',
            'volume_planned' => 200,
            'sort_order' => 1,
            'level' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $coaId = (string) Str::uuid();
        DB::table('coa')->insert([
            'id' => $coaId,
            'code' => '5198',
            'name' => 'Beban Progress Curve Incomplete',
            'parent_id' => null,
            'type' => 'expense',
            'normal_balance' => 'debit',
            'level' => 1,
            'is_active' => true,
        ]);

        $reports = [
            ['date' => '2026-04-20', 'actual_volume' => 20, 'dr_amount' => 100],
            ['date' => '2026-04-21', 'actual_volume' => 30, 'dr_amount' => 150],
            ['date' => '2026-04-22', 'actual_volume' => 40, 'dr_amount' => 200],
        ];

        foreach ($reports as $index => $report) {
            $dailyReportId = (string) Str::uuid();

            DB::table('daily_reports')->insert([
                'id' => $dailyReportId,
                'project_id' => $projectId,
                'report_date' => $report['date'],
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
                'volume_planned' => 50,
                'volume_actual' => $report['actual_volume'],
                'deviation' => $report['actual_volume'] - 50,
                'cumulative_volume' => $report['actual_volume'],
                'labor_count' => null,
                'calculation_result' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $journalEntryId = (string) Str::uuid();
            DB::table('journal_entries')->insert([
                'id' => $journalEntryId,
                'journal_code' => sprintf('JE-2026042%d-00%d', $index, $index + 1),
                'journal_date' => $report['date'],
                'description' => 'Progress curve incomplete daily cost',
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
                'dr_amount' => $report['dr_amount'],
                'cr_amount' => 0,
                'project_id' => $projectId,
                'quarry_id' => null,
                'description' => 'Progress curve incomplete cost line',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $projectId;
    }

    private function seedProgressCurveWithoutCostsData(): string
    {
        $user = User::query()->create([
            'name' => 'Progress Curve Zero Cost Tester',
            'email' => sprintf('progress-curve-zero-cost-%s@example.com', Str::uuid()->toString()),
            'password' => 'secret123',
        ]);

        $projectId = (string) Str::uuid();
        DB::table('projects')->insert([
            'id' => $projectId,
            'name' => 'Project Progress Curve Zero Cost',
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('rap_headers')->insert([
            'id' => (string) Str::uuid(),
            'project_id' => $projectId,
            'version' => 1,
            'revision_number' => 0,
            'status' => 'draft',
            'total_value' => 0,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('daily_reports')->insert([
            'id' => (string) Str::uuid(),
            'project_id' => $projectId,
            'report_date' => '2026-04-25',
            'shift' => 'day',
            'weather' => 'clear',
            'weather_impact' => 'none',
            'created_by' => $user->id,
            'status' => 'draft',
            'approval_level' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $projectId;
    }

    private function seedForecastPrecisionData(): string
    {
        $user = User::query()->create([
            'name' => 'Progress Curve Forecast Precision Tester',
            'email' => sprintf('progress-curve-forecast-%s@example.com', Str::uuid()->toString()),
            'password' => 'secret123',
        ]);

        $projectId = (string) Str::uuid();
        DB::table('projects')->insert([
            'id' => $projectId,
            'name' => 'Project Progress Curve Forecast Precision',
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
            'total_value' => 45000000,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rapItemId = (string) Str::uuid();
        DB::table('rap_items')->insert([
            'id' => $rapItemId,
            'rap_header_id' => $rapHeaderId,
            'parent_id' => null,
            'code' => 'PC.3',
            'description' => 'Progress Curve Forecast Precision Item',
            'unit' => 'm3',
            'volume_planned' => 90,
            'sort_order' => 1,
            'level' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $coaId = (string) Str::uuid();
        DB::table('coa')->insert([
            'id' => $coaId,
            'code' => '5197',
            'name' => 'Beban Progress Curve Forecast Precision',
            'parent_id' => null,
            'type' => 'expense',
            'normal_balance' => 'debit',
            'level' => 1,
            'is_active' => true,
        ]);

        $reports = [
            ['date' => '2026-04-10', 'actual_volume' => 20, 'dr_amount' => 2250000],
            ['date' => '2026-04-11', 'actual_volume' => 40, 'dr_amount' => 4500000],
            ['date' => '2026-04-12', 'actual_volume' => 30, 'dr_amount' => 3375000],
        ];

        foreach ($reports as $index => $report) {
            $dailyReportId = (string) Str::uuid();

            DB::table('daily_reports')->insert([
                'id' => $dailyReportId,
                'project_id' => $projectId,
                'report_date' => $report['date'],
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
                'volume_planned' => 30,
                'volume_actual' => $report['actual_volume'],
                'deviation' => $report['actual_volume'] - 30,
                'cumulative_volume' => $report['actual_volume'],
                'labor_count' => null,
                'calculation_result' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $journalEntryId = (string) Str::uuid();
            DB::table('journal_entries')->insert([
                'id' => $journalEntryId,
                'journal_code' => sprintf('JE-2026043%d-00%d', $index, $index + 1),
                'journal_date' => $report['date'],
                'description' => 'Progress curve forecast precision daily cost',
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
                'dr_amount' => $report['dr_amount'],
                'cr_amount' => 0,
                'project_id' => $projectId,
                'quarry_id' => null,
                'description' => 'Progress curve forecast precision cost line',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $projectId;
    }
}
