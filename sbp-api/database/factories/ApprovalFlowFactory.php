<?php

namespace Database\Factories;

use App\Domain\Approval\Models\ApprovalFlow;
use Illuminate\Database\Eloquent\Factories\Factory;

class ApprovalFlowFactory extends Factory
{
    protected $model = ApprovalFlow::class;

    public function definition(): array
    {
        return [
            'module' => 'daily_report',
            'name' => 'Default Approval Flow',
            'levels' => [
                ['level' => 1, 'role' => 'project_manager'],
                ['level' => 2, 'role' => 'admin'],
            ],
            'is_active' => true,
        ];
    }
}
