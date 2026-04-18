<?php

namespace App\Domain\Master\Services;

class ExecutiveSummaryService
{
    /**
     * @param  array<string, mixed>  $input
     */
    public function generate(array $input): string
    {
        $progress = $this->toFloat($input['progress_percent'] ?? 0.0);
        $spi = $this->toFloat($input['spi'] ?? 0.0);
        $cpi = $this->toFloat($input['cpi'] ?? 0.0);
        $variance = $this->toFloat($input['variance'] ?? 0.0);
        $delayRisk = strtolower((string) ($input['delay_risk'] ?? 'low'));

        $completionSentence = match (true) {
            $progress >= 100 => sprintf('Project completion has reached %.2f%% and is effectively delivered.', $progress),
            $progress >= 75 => sprintf('Project completion is at %.2f%% and is approaching final delivery.', $progress),
            $progress >= 40 => sprintf('Project completion stands at %.2f%%, indicating steady execution progress.', $progress),
            $progress > 0 => sprintf('Project completion is currently %.2f%%, reflecting early-to-mid execution.', $progress),
            default => 'Project completion remains at 0.00%, indicating work has not materially started.',
        };

        $scheduleSentence = match (true) {
            $spi >= 1.05 => sprintf('Schedule performance is strong with SPI %.2f, showing work is progressing ahead of plan.', $spi),
            $spi >= 0.95 => sprintf('Schedule performance is stable with SPI %.2f, indicating delivery is broadly on track.', $spi),
            $spi >= 0.80 => sprintf('Schedule performance is under pressure with SPI %.2f, and recovery actions are recommended.', $spi),
            default => sprintf('Schedule performance is critical with SPI %.2f, requiring immediate timeline intervention.', $spi),
        };

        $costSentence = match (true) {
            $cpi >= 1.05 => sprintf('Cost performance is efficient with CPI %.2f, indicating spending is controlled against earned value.', $cpi),
            $cpi >= 0.95 => sprintf('Cost performance is balanced with CPI %.2f, and budget execution is within expected limits.', $cpi),
            $cpi >= 0.80 => sprintf('Cost performance is weakening with CPI %.2f, suggesting tighter cost governance is needed.', $cpi),
            default => sprintf('Cost performance is critical with CPI %.2f, signaling significant budget inefficiency.', $cpi),
        };

        $varianceSentence = match (true) {
            $variance > 0 => sprintf('Forecast variance is +%s, indicating the project is currently under budget.', number_format($variance, 2, '.', ',')),
            $variance < 0 => sprintf('Forecast variance is %s, indicating budget overrun pressure that should be mitigated.', number_format($variance, 2, '.', ',')),
            default => 'Forecast variance is 0.00, indicating the project is currently on budget.',
        };

        $riskSentence = match ($delayRisk) {
            'high' => 'Delay risk is assessed as HIGH, and close executive monitoring is advised.',
            'medium' => 'Delay risk is assessed as MEDIUM, and proactive follow-up is recommended.',
            default => 'Delay risk is assessed as LOW, with no immediate schedule escalation required.',
        };

        $conclusionSentence = match (true) {
            $spi >= 0.95 && $cpi >= 0.95 && $delayRisk !== 'high' => 'Overall, project fundamentals remain healthy with manageable delivery risk.',
            $spi < 0.80 || $cpi < 0.80 || $delayRisk === 'high' => 'Overall, project conditions require immediate corrective actions to protect delivery outcomes.',
            default => 'Overall, project performance is mixed and should be managed with focused corrective actions.',
        };

        return implode("\n\n", [
            implode(' ', [$completionSentence, $scheduleSentence, $costSentence]),
            implode(' ', [$varianceSentence, $riskSentence, $conclusionSentence]),
        ]);
    }

    private function toFloat(mixed $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }
}
