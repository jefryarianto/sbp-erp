<?php

namespace App\Services;

class ProjectRecommendationService
{
    /**
     * @param  array<string, mixed>  $input
     * @return array<int, string>
     */
    public function generate(array $input): array
    {
        $recommendations = [];

        $spi = $this->toFloat($input['spi'] ?? 0.0);
        $cpi = $this->toNullableFloat($input['cpi'] ?? null);
        $progressPercent = $this->toFloat($input['progress_percent'] ?? 0.0);
        $status = strtolower((string) ($input['status'] ?? 'not_started'));
        $actualCost = $this->toFloat($input['actual_cost'] ?? 0.0);
        $riskLevel = strtolower((string) ($input['risk_level'] ?? 'low'));

        if ($riskLevel === 'critical') {
            $recommendations[] = 'Escalate to executive steering with immediate cross-functional intervention plan.';
        }

        if ($spi < 0.5) {
            $recommendations[] = 'Activate schedule recovery plan and allocate additional resources to critical activities.';
        } elseif ($spi < 0.8) {
            $recommendations[] = 'Monitor schedule performance closely with weekly milestone recovery checks.';
        }

        if ($cpi !== null && $cpi < 0.8) {
            $recommendations[] = 'Strengthen cost control by reviewing high-variance cost accounts and spending approvals.';
        }

        if ($cpi !== null && $cpi > 2.0) {
            $recommendations[] = 'Validate cost data completeness to confirm unusually high CPI performance.';
        }

        if ($actualCost <= 0.0) {
            $recommendations[] = 'Fix cost tracking discipline to ensure actual costs are recorded consistently.';
        }

        if ($progressPercent < 10.0 && in_array($status, ['active', 'in_progress'], true)) {
            $recommendations[] = 'Investigate execution blockers and remove constraints for early-stage progress.';
        }

        if ($status === 'not_started') {
            $recommendations[] = 'Initiate project mobilization with clear owner assignment and startup timeline.';
        }

        if ($recommendations === []) {
            $recommendations[] = 'Replicate current project execution best practices across similar portfolio initiatives.';
        }

        return array_values(array_slice(array_unique($recommendations), 0, 4));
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
