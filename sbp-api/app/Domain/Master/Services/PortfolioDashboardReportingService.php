<?php

namespace App\Domain\Master\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PortfolioDashboardReportingService
{
    /**
     * @param  array<string, mixed>  $portfolio
     * @return array{
     *   statusDistribution: array{labels: string[], data: array{active: int, completed: int, on_hold: int}},
     *   resourceUtilization: array{period_days: int, labor_quantity: float, equipment_hm_used: float, material_quantity: float},
     *   financialSummary: array{total_revenue: float, total_expenses: float, profit_margin: float},
     *   kpiWidgets: array{projects_on_track: int, overdue_daily_reports: int, budget_variance: float}
     * }
     */
    public function build(array $portfolio): array
    {
        $projects = is_array($portfolio['projects'] ?? null) ? $portfolio['projects'] : [];

        $inProgressProjectIds = [];
        $completedCount = 0;

        foreach ($projects as $project) {
            $projectData = is_array($project) ? $project : [];
            $status = (string) ($projectData['status'] ?? '');
            $projectId = (string) ($projectData['project_id'] ?? '');

            if ($status === 'completed') {
                $completedCount++;
            }

            if ($status === 'in_progress' && $projectId !== '') {
                $inProgressProjectIds[] = $projectId;
            }
        }

        $activeCount = 0;
        $onHoldCount = 0;
        $onHoldCutoff = now()->subDays(14);

        if ($inProgressProjectIds !== []) {
            $lastDailyReports = DB::table('daily_reports')
                ->select(['project_id', DB::raw('MAX(report_date) AS last_report_date')])
                ->whereIn('project_id', $inProgressProjectIds)
                ->groupBy('project_id')
                ->get();

            $lastReportMap = [];
            foreach ($lastDailyReports as $row) {
                $projectId = (string) ($row->project_id ?? '');
                $lastDate = $row->last_report_date ?? null;

                if ($projectId !== '' && $lastDate !== null) {
                    $lastReportMap[$projectId] = Carbon::parse($lastDate);
                }
            }

            foreach ($inProgressProjectIds as $projectId) {
                $lastReportDate = $lastReportMap[$projectId] ?? null;

                if ($lastReportDate === null || $lastReportDate->lt($onHoldCutoff)) {
                    $onHoldCount++;

                    continue;
                }

                $activeCount++;
            }
        }

        $statusDistribution = [
            'labels' => ['Aktif', 'Selesai', 'On Hold'],
            'data' => [
                'active' => $activeCount,
                'completed' => $completedCount,
                'on_hold' => $onHoldCount,
            ],
        ];

        $resourceCutoff = now()->subDays(30)->toDateString();

        $laborQuantity = (float) (DB::table('daily_report_labor as drl')
            ->join('daily_reports as dr', 'dr.id', '=', 'drl.daily_report_id')
            ->whereDate('dr.report_date', '>=', $resourceCutoff)
            ->selectRaw('COALESCE(SUM(drl.quantity), 0) AS total')
            ->value('total') ?? 0);

        $equipmentHmUsed = (float) (DB::table('daily_report_equipment as dre')
            ->join('daily_reports as dr', 'dr.id', '=', 'dre.daily_report_id')
            ->whereDate('dr.report_date', '>=', $resourceCutoff)
            ->selectRaw('COALESCE(SUM(dre.hm_used), 0) AS total')
            ->value('total') ?? 0);

        $materialQuantity = (float) (DB::table('daily_report_material_usage as drm')
            ->join('daily_reports as dr', 'dr.id', '=', 'drm.daily_report_id')
            ->whereDate('dr.report_date', '>=', $resourceCutoff)
            ->selectRaw('COALESCE(SUM(drm.quantity), 0) AS total')
            ->value('total') ?? 0);

        $resourceUtilization = [
            'period_days' => 30,
            'labor_quantity' => $laborQuantity,
            'equipment_hm_used' => $equipmentHmUsed,
            'material_quantity' => $materialQuantity,
        ];

        $financial = DB::table('journal_lines as jl')
            ->join('journal_entries as je', 'je.id', '=', 'jl.journal_entry_id')
            ->join('coa as coa', 'coa.id', '=', 'jl.coa_id')
            ->where('je.posted', true)
            ->whereNotNull('jl.project_id')
            ->selectRaw("SUM(CASE WHEN coa.type = 'revenue' THEN (COALESCE(jl.cr_amount, 0) - COALESCE(jl.dr_amount, 0)) ELSE 0 END) AS total_revenue")
            ->selectRaw("SUM(CASE WHEN coa.type = 'expense' THEN (COALESCE(jl.dr_amount, 0) - COALESCE(jl.cr_amount, 0)) ELSE 0 END) AS total_expenses")
            ->first();

        $totalRevenue = (float) ($financial->total_revenue ?? 0);
        $totalExpenses = (float) ($financial->total_expenses ?? 0);
        $profitMargin = $totalRevenue > 0
            ? (float) round((($totalRevenue - $totalExpenses) / $totalRevenue) * 100, 2)
            : 0.0;

        $financialSummary = [
            'total_revenue' => $totalRevenue,
            'total_expenses' => $totalExpenses,
            'profit_margin' => $profitMargin,
        ];

        $projectsOnTrack = (int) ((is_array($portfolio['health'] ?? null) ? $portfolio['health'] : [])['excellent'] ?? 0);
        $overdueCutoff = now()->subDays(7)->toDateString();
        $overdueDailyReports = (int) DB::table('daily_reports')
            ->whereDate('report_date', '<=', $overdueCutoff)
            ->where('status', '!=', 'approved')
            ->count();

        $summary = is_array($portfolio['summary'] ?? null) ? $portfolio['summary'] : [];
        $totalBudget = (float) ($summary['total_budget'] ?? 0);
        $totalActualCost = (float) ($summary['total_actual_cost'] ?? 0);
        $budgetVariance = $totalBudget > 0
            ? (float) round((($totalBudget - $totalActualCost) / $totalBudget) * 100, 2)
            : 0.0;

        $kpiWidgets = [
            'projects_on_track' => $projectsOnTrack,
            'overdue_daily_reports' => $overdueDailyReports,
            'budget_variance' => $budgetVariance,
        ];

        return [
            'statusDistribution' => $statusDistribution,
            'resourceUtilization' => $resourceUtilization,
            'financialSummary' => $financialSummary,
            'kpiWidgets' => $kpiWidgets,
        ];
    }
}
