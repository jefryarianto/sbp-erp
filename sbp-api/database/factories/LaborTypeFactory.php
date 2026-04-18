<?php

namespace Database\Factories;

use App\Domain\Master\Models\LaborType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class LaborTypeFactory extends Factory
{
    protected $model = LaborType::class;

    public function definition(): array
    {
        return [
            'code' => 'LT-' . strtoupper(Str::random(3)),
            'name' => 'Labor Type ' . Str::random(8),
            'daily_rate' => 150000,
        ];
    }
}