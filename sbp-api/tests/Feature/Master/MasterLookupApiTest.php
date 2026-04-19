<?php

namespace Tests\Feature\Master;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterLookupApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_material_category_can_be_created_and_listed(): void
    {
        $createResponse = $this->postJson('/api/material-categories', [
            'name' => 'Material Category Test',
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('name', 'Material Category Test');

        $this->assertDatabaseHas('material_categories', [
            'id' => $createResponse->json('id'),
            'name' => 'Material Category Test',
        ]);

        $this->getJson('/api/material-categories')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $createResponse->json('id'),
                'name' => 'Material Category Test',
            ]);
    }

    public function test_equipment_category_can_be_created_and_listed(): void
    {
        $createResponse = $this->postJson('/api/equipment-categories', [
            'name' => 'Equipment Category Test',
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('name', 'Equipment Category Test');

        $this->assertDatabaseHas('equipment_categories', [
            'id' => $createResponse->json('id'),
            'name' => 'Equipment Category Test',
        ]);

        $this->getJson('/api/equipment-categories')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $createResponse->json('id'),
                'name' => 'Equipment Category Test',
            ]);
    }

    public function test_labor_type_can_be_created_and_listed(): void
    {
        $createResponse = $this->postJson('/api/labor-types', [
            'code' => 'LB-POSTMAN-001',
            'name' => 'Labor Type Test',
            'daily_rate' => 125000,
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('code', 'LB-POSTMAN-001')
            ->assertJsonPath('name', 'Labor Type Test');

        $this->assertDatabaseHas('labor_types', [
            'id' => $createResponse->json('id'),
            'code' => 'LB-POSTMAN-001',
            'name' => 'Labor Type Test',
        ]);

        $this->getJson('/api/labor-types')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $createResponse->json('id'),
                'code' => 'LB-POSTMAN-001',
                'name' => 'Labor Type Test',
            ]);
    }
}
