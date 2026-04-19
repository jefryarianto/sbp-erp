<?php

namespace Database\Factories;

use App\Domain\Master\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            'id' => (string) Uuid::uuid4(),
            'name' => 'Project '.Str::random(8),
            'code' => 'PRJ-'.strtoupper(Str::random(6)),
            'location' => 'Jakarta',
            'city' => 'Jakarta',
            'province' => 'DKI Jakarta',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(6)->toDateString(),
            'contract_value' => 100000000,
            'owner_name' => 'PT Contractor',
            'status' => 'active',
            'progress_planned' => 0,
            'progress_actual' => 0,
            'created_by' => User::factory(),
        ];
    }
}
