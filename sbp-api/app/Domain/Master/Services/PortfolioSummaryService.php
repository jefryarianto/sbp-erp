<?php

namespace App\Domain\Master\Services;

class PortfolioSummaryService
{
    /**
     * @param  array<string, mixed>  $input
     */
    public function generate(array $input): string
    {
        $totalProjects = (int) $this->toFloat($input['total_projects'] ?? 0);
        $dangerProjects = (int) $this->toFloat($input['danger_projects'] ?? 0);
        $excellentProjects = (int) $this->toFloat($input['excellent_projects'] ?? 0);
        $avgSpi = $this->toFloat($input['avg_spi'] ?? 0.0);
        $avgCpi = $this->toFloat($input['avg_cpi'] ?? 0.0);

        $riskRatio = $totalProjects > 0
            ? ($dangerProjects / $totalProjects) * 100
            : 0.0;

        $riskSentence = match (true) {
            $dangerProjects <= 0 => sprintf(
                'Portfolio risk is currently well contained with no danger projects across %d active initiatives.',
                $totalProjects,
            ),
            $riskRatio >= 40 => sprintf(
                'Portfolio risk exposure is elevated, with %d of %d projects (%.2f%%) classified as danger and requiring immediate leadership attention.',
                $dangerProjects,
                $totalProjects,
                $riskRatio,
            ),
            default => sprintf(
                'Portfolio risk is moderate, with %d of %d projects (%.2f%%) currently in danger status.',
                $dangerProjects,
                $totalProjects,
                $riskRatio,
            ),
        };

        $scheduleSentence = match (true) {
            $avgSpi >= 1.0 => sprintf('Schedule performance is healthy with average SPI %.4f, indicating aggregate delivery remains on or ahead of plan.', $avgSpi),
            $avgSpi >= 0.9 => sprintf('Schedule performance is slightly behind with average SPI %.4f, and close milestone control is recommended.', $avgSpi),
            default => sprintf('Schedule performance is under pressure with average SPI %.4f, and a portfolio recovery plan is advised.', $avgSpi),
        };

        $costSentence = match (true) {
            $avgCpi >= 1.0 => sprintf('Cost performance is disciplined with average CPI %.4f, indicating spending efficiency is within executive expectations.', $avgCpi),
            $avgCpi > 0 => sprintf('Cost performance is constrained with average CPI %.4f, signaling tighter budget governance is needed.', $avgCpi),
            default => 'Cost performance cannot be fully assessed due to limited cost realization data across the portfolio.',
        };

        $recommendationSentence = match (true) {
            $dangerProjects > 0 || $avgSpi < 0.9 || ($avgCpi > 0 && $avgCpi < 0.9)
                => sprintf('Recommendation: prioritize intervention on high-risk projects, protect critical milestones, and replicate execution practices from the %d excellent-performing projects.', $excellentProjects),
            default => sprintf('Recommendation: maintain current governance cadence and scale proven delivery practices from the %d excellent-performing projects to sustain portfolio momentum.', $excellentProjects),
        };

        return implode(' ', [
            $riskSentence,
            $scheduleSentence,
            $costSentence,
            $recommendationSentence,
        ]);
    }

    private function toFloat(mixed $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }
}
