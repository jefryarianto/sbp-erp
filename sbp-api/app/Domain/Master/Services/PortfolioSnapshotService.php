<?php

namespace App\Domain\Master\Services;

use App\Domain\Master\Models\PortfolioSnapshot;
use App\Services\AlertDetectionService;
use Illuminate\Support\Facades\DB;

class PortfolioSnapshotService
{
    public function storeDailySnapshot(?string $snapshotDate = null): PortfolioSnapshot
    {
        $date = $snapshotDate ?? now()->toDateString();

        /** @var PortfolioDashboardService $portfolioDashboardService */
        $portfolioDashboardService = app(PortfolioDashboardService::class);
        $portfolio = $portfolioDashboardService->getPortfolioDashboard();

        $summary = is_array($portfolio['summary'] ?? null) ? $portfolio['summary'] : [];
        $health = is_array($portfolio['health'] ?? null) ? $portfolio['health'] : [];

        $payload = [
            'total_projects' => (int) $this->toFloat($summary['total_projects'] ?? 0),
            'active_projects' => (int) $this->toFloat($summary['active_projects'] ?? 0),
            'completed_projects' => (int) $this->toFloat($summary['completed_projects'] ?? 0),
            'not_started' => (int) $this->toFloat($health['not_started'] ?? 0),
            'excellent' => (int) $this->toFloat($health['excellent'] ?? 0),
            'warning' => (int) $this->toFloat($health['warning'] ?? 0),
            'danger' => (int) $this->toFloat($health['danger'] ?? 0),
            'avg_spi' => round($this->toFloat($summary['average_spi'] ?? 0), 4),
            'avg_cpi' => ($summary['average_cpi'] ?? null) !== null ? round($this->toFloat($summary['average_cpi']), 4) : null,
            'avg_progress' => round($this->toFloat($summary['average_progress'] ?? 0), 2),
        ];

        $snapshot = DB::transaction(static function () use ($date, $payload): PortfolioSnapshot {
            /** @var PortfolioSnapshot $snapshot */
            $snapshot = PortfolioSnapshot::query()->updateOrCreate(
                ['snapshot_date' => $date],
                $payload,
            );

            return $snapshot;
        });

        /** @var AlertDetectionService $alertDetectionService */
        $alertDetectionService = app(AlertDetectionService::class);
        $alertDetectionService->detectAndStore();

        return $snapshot;
    }

    private function toFloat(mixed $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }
}
