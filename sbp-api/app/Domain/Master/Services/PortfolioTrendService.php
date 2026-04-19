<?php

namespace App\Domain\Master\Services;

use App\Domain\Master\Models\PortfolioSnapshot;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;

class PortfolioTrendService
{
    /**
     * @return array{
     *     latest_snapshot:array<string,mixed>|null,
     *     previous_snapshot:array<string,mixed>|null,
     *     danger_change:int,
     *     spi_change:float,
     *     progress_change:float,
     *     insight:string
     * }
     */
    public function compareLatestVsPrevious(): array
    {
        if (! Schema::hasTable('portfolio_snapshots')) {
            return $this->emptyTrendPayload();
        }

        $snapshots = PortfolioSnapshot::query()
            ->select(['snapshot_date', 'danger', 'avg_spi', 'avg_progress'])
            ->orderByDesc('snapshot_date')
            ->limit(2)
            ->get();

        if ($snapshots->count() < 2) {
            return $this->emptyTrendPayload();
        }

        $latest = $snapshots->get(0);
        $previous = $snapshots->get(1);

        if ($latest === null || $previous === null) {
            return $this->emptyTrendPayload();
        }

        return $this->buildTrendPayload($latest, $previous);
    }

    /**
     * @return array{
     *     latest_snapshot:array<string,mixed>|null,
     *     previous_snapshot:array<string,mixed>|null,
     *     danger_change:int,
     *     spi_change:float,
     *     progress_change:float,
     *     insight:string
     * }
     */
    public function compareForWeek(string $weekFilter = 'current'): array
    {
        if (! Schema::hasTable('portfolio_snapshots')) {
            return $this->emptyTrendPayload();
        }

        $currentWeekStart = CarbonImmutable::now()->startOfWeek();
        $currentWeekEnd = CarbonImmutable::now()->endOfWeek();

        $weekStart = $weekFilter === 'previous' ? $currentWeekStart->subWeek() : $currentWeekStart;
        $weekEnd = $weekFilter === 'previous' ? $currentWeekEnd->subWeek() : $currentWeekEnd;

        $latest = PortfolioSnapshot::query()
            ->whereBetween('snapshot_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->orderByDesc('snapshot_date')
            ->first();

        if ($latest === null) {
            return $this->emptyTrendPayload();
        }

        $previous = PortfolioSnapshot::query()
            ->where('snapshot_date', '<', $latest->snapshot_date)
            ->orderByDesc('snapshot_date')
            ->first();

        if ($previous === null) {
            return $this->emptyTrendPayload();
        }

        return $this->buildTrendPayload($latest, $previous);
    }

    /**
     * @return array{
     *     latest_snapshot:array<string,mixed>|null,
     *     previous_snapshot:array<string,mixed>|null,
     *     danger_change:int,
     *     spi_change:float,
     *     progress_change:float,
     *     insight:string
     * }
     */
    private function emptyTrendPayload(): array
    {
        return [
            'latest_snapshot' => null,
            'previous_snapshot' => null,
            'danger_change' => 0,
            'spi_change' => 0.0,
            'progress_change' => 0.0,
            'insight' => 'stable',
        ];
    }

    /**
     * @return array{
     *     latest_snapshot:array<string,mixed>|null,
     *     previous_snapshot:array<string,mixed>|null,
     *     danger_change:int,
     *     spi_change:float,
     *     progress_change:float,
     *     insight:string
     * }
     */
    private function buildTrendPayload(PortfolioSnapshot $latest, PortfolioSnapshot $previous): array
    {

        $dangerChange = (int) $latest->danger - (int) $previous->danger;
        $spiChange = round($this->toFloat($latest->avg_spi) - $this->toFloat($previous->avg_spi), 4);
        $progressChange = round($this->toFloat($latest->avg_progress) - $this->toFloat($previous->avg_progress), 2);

        return [
            'latest_snapshot' => [
                'snapshot_date' => (string) $latest->snapshot_date,
                'danger' => (int) $latest->danger,
                'avg_spi' => $this->toFloat($latest->avg_spi),
                'avg_progress' => $this->toFloat($latest->avg_progress),
            ],
            'previous_snapshot' => [
                'snapshot_date' => (string) $previous->snapshot_date,
                'danger' => (int) $previous->danger,
                'avg_spi' => $this->toFloat($previous->avg_spi),
                'avg_progress' => $this->toFloat($previous->avg_progress),
            ],
            'danger_change' => $dangerChange,
            'spi_change' => $spiChange,
            'progress_change' => $progressChange,
            'insight' => $this->buildInsight($dangerChange, $spiChange, $progressChange),
        ];
    }

    private function buildInsight(int $dangerChange, float $spiChange, float $progressChange): string
    {
        if ($dangerChange > 0 || $spiChange < 0 || $progressChange < 0) {
            return 'risk increasing';
        }

        if ($dangerChange < 0 || $spiChange > 0 || $progressChange > 0) {
            return 'performance improving';
        }

        return 'stable';
    }

    private function toFloat(mixed $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }
}
