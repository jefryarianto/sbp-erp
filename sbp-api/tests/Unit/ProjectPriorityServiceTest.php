<?php

namespace Tests\Unit;

use App\Services\ProjectPriorityService;
use Tests\TestCase;

class ProjectPriorityServiceTest extends TestCase
{
    public function test_it_calculates_priority_score_and_top_recommendation(): void
    {
        $service = new ProjectPriorityService();

        $result = $service->calculate([
            'risk_score' => 55,
            'progress_percent' => 50,
            'recommendations' => [
                'Monitor schedule performance closely with weekly milestone recovery checks.',
                'Strengthen cost control by reviewing high-variance cost accounts and spending approvals.',
            ],
        ]);

        $this->assertSame(105.0, $result['priority_score']);
        $this->assertSame('Monitor schedule performance closely with weekly milestone recovery checks.', $result['top_recommendation']);
    }

    public function test_it_handles_missing_recommendations(): void
    {
        $service = new ProjectPriorityService();

        $result = $service->calculate([
            'risk_score' => 20,
            'progress_percent' => 95,
            'recommendations' => [],
        ]);

        $this->assertSame(25.0, $result['priority_score']);
        $this->assertNull($result['top_recommendation']);
    }
}
