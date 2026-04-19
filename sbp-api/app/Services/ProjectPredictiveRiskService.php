<?php

namespace App\Services;

use App\Domain\Master\Models\ProjectRiskSnapshot;

class ProjectPredictiveRiskService
{
    /**
     * @return array<string, mixed>
     */
    public function forecast(string $projectId): array
    {
        $snapshots = ProjectRiskSnapshot::query()
            ->where('project_id', $projectId)
            ->orderByDesc('snapshot_date')
            ->limit(3)
            ->get();

        if ($snapshots->count() < 2) {
            return [
                'predicted_next_risk_score' => null,
                'predicted_next_risk_level' => null,
                'trend_direction' => null,
                'confidence' => 'low',
                'message' => 'Not enough historical data to forecast future risk.',
            ];
        }

        $latest = $snapshots->first();
        $changes = [];

        for ($i = 0; $i < $snapshots->count() - 1; $i++) {
            $changes[] = (int) $snapshots->get($i)->risk_score - (int) $snapshots->get($i + 1)->risk_score;
        }

        $averageChange = array_sum($changes) / count($changes);
        $predictedScore = (int) $latest->risk_score + $averageChange;
        $predictedScore = max(0, min(100, round($predictedScore)));

        $trendDirection = match (true) {
            $averageChange > 2 => 'up',
            $averageChange < -2 => 'down',
            default => 'stable',
        };

        $confidence = match ($snapshots->count()) {
            3 => 'high',
            2 => 'medium',
            default => 'low',
        };

        $predictedLevel = match (true) {
            $predictedScore >= 75 => 'critical',
            $predictedScore >= 50 => 'high',
            $predictedScore >= 25 => 'moderate',
            default => 'low',
        };

        $message = match ($trendDirection) {
            'up' => sprintf(
                'Prediksi skor risiko proyek periode berikutnya: %d (naik dari %d). Tren risiko menunjukkan peningkatan.',
                $predictedScore,
                (int) $latest->risk_score
            ),
            'down' => sprintf(
                'Prediksi skor risiko proyek periode berikutnya: %d (turun dari %d). Tren risiko menunjukkan perbaikan.',
                $predictedScore,
                (int) $latest->risk_score
            ),
            default => sprintf(
                'Prediksi skor risiko proyek periode berikutnya: %d (stabil dari %d). Tren risiko tidak menunjukkan perubahan signifikan.',
                $predictedScore,
                (int) $latest->risk_score
            ),
        };

        return [
            'predicted_next_risk_score' => $predictedScore,
            'predicted_next_risk_level' => $predictedLevel,
            'trend_direction' => $trendDirection,
            'confidence' => $confidence,
            'message' => $message,
        ];
    }
}
