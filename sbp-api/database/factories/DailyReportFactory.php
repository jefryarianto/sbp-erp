<?php

namespace Database\Factories;

use App\Domain\DailyReport\Models\DailyReport;
use App\Domain\Master\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DailyReportFactory extends Factory
{
    protected $model = DailyReport::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'created_by' => User::factory(),
            'report_date' => now()->toDateString(),
            'shift' => 'pagi',
            'weather' => 'clear',
            'status' => 'draft',
            'approval_level' => 0,
        ];
    }
}
