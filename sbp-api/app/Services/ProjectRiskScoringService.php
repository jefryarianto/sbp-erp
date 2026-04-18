<?php

namespace App\Services;

class ProjectRiskScoringService
{
    /**
     * @param  array<string, mixed>  $project
     * @return array{risk_score:int,risk_level:string,risk_factors:array<int,string>}
     */
    public function score(array $project): array
    {
        $score = 0;
        $factors = [];

        $spi = $this->toFloat($project['spi'] ?? 0.0);
        $cpi = $this->toNullableFloat($project['cpi'] ?? null);
        $actualCost = $this->toFloat($project['actual_cost'] ?? 0.0);
        $progress = $this->toFloat($project['progress_percent'] ?? 0.0);
        $status = strtolower((string) ($project['status'] ?? 'not_started'));
        $delayRisk = strtolower((string) ($project['delay_risk'] ?? 'low'));

        if ($spi < 0.5) {
            $score += 35;
            $factors[] = sprintf('Schedule risk: SPI %.4f is below 0.50.', $spi);
        } elseif ($spi < 0.8) {
            $score += 25;
            $factors[] = sprintf('Schedule risk: SPI %.4f is below 0.80.', $spi);
        } elseif ($spi < 1.0) {
            $score += 10;
            $factors[] = sprintf('Schedule risk: SPI %.4f is below 1.00.', $spi);
        }

        if (in_array($status, ['active', 'in_progress'], true) && $actualCost <= 0.0) {
            $score += 15;
            $factors[] = 'Cost data risk: project is active but actual cost is zero.';
        }

        if ($cpi !== null && $cpi < 0.8) {
            $score += 25;
            $factors[] = sprintf('Cost overrun risk: CPI %.4f is below 0.80.', $cpi);
        }

        if ($cpi !== null && $cpi > 2.0) {
            $score += 10;
            $factors[] = sprintf('Cost anomaly risk: CPI %.4f is above 2.00.', $cpi);
        }

        if (in_array($status, ['active', 'in_progress'], true) && $progress <= 0.0) {
            $score += 20;
            $factors[] = 'Execution risk: active project has zero progress.';
        } elseif (in_array($status, ['active', 'in_progress'], true) && $progress < 10.0) {
            $score += 15;
            $factors[] = sprintf('Execution risk: progress %.2f%% is below 10%%.', $progress);
        }

        if ($status === 'not_started') {
            $score += 10;
            $factors[] = 'Startup risk: project is still in not-started status.';
        }

        if ($delayRisk === 'high') {
            $score += 20;
            $factors[] = 'Delay risk is HIGH.';
        } elseif ($delayRisk === 'medium') {
            $score += 10;
            $factors[] = 'Delay risk is MEDIUM.';
        }

        $score = min(100, max(0, $score));

        return [
            'risk_score' => $score,
            'risk_level' => $this->mapRiskLevel($score),
            'risk_factors' => $factors,
        ];
    }

    private function mapRiskLevel(int $score): string
    {
        return match (true) {
            $score >= 75 => 'critical',
            $score >= 50 => 'high',
            $score >= 25 => 'moderate',
            default => 'low',
        };
    }

    private function toFloat(mixed $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }

    private function toNullableFloat(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }
}
