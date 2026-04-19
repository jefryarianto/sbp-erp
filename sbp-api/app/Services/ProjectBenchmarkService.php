<?php

namespace App\Services;

use App\Domain\Master\Services\PortfolioDashboardService;
use Illuminate\Support\Arr;

class ProjectBenchmarkService
{
    public function __construct(
        private readonly PortfolioDashboardService $portfolioDashboardService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function calculate(string $projectId): array
    {
        $portfolio = $this->portfolioDashboardService->getPortfolioDashboard();
        $projects = $portfolio['projects'] ?? [];

        $totalProjects = count($projects);

        if ($totalProjects === 0) {
            return [
                'risk_rank' => null,
                'spi_rank' => null,
                'cpi_rank' => null,
                'progress_rank' => null,
                'total_projects_in_comparison' => 0,
                'vs_avg_spi' => 0.0,
                'vs_avg_cpi' => 0.0,
                'vs_avg_progress' => 0.0,
                'summary_text' => 'Tidak ada proyek lain untuk perbandingan.',
                'status' => 'neutral',
            ];
        }

        $avg_spi = Arr::average($projects, static fn (array $p): float => (float) ($p['spi'] ?? 0));
        $avg_cpi = Arr::average($projects, static fn (array $p): float => (float) ($p['cpi'] ?? 0));
        $avg_progress = Arr::average($projects, static fn (array $p): float => (float) ($p['progress_percent'] ?? 0));

        usort($projects, static fn (array $a, array $b): int => (int) ($b['risk_score'] ?? 0) <=> (int) ($a['risk_score'] ?? 0));
        $riskRank = array_search($projectId, array_column($projects, 'project_id'), true) + 1;

        usort($projects, static fn (array $a, array $b): int => (float) ($b['spi'] ?? 0) <=> (float) ($a['spi'] ?? 0));
        $spiRank = array_search($projectId, array_column($projects, 'project_id'), true) + 1;

        usort($projects, static fn (array $a, array $b): int => (float) ($b['cpi'] ?? 0) <=> (float) ($a['cpi'] ?? 0));
        $cpiRank = array_search($projectId, array_column($projects, 'project_id'), true) + 1;

        usort($projects, static fn (array $a, array $b): int => (float) ($b['progress_percent'] ?? 0) <=> (float) ($a['progress_percent'] ?? 0));
        $progressRank = array_search($projectId, array_column($projects, 'project_id'), true) + 1;

        $currentProject = collect($projects)->firstWhere('project_id', $projectId);

        $vsAvgSpi = round(($currentProject['spi'] ?? 0) - $avg_spi, 4);
        $vsAvgCpi = round(($currentProject['cpi'] ?? 0) - $avg_cpi, 4);
        $vsAvgProgress = round(($currentProject['progress_percent'] ?? 0) - $avg_progress, 2);

        $worstThreshold = max(1, ceil($totalProjects * 0.25));

        $isRiskWorst = $riskRank <= $worstThreshold;
        $isSpiWorst = $spiRank <= $worstThreshold;
        $isCpiWorst = $cpiRank <= $worstThreshold;

        $aboveAvgSpi = $vsAvgSpi >= 0;
        $aboveAvgCpi = $vsAvgCpi >= 0;
        $aboveAvgProgress = $vsAvgProgress >= 0;

        $overallAboveAvg = ($aboveAvgSpi && $aboveAvgCpi && $aboveAvgProgress);
        $overallBelowAvg = (! $aboveAvgSpi && ! $aboveAvgCpi && ! $aboveAvgProgress);
        $overallWorst = ($isRiskWorst || $isSpiWorst || $isCpiWorst);

        if ($overallWorst) {
            $summary = 'Proyek ini termasuk dalam kinerja terburuk dalam portofolio.';
            $status = 'danger';
        } elseif ($overallBelowAvg) {
            $summary = 'Kinerja proyek di bawah rata-rata portofolio.';
            $status = 'warning';
        } elseif ($overallAboveAvg) {
            $summary = 'Kinerja proyek di atas rata-rata portofolio.';
            $status = 'good';
        } else {
            $summary = 'Kinerja proyek sesuai rata-rata portofolio.';
            $status = 'neutral';
        }

        return [
            'risk_rank' => $riskRank,
            'spi_rank' => $spiRank,
            'cpi_rank' => $cpiRank,
            'progress_rank' => $progressRank,
            'total_projects_in_comparison' => $totalProjects,
            'vs_avg_spi' => $vsAvgSpi,
            'vs_avg_cpi' => $vsAvgCpi,
            'vs_avg_progress' => $vsAvgProgress,
            'summary_text' => $summary,
            'status' => $status,
        ];
    }
}
