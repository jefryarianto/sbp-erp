<?php

namespace Tests\Unit;

use App\Domain\Master\Services\ExecutiveSummaryService;
use Tests\TestCase;

class ExecutiveSummaryServiceTest extends TestCase
{
    public function test_it_generates_two_paragraph_executive_summary(): void
    {
        $service = new ExecutiveSummaryService();

        $summary = $service->generate([
            'progress_percent' => 76.5,
            'spi' => 1.02,
            'cpi' => 0.98,
            'variance' => 12000,
            'delay_risk' => 'medium',
        ]);

        $this->assertIsString($summary);
        $this->assertStringContainsString("\n\n", $summary);
        $this->assertStringContainsString('Project completion is at 76.50%', $summary);
        $this->assertStringContainsString('Schedule performance is stable with SPI 1.02', $summary);
        $this->assertStringContainsString('Cost performance is balanced with CPI 0.98', $summary);
        $this->assertStringContainsString('Forecast variance is +12,000.00', $summary);
        $this->assertStringContainsString('Delay risk is assessed as MEDIUM', $summary);
    }

    public function test_it_flags_critical_conditions_deterministically(): void
    {
        $service = new ExecutiveSummaryService();

        $summary = $service->generate([
            'progress_percent' => 32,
            'spi' => 0.74,
            'cpi' => 0.79,
            'variance' => -4500,
            'delay_risk' => 'high',
        ]);

        $this->assertStringContainsString('Schedule performance is critical with SPI 0.74', $summary);
        $this->assertStringContainsString('Cost performance is critical with CPI 0.79', $summary);
        $this->assertStringContainsString('Forecast variance is -4,500.00', $summary);
        $this->assertStringContainsString('Delay risk is assessed as HIGH', $summary);
        $this->assertStringContainsString('Overall, project conditions require immediate corrective actions to protect delivery outcomes.', $summary);
    }
}
