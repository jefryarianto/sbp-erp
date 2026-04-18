<?php

namespace Tests\Unit;

use App\Services\ProjectRiskScoringService;
use Tests\TestCase;

class ProjectRiskScoringServiceTest extends TestCase
{
    public function test_it_returns_low_risk_score_for_healthy_project(): void
    {
        $service = new ProjectRiskScoringService();

        $result = $service->score([
            'spi' => 1.02,
            'cpi' => 1.01,
            'actual_cost' => 1000,
            'progress_percent' => 45,
            'status' => 'in_progress',
            'delay_risk' => 'low',
        ]);

        $this->assertSame(0, $result['risk_score']);
        $this->assertSame('low', $result['risk_level']);
        $this->assertSame([], $result['risk_factors']);
    }

    public function test_it_returns_high_risk_with_expected_factors(): void
    {
        $service = new ProjectRiskScoringService();

        $result = $service->score([
            'spi' => 0.70,
            'cpi' => 0.75,
            'actual_cost' => 500,
            'progress_percent' => 8,
            'status' => 'in_progress',
            'delay_risk' => 'medium',
        ]);

        $this->assertSame(75, $result['risk_score']);
        $this->assertSame('critical', $result['risk_level']);
        $this->assertNotEmpty($result['risk_factors']);
        $this->assertStringContainsString('SPI 0.7000 is below 0.80', implode(' ', $result['risk_factors']));
        $this->assertStringContainsString('CPI 0.7500 is below 0.80', implode(' ', $result['risk_factors']));
        $this->assertStringContainsString('below 10%', implode(' ', $result['risk_factors']));
        $this->assertStringContainsString('Delay risk is MEDIUM', implode(' ', $result['risk_factors']));
    }

    public function test_it_caps_critical_score_at_100(): void
    {
        $service = new ProjectRiskScoringService();

        $result = $service->score([
            'spi' => 0.40,
            'cpi' => 0.50,
            'actual_cost' => 0,
            'progress_percent' => 0,
            'status' => 'in_progress',
            'delay_risk' => 'high',
        ]);

        $this->assertSame(100, $result['risk_score']);
        $this->assertSame('critical', $result['risk_level']);
        $this->assertNotEmpty($result['risk_factors']);
    }
}
