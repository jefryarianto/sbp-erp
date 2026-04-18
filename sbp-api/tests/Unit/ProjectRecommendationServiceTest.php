<?php

namespace Tests\Unit;

use App\Services\ProjectRecommendationService;
use Tests\TestCase;

class ProjectRecommendationServiceTest extends TestCase
{
    public function test_it_generates_recommendations_for_critical_project(): void
    {
        $service = new ProjectRecommendationService();

        $result = $service->generate([
            'spi' => 0.45,
            'cpi' => 0.70,
            'progress_percent' => 5,
            'status' => 'in_progress',
            'actual_cost' => 0,
            'risk_level' => 'critical',
        ]);

        $this->assertNotEmpty($result);
        $this->assertLessThanOrEqual(4, count($result));
        $joined = implode(' ', $result);
        $this->assertStringContainsString('schedule recovery plan', strtolower($joined));
        $this->assertStringContainsString('cost control', strtolower($joined));
        $this->assertStringContainsString('fix cost tracking', strtolower($joined));
        $this->assertStringContainsString('escalate to executive steering', strtolower($joined));
    }

    public function test_it_returns_best_practice_recommendation_for_healthy_project(): void
    {
        $service = new ProjectRecommendationService();

        $result = $service->generate([
            'spi' => 1.03,
            'cpi' => 1.01,
            'progress_percent' => 55,
            'status' => 'in_progress',
            'actual_cost' => 1200,
            'risk_level' => 'low',
        ]);

        $this->assertSame(1, count($result));
        $this->assertStringContainsString('best practices', strtolower($result[0]));
    }
}
