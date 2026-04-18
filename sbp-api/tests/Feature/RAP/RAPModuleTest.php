<?php

namespace Tests\Feature\RAP;

use App\Domain\RAP\Models\RAPHeader;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RAPModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_rap_adds_an_item_and_calculates_total_cost(): void
    {
        $user = User::query()->create([
            'name' => 'RAP Tester',
            'email' => 'rap@example.com',
            'password' => 'secret123',
        ]);

        $projectId = (string) \Illuminate\Support\Str::uuid();
        \Illuminate\Support\Facades\DB::table('projects')->insert([
            'id' => $projectId,
            'name' => 'Project RAP',
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $materialCategoryId = (string) \Illuminate\Support\Str::uuid();
        \Illuminate\Support\Facades\DB::table('material_categories')->insert([
            'id' => $materialCategoryId,
            'name' => 'Aggregate',
        ]);

        $materialId = (string) \Illuminate\Support\Str::uuid();
        \Illuminate\Support\Facades\DB::table('materials')->insert([
            'id' => $materialId,
            'code' => 'MAT-001',
            'name' => 'Semen',
            'category_id' => $materialCategoryId,
            'unit' => 'sak',
            'cost_method' => 'fifo',
            'is_active' => true,
        ]);

        $equipmentCategoryId = (string) \Illuminate\Support\Str::uuid();
        \Illuminate\Support\Facades\DB::table('equipment_categories')->insert([
            'id' => $equipmentCategoryId,
            'name' => 'Mixer',
        ]);

        $equipmentId = (string) \Illuminate\Support\Str::uuid();
        \Illuminate\Support\Facades\DB::table('equipment')->insert([
            'id' => $equipmentId,
            'code' => 'EQ-001',
            'name' => 'Concrete Mixer',
            'category_id' => $equipmentCategoryId,
            'type' => 'mixer',
            'ownership' => 'own',
            'hourly_rate' => 150000,
            'fuel_rate' => 10,
            'status' => 'available',
        ]);

        $laborTypeId = (string) \Illuminate\Support\Str::uuid();
        \Illuminate\Support\Facades\DB::table('labor_types')->insert([
            'id' => $laborTypeId,
            'code' => 'LAB-001',
            'name' => 'Tukang',
            'daily_rate' => 100000,
        ]);

        $createResponse = $this->postJson('/api/rap', [
            'project_id' => $projectId,
            'created_by' => $user->id,
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('project_id', $projectId)
            ->assertJsonPath('total_value', '0.00');

        $rapId = $createResponse->json('id');

        $this->postJson("/api/rap/{$rapId}/items", [
            'code' => 'C.1',
            'description' => 'Beton K-300',
            'unit' => 'm3',
            'volume_planned' => 10,
            'sort_order' => 1,
            'level' => 3,
            'materials' => [
                [
                    'material_id' => $materialId,
                    'quantity_per_unit' => 8,
                    'unit_price' => 75000,
                    'waste_factor' => 5,
                ],
            ],
            'equipment' => [
                [
                    'equipment_id' => $equipmentId,
                    'hours_per_unit' => 2,
                    'hourly_rate' => 150000,
                ],
            ],
            'labor' => [
                [
                    'labor_type_id' => $laborTypeId,
                    'rate_per_unit' => 350000,
                ],
            ],
            'overheads' => [
                [
                    'description' => 'Overhead proyek',
                    'type' => 'percentage',
                    'value' => 10,
                    'apply_to' => 'subtotal',
                ],
            ],
        ])->assertCreated();

        $calculateResponse = $this->postJson("/api/rap/{$rapId}/calculate");

        $calculateResponse->assertOk()
            ->assertJsonPath('total_value', '14080000.00');

        $header = RAPHeader::query()->with('items.materials', 'items.equipment', 'items.labor', 'items.overheads')->findOrFail($rapId);

        $this->assertSame('14080000.00', $header->total_value);
        $this->assertSame('84.000000', $header->items->first()->materials->first()->total_quantity);
        $this->assertSame('6300000.00', $header->items->first()->materials->first()->total_cost);
        $this->assertSame('20.0000', $header->items->first()->equipment->first()->total_hours);
        $this->assertSame('3000000.00', $header->items->first()->equipment->first()->total_cost);
        $this->assertSame('3500000.00', $header->items->first()->labor->first()->total_cost);
        $this->assertSame('1280000.00', $header->items->first()->overheads->first()->total_cost);

        $showResponse = $this->getJson("/api/rap/{$rapId}");

        $showResponse->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.materials.0.material_id', $materialId);
    }
}
