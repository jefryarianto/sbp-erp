<?php

namespace Database\Factories;

use App\Domain\Master\Models\Equipment;
use App\Domain\Master\Models\EquipmentCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EquipmentFactory extends Factory
{
    protected $model = Equipment::class;

    public function definition(): array
    {
        return [
            'code' => 'EQ-' . strtoupper(Str::random(4)),
            'name' => 'Equipment ' . Str::random(8),
            'category_id' => EquipmentCategory::factory(),
            'type' => 'excavator',
            'ownership' => 'owned',
            'hourly_rate' => 150000,
            'fuel_rate' => 50000,
            'status' => 'available',
        ];
    }
}