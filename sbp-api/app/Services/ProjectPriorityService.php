<?php

namespace App\Services;

class ProjectPriorityService
{
    /**
     * @param  array<string, mixed>  $project
     * @return array{priority_score:float,top_recommendation:?string}
     */
    public function calculate(array $project): array
    {
        $riskScore = $this->toFloat($project['risk_score'] ?? 0);
        $progressPercent = $this->toFloat($project['progress_percent'] ?? 0);
        $recommendations = is_array($project['recommendations'] ?? null) ? $project['recommendations'] : [];

        $priorityScore = round($riskScore + (100 - $progressPercent), 2);
        $topRecommendation = isset($recommendations[0]) && is_string($recommendations[0])
            ? $recommendations[0]
            : null;

        return [
            'priority_score' => $priorityScore,
            'top_recommendation' => $topRecommendation,
        ];
    }

    private function toFloat(mixed $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }
}
