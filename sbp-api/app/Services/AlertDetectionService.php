<?php

namespace App\Services;

use App\Domain\Master\Models\Alert;
use App\Domain\Master\Models\PortfolioSnapshot;
use App\Domain\Master\Models\ProjectRiskSnapshot;
use App\Domain\Master\Services\DashboardService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AlertDetectionService
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function detectAndStore(?string $projectId = null): int
    {
        if (! Schema::hasTable('alerts') || ! Schema::hasTable('project_risk_snapshots') || ! Schema::hasTable('portfolio_snapshots')) {
            return 0;
        }

        return DB::transaction(function () use ($projectId): int {
            $created = 0;
            $created += $this->detectProjectAlerts($projectId);
            $created += $this->detectPortfolioAlerts();

            return $created;
        });
    }

    private function detectProjectAlerts(?string $projectId = null): int
    {
        $created = 0;

        $projectIds = DB::table('projects')
            ->select(['id'])
            ->when($projectId !== null, static fn ($query) => $query->where('id', $projectId))
            ->pluck('id')
            ->map(static fn ($id): string => (string) $id)
            ->all();

        if ($projectIds === []) {
            return 0;
        }

        $projectNames = DB::table('projects')
            ->whereIn('id', $projectIds)
            ->pluck('name', 'id')
            ->all();

        foreach ($projectIds as $currentProjectId) {
            $latestSnapshots = ProjectRiskSnapshot::query()
                ->where('project_id', $currentProjectId)
                ->orderByDesc('snapshot_date')
                ->limit(2)
                ->get();

            $latest = $latestSnapshots->get(0);
            $previous = $latestSnapshots->get(1);

            if ($latest !== null && $previous !== null) {
                $projectName = (string) ($projectNames[$currentProjectId] ?? 'Unnamed Project');
                $eventDate = (string) $latest->snapshot_date;

                $riskIncrease = (int) $latest->risk_score - (int) $previous->risk_score;

                if ($riskIncrease >= 15) {
                    $created += $this->createIfMissing([
                        'scope' => 'project',
                        'project_id' => $currentProjectId,
                        'alert_type' => 'risk_score_increase',
                        'alert_level' => 'danger',
                        'title' => 'Kenaikan skor risiko proyek',
                        'message' => sprintf(
                            'Skor risiko proyek %s naik %d poin (%d → %d).',
                            $projectName,
                            $riskIncrease,
                            (int) $previous->risk_score,
                            (int) $latest->risk_score,
                        ),
                        'metadata' => [
                            'previous_risk_score' => (int) $previous->risk_score,
                            'latest_risk_score' => (int) $latest->risk_score,
                            'delta' => $riskIncrease,
                        ],
                    ], $eventDate);
                }

                $previousSpi = (float) $previous->spi;
                $latestSpi = (float) $latest->spi;

                if ($previousSpi >= 0.8 && $latestSpi < 0.8) {
                    $created += $this->createIfMissing([
                        'scope' => 'project',
                        'project_id' => $currentProjectId,
                        'alert_type' => 'spi_below_threshold',
                        'alert_level' => 'danger',
                        'title' => 'SPI turun di bawah batas aman',
                        'message' => sprintf(
                            'SPI proyek %s turun dari %.4f menjadi %.4f (di bawah 0.80).',
                            $projectName,
                            $previousSpi,
                            $latestSpi,
                        ),
                        'metadata' => [
                            'previous_spi' => round($previousSpi, 4),
                            'latest_spi' => round($latestSpi, 4),
                            'threshold' => 0.8,
                        ],
                    ], $eventDate);
                }

                $previousLevel = strtolower((string) $previous->risk_level);
                $latestLevel = strtolower((string) $latest->risk_level);

                if ($previousLevel !== 'critical' && $latestLevel === 'critical') {
                    $created += $this->createIfMissing([
                        'scope' => 'project',
                        'project_id' => $currentProjectId,
                        'alert_type' => 'critical_risk_entry',
                        'alert_level' => 'danger',
                        'title' => 'Proyek masuk level risiko kritis',
                        'message' => sprintf(
                            'Proyek %s masuk level risiko kritis.',
                            $projectName,
                        ),
                        'metadata' => [
                            'previous_risk_level' => $previousLevel,
                            'latest_risk_level' => $latestLevel,
                        ],
                    ], $eventDate);
                }
            }

            $dashboard = $this->dashboardService->getProjectDashboard($currentProjectId);
            $progressPercent = (float) ($dashboard['progress_percent'] ?? 0);
            $actualCost = (float) ($dashboard['actual_cost'] ?? 0);
            $status = match (true) {
                $progressPercent <= 0.0 => 'not_started',
                $progressPercent >= 100.0 => 'completed',
                default => 'in_progress',
            };

            if (in_array($status, ['active', 'in_progress'], true) && $actualCost <= 0.0) {
                $projectName = (string) ($projectNames[$currentProjectId] ?? 'Unnamed Project');
                $created += $this->createIfMissing([
                    'scope' => 'project',
                    'project_id' => $currentProjectId,
                    'alert_type' => 'missing_actual_cost',
                    'alert_level' => 'warning',
                    'title' => 'Biaya aktual proyek belum tersedia',
                    'message' => sprintf(
                        'Proyek %s sedang berjalan tetapi belum memiliki biaya aktual.',
                        $projectName,
                    ),
                    'metadata' => [
                        'status' => $status,
                        'actual_cost' => round($actualCost, 2),
                    ],
                ], now()->toDateString());
            }
        }

        return $created;
    }

    private function detectPortfolioAlerts(): int
    {
        $snapshots = PortfolioSnapshot::query()
            ->orderByDesc('snapshot_date')
            ->limit(2)
            ->get();

        $latest = $snapshots->get(0);
        $previous = $snapshots->get(1);

        if ($latest === null || $previous === null) {
            return 0;
        }

        $created = 0;
        $eventDate = (string) $latest->snapshot_date;

        $dangerChange = (int) $latest->danger - (int) $previous->danger;
        if ($dangerChange > 0) {
            $created += $this->createIfMissing([
                'scope' => 'portfolio',
                'project_id' => null,
                'alert_type' => 'portfolio_danger_increase',
                'alert_level' => 'warning',
                'title' => 'Jumlah proyek danger meningkat',
                'message' => sprintf(
                    'Jumlah proyek danger meningkat %d (dari %d ke %d).',
                    $dangerChange,
                    (int) $previous->danger,
                    (int) $latest->danger,
                ),
                'metadata' => [
                    'previous_danger' => (int) $previous->danger,
                    'latest_danger' => (int) $latest->danger,
                    'delta' => $dangerChange,
                ],
            ], $eventDate);
        }

        $spiChange = round((float) $latest->avg_spi - (float) $previous->avg_spi, 4);
        if ($spiChange <= -0.1) {
            $created += $this->createIfMissing([
                'scope' => 'portfolio',
                'project_id' => null,
                'alert_type' => 'average_spi_deterioration',
                'alert_level' => 'warning',
                'title' => 'Rata-rata SPI memburuk tajam',
                'message' => sprintf(
                    'Rata-rata SPI portofolio turun dari %.4f ke %.4f.',
                    (float) $previous->avg_spi,
                    (float) $latest->avg_spi,
                ),
                'metadata' => [
                    'previous_avg_spi' => round((float) $previous->avg_spi, 4),
                    'latest_avg_spi' => round((float) $latest->avg_spi, 4),
                    'delta' => $spiChange,
                    'threshold' => -0.1,
                ],
            ], $eventDate);
        }

        return $created;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function createIfMissing(array $payload, string $eventDate): int
    {
        $detectedAt = Carbon::parse($eventDate)->endOfDay();

        $alreadyExists = Alert::query()
            ->where('scope', (string) $payload['scope'])
            ->where('project_id', $payload['project_id'])
            ->where('alert_type', (string) $payload['alert_type'])
            ->where('title', (string) $payload['title'])
            ->whereDate('detected_at', $eventDate)
            ->exists();

        if ($alreadyExists) {
            return 0;
        }

        Alert::query()->create([
            ...$payload,
            'detected_at' => $detectedAt,
            'is_read' => false,
        ]);

        return 1;
    }
}
