<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StockMaterialSeeder extends Seeder
{
    public function run(): void
    {
        $userId = DB::table('users')->value('id');

        $projectId = DB::table('projects')->where('name', 'Project Stock Demo')->value('id') ?? (string) Str::uuid();
        DB::table('projects')->updateOrInsert(
            ['id' => $projectId],
            [
                'name' => 'Project Stock Demo',
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );

        $categoryId = DB::table('material_categories')->where('name', 'Stock Seed Category')->value('id') ?? (string) Str::uuid();
        DB::table('material_categories')->updateOrInsert(
            ['id' => $categoryId],
            [
                'name' => 'Stock Seed Category',
                'parent_id' => null,
            ],
        );

        $materialId = DB::table('materials')->where('code', 'MT-STOCK-001')->value('id') ?? (string) Str::uuid();
        DB::table('materials')->updateOrInsert(
            ['code' => 'MT-STOCK-001'],
            [
                'id' => $materialId,
                'name' => 'Batu Split Seed',
                'category_id' => $categoryId,
                'unit' => 'm3',
                'cost_method' => 'average',
                'is_active' => true,
            ],
        );

        DB::table('stocks')->updateOrInsert(
            [
                'location_type' => 'project',
                'location_id' => $projectId,
                'material_id' => $materialId,
            ],
            [
                'id' => DB::table('stocks')
                    ->where('location_type', 'project')
                    ->where('location_id', $projectId)
                    ->where('material_id', $materialId)
                    ->value('id') ?? (string) Str::uuid(),
                'quantity' => 100,
                'unit_cost_avg' => 150000,
            ],
        );
    }
}
