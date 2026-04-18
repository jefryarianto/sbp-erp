<?php

namespace App\Domain\Master\Services;

use App\Domain\Master\Models\ProjectRiskSnapshot;
use Illuminate\Support\Facades\Schema;

class ProjectRiskTrendService
{
    /**
     * @return array{project_id:string,trend:array<int,array<string,mixed>>,change:float|null,insight:string,risk_alert_level:string|null,risk_alert_message:string|null}
     */
    public function getProjectRiskTrend(string $projectId): array
    {
        if (! Schema::hasTable('project_risk_snapshots')) {
            return [
                'project_id' => $projectId,
                'trend' => [],
                'change' => null,
                'insight' => 'stable',
                'risk_alert_level' => null,
                'risk_alert_message' => null,
            ];
        }

        $trend = ProjectRiskSnapshot::query()
            ->where('project_id', $projectId)
            ->orderBy('snapshot_date')
            ->get([
                'snapshot_date',
                'progress_percent',
                'spi',
                'cpi',
                'risk_score',
                'risk_level',
                'status',
            ])
            ->map(static function (ProjectRiskSnapshot $snapshot): array {
                return [
                    'snapshot_date' => (string) $snapshot->snapshot_date,
                    'progress_percent' => round((float) $snapshot->progress_percent, 2),
                    'spi' => round((float) $snapshot->spi, 4),
                    'cpi' => $snapshot->cpi !== null ? round((float) $snapshot->cpi, 4) : null,
                    'risk_score' => (int) $snapshot->risk_score,
                    'risk_level' => (string) $snapshot->risk_level,
                    'status' => (string) $snapshot->status,
                ];
            })
            ->values()
            ->all();

        $change = null;
        $insight = 'stable';
        $riskAlertLevel = null;
        $riskAlertMessage = null;

        if (count($trend) >= 2) {
            $latest = $trend[count($trend) - 1];
            $previous = $trend[count($trend) - 2];

            $change = round((float) ($latest['risk_score'] ?? 0) - (float) ($previous['risk_score'] ?? 0), 2);
            $insight = $this->buildInsight($change);

            $riskAlert = $this->buildRiskAlert($change);
            $riskAlertLevel = $riskAlert['level'];
            $riskAlertMessage = $riskAlert['message'];
        }

        return [
            'project_id' => $projectId,
            'trend' => $trend,
            'change' => $change,
            'insight' => $insight,
            'risk_alert_level' => $riskAlertLevel,
            'risk_alert_message' => $riskAlertMessage,
        ];
    }

    private function buildInsight(float $change): string
    {
        if ($change > 0) {
            return 'risk increasing';
        }

        if ($change < 0) {
            return 'risk decreasing';
        }

        return 'stable';
    }

    /**
     * @return array{level:string,message:string}
     */
    private function buildRiskAlert(float $change): array
    {
        if ($change >= 15) {
            return [
                'level' => 'danger',
                'message' => sprintf('Risk increased sharply by %s points', number_format($change, 2, '.', ',')),
            ];
        }

        if ($change >= 8) {
            return [
                'level' => 'warning',
                'message' => sprintf('Risk increased by %s points', number_format($change, 2, '.', ',')),
            ];
        }

        if ($change <= -15) {
            return [
                'level' => 'good',
                'message' => sprintf('Risk improved significantly by %s points', number_format(abs($change), 2, '.', ',')),
            ];
        }

        if ($change < 0) {
            return [
                'level' => 'good',
                'message' => sprintf('Risk improved by %s points', number_format(abs($change), 2, '.', ',')),
            ];
        }

        return [
            'level' => 'neutral',
            'message' => 'Risk remains stable',
        ];
    }
}
