<?php

namespace App\Domain\Master\Services;

use App\Services\ProjectActionPlanService;
use App\Services\ProjectPriorityService;
use App\Services\ProjectRecommendationService;
use App\Services\ProjectRiskScoringService;
use Illuminate\Support\Facades\DB;

class PortfolioDashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function getPortfolioDashboard(): array
    {
        $projectIds = DB::table('projects')
            ->select(['id'])
            ->orderBy('created_at')
            ->get()
            ->pluck('id')
            ->map(static fn ($id): string => (string) $id)
            ->all();

        $dashboardService = app(DashboardService::class);
        $projectRiskScoringService = app(ProjectRiskScoringService::class);
        $projectRecommendationService = app(ProjectRecommendationService::class);
        $projectPriorityService = app(ProjectPriorityService::class);
        $projectActionPlanService = app(ProjectActionPlanService::class);
        $portfolioTrendService = app(PortfolioTrendService::class);

        $projects = [];
        $totalBudget = 0.0;
        $totalActualCost = 0.0;
        $totalProgress = 0.0;
        $totalSpi = 0.0;
        $spiSamples = 0;
        $totalCpi = 0.0;
        $cpiSamples = 0;
        $activeProjects = 0;
        $completedProjects = 0;

        $health = [
            'not_started' => 0,
            'excellent' => 0,
            'warning' => 0,
            'danger' => 0,
        ];

        $mostCriticalProject = null;

        foreach ($projectIds as $projectId) {

            $dashboard = $dashboardService->getProjectDashboard($projectId);

            $progressPercent = (float) ($dashboard['progress_percent'] ?? 0.0);
            $spi = (float) ($dashboard['spi'] ?? 0.0);
            $rapTotal = (float) ($dashboard['rap_total'] ?? 0.0);
            $actualCost = (float) ($dashboard['actual_cost'] ?? 0.0);
            $rawCpi = $dashboard['cpi'] ?? null;
            $prediction = is_array($dashboard['prediction'] ?? null) ? $dashboard['prediction'] : [];
            $delayRisk = strtolower((string) ($prediction['delay_risk'] ?? 'low'));

            $cpi = $actualCost > 0 ? (float) $rawCpi : null;
            $cpiLabel = $actualCost > 0 ? null : 'No cost data';

            $status = match (true) {
                $progressPercent <= 0.0 => 'not_started',
                $progressPercent >= 100.0 => 'completed',
                default => 'in_progress',
            };

            if ($status === 'completed') {
                $completedProjects++;
            } elseif ($status === 'in_progress') {
                $activeProjects++;
            }

            $healthClass = match (true) {
                $progressPercent <= 0.0 => 'not_started',
                $spi < 0.9 => 'danger',
                $spi < 1.0 => 'warning',
                default => 'excellent',
            };

            $health[$healthClass]++;

            $riskResult = $projectRiskScoringService->score([
                'spi' => $spi,
                'cpi' => $cpi,
                'actual_cost' => $actualCost,
                'progress_percent' => $progressPercent,
                'status' => $status,
                'delay_risk' => $delayRisk,
            ]);

            $riskScore = (int) ($riskResult['risk_score'] ?? 0);
            $riskLevel = (string) ($riskResult['risk_level'] ?? 'low');
            $riskFactors = is_array($riskResult['risk_factors'] ?? null) ? $riskResult['risk_factors'] : [];
            $recommendations = $projectRecommendationService->generate([
                'spi' => $spi,
                'cpi' => $cpi,
                'progress_percent' => $progressPercent,
                'status' => $status,
                'actual_cost' => $actualCost,
                'risk_level' => $riskLevel,
            ]);

            $priorityResult = $projectPriorityService->calculate([
                'risk_score' => $riskScore,
                'progress_percent' => $progressPercent,
                'recommendations' => $recommendations,
            ]);

            $actionPlan = $projectActionPlanService->generate([
                'spi' => $spi,
                'cpi' => $cpi,
                'progress_percent' => $progressPercent,
                'status' => $status,
                'actual_cost' => $actualCost,
                'risk_level' => $riskLevel,
            ]);

            $projectData = [
                'project_id' => $projectId,
                'progress_percent' => round($progressPercent, 2),
                'spi' => round($spi, 4),
                'cpi' => $cpi !== null ? round($cpi, 4) : null,
                'actual_cost' => round($actualCost, 2),
                'cpi_label' => $cpiLabel,
                'status' => $status,
                'health' => $healthClass,
                'risk_score' => $riskScore,
                'risk_level' => $riskLevel,
                'risk_factors' => $riskFactors,
                'recommendations' => $recommendations,
                'priority_score' => (float) ($priorityResult['priority_score'] ?? 0.0),
                'top_recommendation' => $priorityResult['top_recommendation'] ?? null,
                'action_plan' => $actionPlan,
            ];

            $projects[] = $projectData;

            if ($mostCriticalProject === null) {
                $mostCriticalProject = $projectData;
            } else {
                $currentRisk = (int) ($mostCriticalProject['risk_score'] ?? 0);
                $currentSpi = (float) ($mostCriticalProject['spi'] ?? INF);

                if ($riskScore > $currentRisk || ($riskScore === $currentRisk && $spi < $currentSpi)) {
                    $mostCriticalProject = $projectData;
                }
            }

            $totalBudget += $rapTotal;
            $totalActualCost += $actualCost;
            $totalProgress += $progressPercent;

            if ($status !== 'not_started') {
                $totalSpi += $spi;
                $spiSamples++;
            }

            if ($cpi !== null) {
                $totalCpi += $cpi;
                $cpiSamples++;
            }
        }

        usort(
            $projects,
            static function (array $left, array $right): int {
                $leftPriority = (float) ($left['priority_score'] ?? 0);
                $rightPriority = (float) ($right['priority_score'] ?? 0);

                if ($leftPriority !== $rightPriority) {
                    return $rightPriority <=> $leftPriority;
                }

                $leftRisk = (int) ($left['risk_score'] ?? 0);
                $rightRisk = (int) ($right['risk_score'] ?? 0);

                if ($leftRisk !== $rightRisk) {
                    return $rightRisk <=> $leftRisk;
                }

                $leftSpi = (float) ($left['spi'] ?? 0);
                $rightSpi = (float) ($right['spi'] ?? 0);

                return $leftSpi <=> $rightSpi;
            },
        );

        $projectCount = count($projects);
        $averageSpi = $spiSamples > 0 ? round($totalSpi / $spiSamples, 4) : 0.0;
        $averageSpiLabel = match (true) {
            $averageSpi < 0.7 => 'Critical',
            $averageSpi < 1.0 => 'Warning',
            default => 'Healthy',
        };

        $portfolioHealth = [
            'status' => $averageSpiLabel,
            'message' => match ($averageSpiLabel) {
                'Critical' => 'Portfolio delivery trend is critical. Immediate intervention is required.',
                'Warning' => 'Portfolio is behind target and needs close monitoring.',
                default => 'Portfolio performance is generally healthy and on track.',
            },
            'avg_spi' => $averageSpi,
        ];

        $topRiskProjects = $projects;

        usort(
            $topRiskProjects,
            static function (array $left, array $right): int {
                $leftRisk = (int) ($left['risk_score'] ?? 0);
                $rightRisk = (int) ($right['risk_score'] ?? 0);

                if ($leftRisk !== $rightRisk) {
                    return $rightRisk <=> $leftRisk;
                }

                $leftSpi = (float) ($left['spi'] ?? 0);
                $rightSpi = (float) ($right['spi'] ?? 0);

                return $leftSpi <=> $rightSpi;
            },
        );

        $topRiskProjects = array_slice($topRiskProjects, 0, 3);
        $priorityActions = array_slice($projects, 0, 3);
        $portfolioTrend = $portfolioTrendService->compareLatestVsPrevious();

        return [
            'summary' => [
                'total_projects' => $projectCount,
                'active_projects' => $activeProjects,
                'completed_projects' => $completedProjects,
                'total_budget' => round($totalBudget, 2),
                'total_actual_cost' => round($totalActualCost, 2),
                'average_progress' => $projectCount > 0 ? round($totalProgress / $projectCount, 2) : 0.0,
                'average_spi' => $averageSpi,
                'average_spi_label' => $averageSpiLabel,
                'average_cpi' => $cpiSamples > 0 ? round($totalCpi / $cpiSamples, 4) : null,
            ],
            'health' => $health,
            'projects' => $projects,
            'most_critical_project' => $mostCriticalProject,
            'portfolio_health' => $portfolioHealth,
            'top_risk_projects' => $topRiskProjects,
            'priority_actions' => $priorityActions,
            'portfolio_trend' => $portfolioTrend,
        ];
    }
}
