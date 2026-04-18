<?php

namespace Tests\Unit;

use App\Domain\Master\Services\PortfolioSummaryService;
use Tests\TestCase;

class PortfolioSummaryServiceTest extends TestCase
{
    public function test_it_generates_executive_summary_with_risk_and_recommendation(): void
    {
        $service = new PortfolioSummaryService();

        $summary = $service->generate([
            'total_projects' => 10,
            'danger_projects' => 4,
            'excellent_projects' => 3,
            'avg_spi' => 0.88,
            'avg_cpi' => 0.93,
        ]);

        $this->assertIsString($summary);
        $this->assertStringContainsString('Portfolio risk exposure is elevated, with 4 of 10 projects (40.00%) classified as danger', $summary);
        $this->assertStringContainsString('Schedule performance is under pressure with average SPI 0.8800', $summary);
        $this->assertStringContainsString('Cost performance is constrained with average CPI 0.9300', $summary);
        $this->assertStringContainsString('Recommendation: prioritize intervention on high-risk projects', $summary);
    }

    public function test_it_handles_stable_portfolio_conditions(): void
    {
        $service = new PortfolioSummaryService();

        $summary = $service->generate([
            'total_projects' => 6,
            'danger_projects' => 0,
            'excellent_projects' => 5,
            'avg_spi' => 1.01,
            'avg_cpi' => 1.05,
        ]);

        $this->assertStringContainsString('Portfolio risk is currently well contained with no danger projects across 6 active initiatives.', $summary);
        $this->assertStringContainsString('Schedule performance is healthy with average SPI 1.0100', $summary);
        $this->assertStringContainsString('Cost performance is disciplined with average CPI 1.0500', $summary);
        $this->assertStringContainsString('Recommendation: maintain current governance cadence', $summary);
    }
}
