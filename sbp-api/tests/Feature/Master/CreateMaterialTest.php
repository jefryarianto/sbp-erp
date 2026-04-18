<?php

namespace Tests\Feature\Master;

use App\Domain\Master\Models\MaterialCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateMaterialTest extends TestCase
{
    use RefreshDatabase;

    public function test_material_can_be_created_via_api(): void
    {
        $category = MaterialCategory::query()->create([
            'name' => 'Aggregate',
        ]);

        $response = $this->postJson('/api/materials', [
            'code' => 'MAT-001',
            'name' => 'Split 1/2',
            'category_id' => $category->id,
            'unit' => 'm3',
            'cost_method' => 'fifo',
            'is_active' => true,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('code', 'MAT-001')
            ->assertJsonPath('category.id', $category->id);

        $this->assertDatabaseHas('materials', [
            'code' => 'MAT-001',
            'name' => 'Split 1/2',
            'category_id' => $category->id,
            'unit' => 'm3',
            'cost_method' => 'fifo',
            'is_active' => 1,
        ]);
    }
}
