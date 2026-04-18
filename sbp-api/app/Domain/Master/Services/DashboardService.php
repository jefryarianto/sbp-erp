<?php

namespace App\Domain\Master\Services;

use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function getProjectDashboard(string $projectId): array
    {
        $journalLines = DB::table('journal_lines')
            ->leftJoin('coa', 'coa.id', '=', 'journal_lines.coa_id')
            ->where('journal_lines.project_id', $projectId)
            ->select([
                'journal_lines.dr_amount',
                'journal_lines.description as line_description',
                'coa.name as coa_name',
            ])
            ->get();

        $materialCostRaw = 0.0;
        $laborCostRaw = 0.0;
        $equipmentCostRaw = 0.0;

        foreach ($journalLines as $line) {
            $amount = (float) ($line->dr_amount ?? 0);
            $keywords = strtolower(trim((string) ($line->line_description ?? '').' '.(string) ($line->coa_name ?? '')));

            if (str_contains($keywords, 'material')) {
                $materialCostRaw += $amount;

                continue;
            }

            if (str_contains($keywords, 'labor') || str_contains($keywords, 'tenaga kerja')) {
                $laborCostRaw += $amount;

                continue;
            }

            if (str_contains($keywords, 'equipment') || str_contains($keywords, 'peralatan')) {
                $equipmentCostRaw += $amount;

                continue;
            }

            // Keep simple: uncategorized cost is treated as material.
            $materialCostRaw += $amount;
        }

        $rapTotal = (float) DB::table('rap_headers')
            ->where('project_id', $projectId)
            ->sum('total_value');

        $actualCost = $materialCostRaw + $laborCostRaw + $equipmentCostRaw;

        $plannedVolumeTotal = (float) DB::table('rap_items as rap')
            ->join('rap_headers as headers', 'headers.id', '=', 'rap.rap_header_id')
            ->leftJoin('rap_items as rap_child', function ($join): void {
                $join->on('rap_child.parent_id', '=', 'rap.id')
                    ->on('rap_child.rap_header_id', '=', 'rap.rap_header_id');
            })
            ->where('headers.project_id', $projectId)
            ->whereNull('rap_child.id')
            ->sum('rap.volume_planned');

        $actualProgressVolumeTotal = (float) DB::table('daily_report_work_items as work_items')
            ->join('daily_reports as reports', 'reports.id', '=', 'work_items.daily_report_id')
            ->join('rap_items as rap', 'rap.id', '=', 'work_items.rap_item_id')
            ->join('rap_headers as headers', 'headers.id', '=', 'rap.rap_header_id')
            ->leftJoin('rap_items as rap_child', function ($join): void {
                $join->on('rap_child.parent_id', '=', 'rap.id')
                    ->on('rap_child.rap_header_id', '=', 'rap.rap_header_id');
            })
            ->where('reports.project_id', $projectId)
            ->where('headers.project_id', $projectId)
            ->whereNull('rap_child.id')
            ->sum('work_items.volume_actual');

        $progressPercentRaw = $plannedVolumeTotal > 0
            ? ($actualProgressVolumeTotal / $plannedVolumeTotal) * 100
            : 0.0;
        $progressPercent = min(100.0, max(0.0, $progressPercentRaw));

        // V1 simplification: planned cost/value uses RAP total.
        $plannedCost = $rapTotal;
        $plannedValue = $plannedCost;
        $earnedValue = $plannedCost * ($progressPercent / 100);

        $remainingBudget = $rapTotal - $actualCost;
        $costVariance = $plannedCost - $actualCost;
        $spi = $plannedValue > 0 ? ($earnedValue / $plannedValue) : 0.0;
        $cpi = $actualCost > 0 ? ($earnedValue / $actualCost) : 0.0;

        if ($rapTotal <= 0) {
            $progressPercent = 0.0;
            $plannedCost = 0.0;
            $plannedValue = 0.0;
            $earnedValue = 0.0;
            $remainingBudget = 0.0;
            $costVariance = 0.0;
            $spi = 0.0;
            $cpi = 0.0;
        }

        $materialCost = round($materialCostRaw, 2);
        $laborCost = round($laborCostRaw, 2);
        $equipmentCost = round($equipmentCostRaw, 2);
        $actualCostRounded = round($actualCost, 2);
        $breakdownDiff = round($actualCostRounded - ($materialCost + $laborCost + $equipmentCost), 2);

        if ($breakdownDiff !== 0.0) {
            $materialCost += $breakdownDiff;
        }

        $alerts = [];
        $costVarianceRounded = round($costVariance, 2);
        $remainingBudgetRounded = round($remainingBudget, 2);
        $spiRounded = round($spi, 4);
        $cpiRounded = round($cpi, 4);

        if ($cpi < 0.9) {
            $alerts[] = [
                'type' => 'cost',
                'level' => 'danger',
                'message' => sprintf(
                    'Cost performance is unfavorable: CPI %s and variance %s. Project is over budget by %s.',
                    number_format($cpiRounded, 4, '.', ','),
                    number_format($costVarianceRounded, 2, '.', ','),
                    number_format(abs(min($costVarianceRounded, 0)), 2, '.', ',')
                ),
            ];
        } elseif ($cpi <= 1.1) {
            $alerts[] = [
                'type' => 'cost',
                'level' => 'normal',
                'message' => sprintf(
                    'Cost is on track with CPI %s and remaining budget %s.',
                    number_format($cpiRounded, 4, '.', ','),
                    number_format($remainingBudgetRounded, 2, '.', ',')
                ),
            ];
        } else {
            $alerts[] = [
                'type' => 'cost',
                'level' => 'good',
                'message' => sprintf(
                    'Cost efficiency is strong: CPI %s with favorable variance %s.',
                    number_format($cpiRounded, 4, '.', ','),
                    number_format($costVarianceRounded, 2, '.', ',')
                ),
            ];
        }

        if ($spi < 0.8) {
            $alerts[] = [
                'type' => 'progress',
                'level' => 'danger',
                'message' => sprintf(
                    'Schedule performance is critical: SPI %s with actual progress at %s%% versus plan %s%%.',
                    number_format($spiRounded, 4, '.', ','),
                    number_format(round($progressPercent, 2), 2, '.', ','),
                    '100.00'
                ),
            ];
        } elseif ($spi < 1) {
            $alerts[] = [
                'type' => 'progress',
                'level' => 'warning',
                'message' => sprintf(
                    'Project progress is slightly behind target: SPI %s and progress %s%%.',
                    number_format($spiRounded, 4, '.', ','),
                    number_format(round($progressPercent, 2), 2, '.', ',')
                ),
            ];
        } else {
            $alerts[] = [
                'type' => 'progress',
                'level' => 'good',
                'message' => sprintf(
                    'Project is on schedule with SPI %s and progress %s%%.',
                    number_format($spiRounded, 4, '.', ','),
                    number_format(round($progressPercent, 2), 2, '.', ',')
                ),
            ];
        }

        if ($progressPercent < 5) {
            $alerts[] = [
                'type' => 'stage',
                'level' => 'info',
                'message' => 'Project just started',
            ];
        }

        $plannedProgress = 100.0;
        $actualProgress = round($progressPercent, 2);
        $delayGap = round($plannedProgress - $actualProgress, 2);
        $delayRisk = $this->getDelayRisk($delayGap);
        $predictionMessage = $this->getDelayRiskMessage($delayRisk);
        $recommendations = $this->buildRecommendations(
            $spiRounded,
            $cpiRounded,
            $actualCostRounded,
            $actualProgress,
        );

        $result = [
            'project_id' => $projectId,
            'rap_total' => round($rapTotal, 2),
            'actual_cost' => $actualCostRounded,
            'progress_raw' => round($progressPercentRaw, 2),
            'progress_percent' => round($progressPercent, 2),
            'remaining_budget' => round($remainingBudget, 2),
            'cost_variance' => round($costVariance, 2),
            'spi' => $spiRounded,
            'cpi' => $cpiRounded,
            'spi_label' => $this->getSpiLabel($spiRounded),
            'cpi_label' => $this->getCpiLabel($cpiRounded),
            'cpi_note' => $cpiRounded > 2 ? 'Very High (check cost completeness)' : null,
            'project_health' => $this->getProjectHealth($spiRounded, $cpiRounded),
            'cost_breakdown' => [
                'material' => $materialCost,
                'labor' => $laborCost,
                'equipment' => $equipmentCost,
            ],
            'alerts' => $alerts,
            'prediction' => [
                'delay_gap' => $delayGap,
                'delay_risk' => $delayRisk,
                'message' => $predictionMessage,
            ],
            'predictive_insight' => [
                'delay_risk' => $delayRisk,
                'message' => $predictionMessage,
            ],
            'recommendations' => $recommendations,
        ];

        if ($rapTotal <= 0) {
            $result['warning'] = 'No RAP data found for this project';
        } elseif ($progressPercentRaw > 100) {
            $result['warning'] = 'Actual volume exceeds planned volume';
        }

        return $result;
    }

    private function getSpiLabel(float $spi): string
    {
        return match (true) {
            $spi >= 1 => 'On Schedule',
            $spi >= 0.9 => 'Slightly Behind',
            $spi > 0 => 'Delayed',
            default => 'No Progress Data',
        };
    }

    private function getCpiLabel(float $cpi): string
    {
        return match (true) {
            $cpi > 1.1 => 'Very Efficient',
            $cpi >= 0.9 => 'Controlled',
            $cpi > 0 => 'Inefficient',
            default => 'No Cost Data',
        };
    }

    private function getDelayRisk(float $delayGap): string
    {
        return match (true) {
            $delayGap > 20 => 'high',
            $delayGap > 10 => 'medium',
            default => 'low',
        };
    }

    private function getDelayRiskMessage(string $delayRisk): string
    {
        return match ($delayRisk) {
            'high' => 'Project is significantly behind schedule',
            'medium' => 'Project is slightly behind schedule',
            default => 'Project progress is within acceptable range',
        };
    }

    /**
     * @return array<int, string>
     */
    private function buildRecommendations(float $spi, float $cpi, float $actualCost, float $progressPercent): array
    {
        $recommendations = [];

        if ($spi < 0.8) {
            $recommendations[] = 'Project is delayed, consider adding field resources or revising execution plan';
        }

        if ($cpi > 2.0) {
            $recommendations[] = 'Cost efficiency is unusually high, review cost completeness and data quality';
        }

        if ($cpi < 1.0 && $actualCost > 0) {
            $recommendations[] = 'Project is over budget, review major cost drivers';
        }

        if ($progressPercent == 0.0) {
            $recommendations[] = 'Project has not started yet, verify readiness and mobilization plan';
        }

        if ($recommendations === []) {
            $recommendations[] = 'Project is performing within expected range';
        }

        return $recommendations;
    }

    /**
     * @return array<string, string>
     */
    private function getProjectHealth(float $spi, float $cpi): array
    {
        return match (true) {
            $spi >= 1 && $cpi > 1.1 => [
                'status' => 'Excellent',
                'tone' => 'good',
                'message' => 'Schedule and cost performance are both outperforming plan.',
            ],
            $spi >= 1 && $cpi >= 0.9 => [
                'status' => 'Healthy',
                'tone' => 'good',
                'message' => 'Project is on schedule and cost remains controlled.',
            ],
            $spi >= 0.9 && $cpi >= 0.9 => [
                'status' => 'Watch',
                'tone' => 'warning',
                'message' => 'Project is broadly stable but should be monitored closely.',
            ],
            default => [
                'status' => 'Critical',
                'tone' => 'danger',
                'message' => 'Project needs intervention on schedule, cost, or both.',
            ],
        };
    }
}
