<?php

namespace App\Domain\Master\Services;

use Illuminate\Support\Facades\DB;

class DashboardRapItemService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function getProjectRapItems(string $projectId): array
    {
        $rapTotal = (float) DB::table('rap_headers')
            ->where('project_id', $projectId)
            ->sum('total_value');

        $materialCostSub = DB::table('rap_materials')
            ->select('rap_item_id', DB::raw('SUM(total_cost) as material_cost'))
            ->groupBy('rap_item_id');

        $equipmentCostSub = DB::table('rap_equipment')
            ->select('rap_item_id', DB::raw('SUM(total_cost) as equipment_cost'))
            ->groupBy('rap_item_id');

        $laborCostSub = DB::table('rap_labor_rates')
            ->select('rap_item_id', DB::raw('SUM(total_cost) as labor_cost'))
            ->groupBy('rap_item_id');

        $overheadCostSub = DB::table('rap_overheads')
            ->select('rap_item_id', DB::raw('SUM(total_cost) as overhead_cost'))
            ->groupBy('rap_item_id');

        $actualVolumeSub = DB::table('daily_report_work_items as work_items')
            ->join('daily_reports as reports', 'reports.id', '=', 'work_items.daily_report_id')
            ->where('reports.project_id', $projectId)
            ->select('work_items.rap_item_id', DB::raw('SUM(work_items.volume_actual) as actual_volume'))
            ->groupBy('work_items.rap_item_id');

        $leafItems = DB::table('rap_items as rap')
            ->join('rap_headers as headers', 'headers.id', '=', 'rap.rap_header_id')
            ->leftJoin('rap_items as child', function ($join): void {
                $join->on('child.parent_id', '=', 'rap.id')
                    ->on('child.rap_header_id', '=', 'rap.rap_header_id');
            })
            ->leftJoinSub($materialCostSub, 'material_costs', fn ($join) => $join->on('material_costs.rap_item_id', '=', 'rap.id'))
            ->leftJoinSub($equipmentCostSub, 'equipment_costs', fn ($join) => $join->on('equipment_costs.rap_item_id', '=', 'rap.id'))
            ->leftJoinSub($laborCostSub, 'labor_costs', fn ($join) => $join->on('labor_costs.rap_item_id', '=', 'rap.id'))
            ->leftJoinSub($overheadCostSub, 'overhead_costs', fn ($join) => $join->on('overhead_costs.rap_item_id', '=', 'rap.id'))
            ->leftJoinSub($actualVolumeSub, 'actual_volumes', fn ($join) => $join->on('actual_volumes.rap_item_id', '=', 'rap.id'))
            ->where('headers.project_id', $projectId)
            ->whereNull('child.id')
            ->orderBy('rap.sort_order')
            ->orderBy('rap.code')
            ->select([
                'rap.id',
                'rap.code',
                'rap.description',
                'rap.volume_planned',
                DB::raw('COALESCE(actual_volumes.actual_volume, 0) as actual_volume'),
                DB::raw('COALESCE(material_costs.material_cost, 0) as material_cost'),
                DB::raw('COALESCE(equipment_costs.equipment_cost, 0) as equipment_cost'),
                DB::raw('COALESCE(labor_costs.labor_cost, 0) as labor_cost'),
                DB::raw('COALESCE(overhead_costs.overhead_cost, 0) as overhead_cost'),
            ])
            ->get();

        $projectActualCost = (float) DB::table('journal_lines')
            ->where('project_id', $projectId)
            ->sum('dr_amount');

        $itemsWithPlannedCost = $leafItems->map(function ($item) {
            $componentPlannedCost = (float) $item->material_cost
                + (float) $item->equipment_cost
                + (float) $item->labor_cost
                + (float) $item->overhead_cost;

            return [
                'id' => (string) $item->id,
                'code' => (string) $item->code,
                'description' => (string) ($item->description ?? ''),
                'planned_volume' => (float) $item->volume_planned,
                'actual_volume' => (float) $item->actual_volume,
                'component_planned_cost' => $componentPlannedCost,
            ];
        });

        $totalComponentPlannedCost = (float) $itemsWithPlannedCost->sum('component_planned_cost');
        $itemCount = $itemsWithPlannedCost->count();

        $itemsWithPlannedCost = $itemsWithPlannedCost->values()->map(
            function (array $item, int $index) use ($rapTotal, $totalComponentPlannedCost, $itemCount): array {
                if ($rapTotal <= 0) {
                    $item['planned_cost'] = 0.0;

                    return $item;
                }

                if ($totalComponentPlannedCost > 0) {
                    $allocatedPlannedCost = $rapTotal * ($item['component_planned_cost'] / $totalComponentPlannedCost);
                } elseif ($itemCount > 0) {
                    $allocatedPlannedCost = $rapTotal / $itemCount;
                } else {
                    $allocatedPlannedCost = 0.0;
                }

                $item['planned_cost'] = (float) $allocatedPlannedCost;

                return $item;
            }
        );

        $totalPlannedCost = (float) $itemsWithPlannedCost->sum('planned_cost');

        $results = $itemsWithPlannedCost
            ->map(function (array $item) use ($projectActualCost, $totalPlannedCost): array {
                $progressPercentRaw = $item['planned_volume'] > 0
                    ? ($item['actual_volume'] / $item['planned_volume']) * 100
                    : 0.0;
                $progressPercent = min(100.0, max(0.0, $progressPercentRaw));

                $actualCost = 0.0;

                if ($projectActualCost > 0 && $totalPlannedCost > 0) {
                    $actualCost = $projectActualCost * ($item['planned_cost'] / $totalPlannedCost);
                } elseif ($item['planned_cost'] > 0) {
                    $actualCost = $item['planned_cost'] * ($progressPercent / 100);
                }

                $varianceCost = $item['planned_cost'] - $actualCost;
                $expectedProgress = 50.0;
                $progressGap = $progressPercent - $expectedProgress;
                $costRatio = $item['planned_cost'] > 0
                    ? ($actualCost / $item['planned_cost'])
                    : 0.0;

                $status = match (true) {
                    $item['actual_volume'] == 0.0 => 'not_started',
                    $progressPercent > 0 && $progressPercent < 20 => 'early_stage',
                    $progressPercent >= 20 && $progressPercent < 80 => 'in_progress',
                    $progressPercent >= 80 && $progressPercent < 100 => 'near_complete',
                    $progressPercent == 100.0 => 'completed',
                    default => 'not_started',
                };

                $costStatus = $actualCost > $item['planned_cost']
                    ? 'over_budget'
                    : 'under_budget';

                $costEfficiency = $costStatus === 'over_budget'
                    ? 'inefficient'
                    : 'efficient';

                $progressHealth = match ($status) {
                    'not_started' => 'starting',
                    'early_stage' => 'slow',
                    'in_progress' => 'on_track',
                    'near_complete' => 'finishing',
                    'completed' => 'done',
                    default => 'starting',
                };

                $severity = match (true) {
                    $costStatus === 'over_budget' => 'high',
                    $progressHealth === 'slow' => 'medium',
                    default => 'low',
                };

                return [
                    'rap_item_id' => $item['id'],
                    'code' => $item['code'],
                    'description' => $item['description'],
                    'planned_volume' => (float) round($item['planned_volume'], 4),
                    'actual_volume' => (float) round($item['actual_volume'], 4),
                    'progress_percent' => (float) round($progressPercent, 2),
                    'progress_gap' => (float) round($progressGap, 2),
                    'planned_cost' => (float) round($item['planned_cost'], 2),
                    'actual_cost' => (float) round($actualCost, 2),
                    'variance_cost' => (float) round($varianceCost, 2),
                    'cost_ratio' => (float) round($costRatio, 4),
                    'status' => $status,
                    'cost_status' => $costStatus,
                    'severity' => $severity,
                    'performance' => [
                        'cost_efficiency' => $costEfficiency,
                        'progress_health' => $progressHealth,
                    ],
                ];
            })
            ->values();

        $plannedDifference = round($rapTotal - (float) $results->sum('planned_cost'), 2);
        $actualDifference = round($projectActualCost - (float) $results->sum('actual_cost'), 2);

        if ($results->isNotEmpty()) {
            $lastIndex = $results->count() - 1;
            $lastItem = $results->get($lastIndex);

            if (is_array($lastItem)) {
                $lastItem['planned_cost'] = round(((float) $lastItem['planned_cost']) + $plannedDifference, 2);
                $lastItem['actual_cost'] = round(((float) $lastItem['actual_cost']) + $actualDifference, 2);
                $lastItem['variance_cost'] = round($lastItem['planned_cost'] - $lastItem['actual_cost'], 2);
                $lastItem['cost_ratio'] = (float) ($lastItem['planned_cost'] > 0
                    ? round($lastItem['actual_cost'] / $lastItem['planned_cost'], 4)
                    : 0.0);
                $lastItem['cost_status'] = $lastItem['actual_cost'] > $lastItem['planned_cost']
                    ? 'over_budget'
                    : 'under_budget';
                $lastItem['performance']['cost_efficiency'] = $lastItem['cost_status'] === 'over_budget'
                    ? 'inefficient'
                    : 'efficient';
                $lastItem['severity'] = match (true) {
                    $lastItem['cost_status'] === 'over_budget' => 'high',
                    ($lastItem['performance']['progress_health'] ?? '') === 'slow' => 'medium',
                    default => 'low',
                };

                $results->put($lastIndex, $lastItem);
            }
        }

        return $results->all();
    }
}
