<?php

namespace Database\Factories;

use App\Domain\Master\Models\Coa;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CoaFactory extends Factory
{
    protected $model = Coa::class;

    public function definition(): array
    {
        return [
            'code' => str_pad((string) (5000 + $this->faker->unique()->numberBetween(0, 299)), 4, '0', STR_PAD_LEFT),
            'name' => 'COA ' . Str::random(8),
            'type' => 'debit',
            'position' => 'debit',
            'is_active' => true,
        ];
    }
}