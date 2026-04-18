<?php

namespace App\Domain\Master\Services;

use App\Domain\Master\Models\ProjectRiskSnapshot;
use App\Services\AlertDetectionService;
use App\Services\ProjectRiskScoringService;
use Illuminate\Support\Facades\DB;

class ProjectRiskSnapshotService
{
    public function storeDailySnapshots(?string $snapshotDate = null): int
    {
        $date = $snapshotDate ?? now()->toDateString();

        $projectIds = DB::table('projects')
            ->select(['id'])
            ->orderBy('created_at')
            ->get()
            ->pluck('id')
            ->map(static fn ($id): string => (string) $id)
            ->all();

        /** @var DashboardService $dashboardService */
        $dashboardService = app(DashboardService::class);
        /** @var ProjectRiskScoringService $projectRiskScoringService */
        $projectRiskScoringService = app(ProjectRiskScoringService::class);

        DB::transaction(function () use ($projectIds, $dashboardService, $projectRiskScoringService, $date): void {
            foreach ($projectIds as $projectId) {
                $dashboard = $dashboardService->getProjectDashboard($projectId);

                $progressPercent = $this->toFloat($dashboard['progress_percent'] ?? 0);
                $spi = $this->toFloat($dashboard['spi'] ?? 0);
                $actualCost = $this->toFloat($dashboard['actual_cost'] ?? 0);
                $rawCpi = $dashboard['cpi'] ?? null;
                $prediction = is_array($dashboard['prediction'] ?? null) ? $dashboard['prediction'] : [];
                $delayRisk = strtolower((string) ($prediction['delay_risk'] ?? 'low'));

                $status = match (true) {
                    $progressPercent <= 0.0 => 'not_started',
                    $progressPercent >= 100.0 => 'completed',
                    default => 'in_progress',
                };

                $cpi = $actualCost > 0 ? $this->toFloat($rawCpi) : null;

                $riskResult = $projectRiskScoringService->score([
                    'spi' => $spi,
                    'cpi' => $cpi,
                    'actual_cost' => $actualCost,
                    'progress_percent' => $progressPercent,
                    'status' => $status,
                    'delay_risk' => $delayRisk,
                ]);

                ProjectRiskSnapshot::query()->updateOrCreate(
                    [
                        'project_id' => $projectId,
                        'snapshot_date' => $date,
                    ],
                    [
                        'progress_percent' => round($progressPercent, 2),
                        'spi' => round($spi, 4),
                        'cpi' => $cpi !== null ? round($cpi, 4) : null,
                        'risk_score' => (int) ($riskResult['risk_score'] ?? 0),
                        'risk_level' => (string) ($riskResult['risk_level'] ?? 'low'),
                        'status' => $status,
                    ],
                );
            }
        });

        /** @var AlertDetectionService $alertDetectionService */
        $alertDetectionService = app(AlertDetectionService::class);
        $alertDetectionService->detectAndStore();

        return count($projectIds);
    }

    private function toFloat(mixed $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }
}
