<?php

namespace App\Domain\Master\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProjectProgressCurveService
{
    /**
     * @return array<string, mixed>
     */
    public function getProjectProgressCurve(string $projectId): array
    {
        $rapTotal = (float) DB::table('rap_headers')
            ->where('project_id', $projectId)
            ->sum('total_value');

        $totalPlannedVolume = (float) DB::table('rap_items as rap')
            ->join('rap_headers as headers', 'headers.id', '=', 'rap.rap_header_id')
            ->leftJoin('rap_items as child', function ($join): void {
                $join->on('child.parent_id', '=', 'rap.id')
                    ->on('child.rap_header_id', '=', 'rap.rap_header_id');
            })
            ->where('headers.project_id', $projectId)
            ->whereNull('child.id')
            ->sum('rap.volume_planned');

        $reportDates = DB::table('daily_reports')
            ->where('project_id', $projectId)
            ->whereNotNull('report_date')
            ->select('report_date')
            ->distinct()
            ->orderBy('report_date')
            ->pluck('report_date')
            ->map(static fn ($date): string => (string) $date)
            ->values();

        if ($reportDates->isEmpty()) {
            return [
                'project_id' => $projectId,
                'curve' => [],
                'summary' => [
                    'latest_planned_progress' => 0.0,
                    'latest_actual_progress' => 0.0,
                    'latest_planned_cost' => 0.0,
                    'latest_actual_cost' => 0.0,
                ],
                'forecast' => [
                    'eac' => null,
                    'etc' => null,
                    'variance' => null,
                ],
            ];
        }

        $lastReportDate = (string) $reportDates->last();

        $actualVolumeByDate = DB::table('daily_report_work_items as work_items')
            ->join('daily_reports as reports', 'reports.id', '=', 'work_items.daily_report_id')
            ->where('reports.project_id', $projectId)
            ->whereIn('reports.report_date', $reportDates->all())
            ->groupBy('reports.report_date')
            ->orderBy('reports.report_date')
            ->selectRaw('reports.report_date as report_date, SUM(work_items.volume_actual) as total_actual_volume')
            ->get()
            ->keyBy('report_date');

        $actualCostByDateRows = DB::table('journal_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->where('lines.project_id', $projectId)
            ->whereDate('entries.journal_date', '<=', $lastReportDate)
            ->groupBy('entries.journal_date')
            ->orderBy('entries.journal_date')
            ->selectRaw('entries.journal_date as journal_date, SUM(lines.dr_amount) as total_actual_cost')
            ->get()
            ->values();

        $curve = $this->buildCurve(
            $reportDates,
            $actualVolumeByDate,
            $actualCostByDateRows,
            $totalPlannedVolume,
            $rapTotal,
        );

        $latest = $curve[count($curve) - 1] ?? [
            'planned_progress' => 0.0,
            'actual_progress' => 0.0,
            'planned_cost' => 0.0,
            'actual_cost' => 0.0,
            'cpi' => null,
        ];

        $latestCpi = is_numeric($latest['cpi']) ? (float) $latest['cpi'] : null;
        $eac = ($latestCpi !== null && $latestCpi != 0.0)
            ? ($rapTotal / $latestCpi)
            : null;
        $roundedEac = $eac !== null ? round($eac, 2) : null;
        $etc = $roundedEac !== null
            ? max(0.0, $roundedEac - (float) $latest['actual_cost'])
            : null;
        $variance = $roundedEac !== null
            ? ((float) $latest['planned_cost'] - $roundedEac)
            : null;

        return [
            'project_id' => $projectId,
            'curve' => $curve,
            'summary' => [
                'latest_planned_progress' => $latest['planned_progress'],
                'latest_actual_progress' => $latest['actual_progress'],
                'latest_planned_cost' => $latest['planned_cost'],
                'latest_actual_cost' => $latest['actual_cost'],
            ],
            'forecast' => [
                'eac' => $roundedEac,
                'etc' => $etc !== null ? round($etc, 2) : null,
                'variance' => $variance !== null ? round($variance, 2) : null,
            ],
        ];
    }

    /**
     * @param  Collection<int, string>  $reportDates
     * @param  Collection<int, object>  $actualVolumeByDate
     * @param  Collection<int, object>  $actualCostByDateRows
     * @return array<int, array<string, float|string|null>>
     */
    private function buildCurve(
        Collection $reportDates,
        Collection $actualVolumeByDate,
        Collection $actualCostByDateRows,
        float $totalPlannedVolume,
        float $rapTotal,
    ): array {
        $totalDates = $reportDates->count();
        $cumulativeActualVolume = 0.0;
        $cumulativeActualCost = 0.0;
        $costIndex = 0;
        $costRowCount = $actualCostByDateRows->count();

        return $reportDates
            ->values()
            ->map(function (string $date, int $index) use (
                $totalDates,
                $totalPlannedVolume,
                $rapTotal,
                $actualVolumeByDate,
                $actualCostByDateRows,
                &$cumulativeActualVolume,
                &$cumulativeActualCost,
                &$costIndex,
                $costRowCount,
            ): array {
                $dayActualVolume = (float) ($actualVolumeByDate->get($date)->total_actual_volume ?? 0);
                while ($costIndex < $costRowCount) {
                    $costRow = $actualCostByDateRows->get($costIndex);
                    $costDate = (string) ($costRow->journal_date ?? '');

                    if ($costDate > $date) {
                        break;
                    }

                    $cumulativeActualCost += (float) ($costRow->total_actual_cost ?? 0);
                    $costIndex++;
                }

                $cumulativeActualVolume += $dayActualVolume;

                $plannedProgress = $totalPlannedVolume > 0
                    ? (($index + 1) / $totalDates) * 100
                    : 0.0;

                $actualProgress = $totalPlannedVolume > 0
                    ? ($cumulativeActualVolume / $totalPlannedVolume) * 100
                    : 0.0;
                $actualProgress = min(100.0, max(0.0, $actualProgress));

                $plannedCost = $rapTotal * ($plannedProgress / 100);
                $earnedValue = $plannedCost * ($actualProgress / 100);
                $spi = $plannedProgress > 0
                    ? ($actualProgress / $plannedProgress)
                    : null;
                $cpi = $cumulativeActualCost > 0
                    ? ($earnedValue / $cumulativeActualCost)
                    : null;

                return [
                    'date' => $date,
                    'planned_progress' => round($plannedProgress, 2),
                    'actual_progress' => round($actualProgress, 2),
                    'planned_cost' => round($plannedCost, 2),
                    'actual_cost' => round($cumulativeActualCost, 2),
                    'earned_value' => round($earnedValue, 2),
                    'spi' => $spi !== null ? round($spi, 4) : null,
                    'cpi' => $cpi !== null ? round($cpi, 4) : null,
                ];
            })
            ->all();
    }
}
