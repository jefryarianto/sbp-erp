<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KpiTestProjectSeeder extends Seeder
{
    /**
     * Dedicated isolated KPI dataset targets:
     * - RAP total: 81,520,000
     * - Planned volume: 88
     * - Actual volume: 13.2 (progress 15%)
     * - Equipment cost: 2,550,000
     * - Labor cost: 2,000,000
     * - Material cost: 6,500,000
     * - Actual cost: 11,050,000
     * - CPI: ~1.1066
     */
    public function run(): void
    {
        $now = now();

        // Fixed IDs to keep seed deterministic/re-runnable.
        $projectId = '9c27fa51-0e5a-44ab-bf22-3d6e9c95d301';
        $materialCategoryId = '9c27fa51-0e5a-44ab-bf22-3d6e9c95d302';
        $materialId = '9c27fa51-0e5a-44ab-bf22-3d6e9c95d303';
        $equipmentCategoryId = '9c27fa51-0e5a-44ab-bf22-3d6e9c95d304';
        $equipmentId = '9c27fa51-0e5a-44ab-bf22-3d6e9c95d305';
        $laborTypeId = '9c27fa51-0e5a-44ab-bf22-3d6e9c95d306';

        $rapHeaderId = '9c27fa51-0e5a-44ab-bf22-3d6e9c95d307';
        $rapItemAId = '9c27fa51-0e5a-44ab-bf22-3d6e9c95d308';
        $rapItemBId = '9c27fa51-0e5a-44ab-bf22-3d6e9c95d309';
        $rapItemCId = '9c27fa51-0e5a-44ab-bf22-3d6e9c95d30a';

        $dailyReportId = '9c27fa51-0e5a-44ab-bf22-3d6e9c95d30b';
        $journalEntryId = '9c27fa51-0e5a-44ab-bf22-3d6e9c95d30c';

        $userId = DB::table('users')->where('email', 'test@example.com')->value('id')
            ?? DB::table('users')->value('id');

        if (! is_string($userId)) {
            throw new \RuntimeException('Seeder requires at least one user. Seed users first.');
        }

        $coaMaterialExpenseId = DB::table('coa')->where('code', '5101')->value('id');
        $coaLaborExpenseId = DB::table('coa')->where('code', '5102')->value('id');
        $coaEquipmentExpenseId = DB::table('coa')->where('code', '5103')->value('id');
        $coaMaterialInventoryId = DB::table('coa')->where('code', '1202')->value('id');
        $coaAccruedPayableId = DB::table('coa')->where('code', '2102')->value('id');
        $coaEquipmentAllocationId = DB::table('coa')->where('code', '2191')->value('id');

        foreach ([
            $coaMaterialExpenseId,
            $coaLaborExpenseId,
            $coaEquipmentExpenseId,
            $coaMaterialInventoryId,
            $coaAccruedPayableId,
            $coaEquipmentAllocationId,
        ] as $requiredCoa) {
            if (! is_string($requiredCoa)) {
                throw new \RuntimeException('Required minimum COA not found. Run MinimumFinanceCoaSeeder first.');
            }
        }

        DB::transaction(function () use (
            $now,
            $projectId,
            $materialCategoryId,
            $materialId,
            $equipmentCategoryId,
            $equipmentId,
            $laborTypeId,
            $rapHeaderId,
            $rapItemAId,
            $rapItemBId,
            $rapItemCId,
            $dailyReportId,
            $journalEntryId,
            $userId,
            $coaMaterialExpenseId,
            $coaLaborExpenseId,
            $coaEquipmentExpenseId,
            $coaMaterialInventoryId,
            $coaAccruedPayableId,
            $coaEquipmentAllocationId,
        ): void {
            DB::table('projects')->updateOrInsert(
                ['id' => $projectId],
                [
                    'name' => 'Project KPI Test Dedicated',
                    'created_by' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            DB::table('material_categories')->updateOrInsert(
                ['id' => $materialCategoryId],
                [
                    'name' => 'KPI Test Material Category',
                    'parent_id' => null,
                ],
            );

            DB::table('materials')->updateOrInsert(
                ['id' => $materialId],
                [
                    'code' => 'MAT-KPI-001',
                    'name' => 'Aggregate KPI Test',
                    'category_id' => $materialCategoryId,
                    'unit' => 'm3',
                    'cost_method' => 'average',
                    'is_active' => true,
                ],
            );

            DB::table('equipment_categories')->updateOrInsert(
                ['id' => $equipmentCategoryId],
                [
                    'name' => 'KPI Test Equipment Category',
                ],
            );

            DB::table('equipment')->updateOrInsert(
                ['id' => $equipmentId],
                [
                    'code' => 'EQ-KPI-001',
                    'name' => 'Excavator KPI Test',
                    'category_id' => $equipmentCategoryId,
                    'type' => 'excavator',
                    'ownership' => 'own',
                    'hourly_rate' => 250000,
                    'fuel_rate' => 18,
                    'status' => 'available',
                ],
            );

            DB::table('labor_types')->updateOrInsert(
                ['id' => $laborTypeId],
                [
                    'code' => 'LAB-KPI-001',
                    'name' => 'Tim Pekerja KPI Test',
                    'daily_rate' => 200000,
                ],
            );

            DB::table('rap_headers')->updateOrInsert(
                ['id' => $rapHeaderId],
                [
                    'project_id' => $projectId,
                    'version' => 1,
                    'revision_number' => 0,
                    'status' => 'approved',
                    'total_value' => 81520000,
                    'created_by' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            DB::table('rap_items')->updateOrInsert(
                ['id' => $rapItemAId],
                [
                    'rap_header_id' => $rapHeaderId,
                    'parent_id' => null,
                    'code' => 'A.1',
                    'description' => 'Pekerjaan Timbunan Zona A',
                    'unit' => 'm3',
                    'volume_planned' => 30,
                    'sort_order' => 1,
                    'level' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            DB::table('rap_items')->updateOrInsert(
                ['id' => $rapItemBId],
                [
                    'rap_header_id' => $rapHeaderId,
                    'parent_id' => null,
                    'code' => 'A.2',
                    'description' => 'Pekerjaan Timbunan Zona B',
                    'unit' => 'm3',
                    'volume_planned' => 28,
                    'sort_order' => 2,
                    'level' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            DB::table('rap_items')->updateOrInsert(
                ['id' => $rapItemCId],
                [
                    'rap_header_id' => $rapHeaderId,
                    'parent_id' => null,
                    'code' => 'A.3',
                    'description' => 'Pekerjaan Timbunan Zona C',
                    'unit' => 'm3',
                    'volume_planned' => 30,
                    'sort_order' => 3,
                    'level' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            // RAP total is explicitly fixed at header level to match target dashboard KPI.
            DB::table('rap_materials')->updateOrInsert(
                ['rap_item_id' => $rapItemAId, 'material_id' => $materialId],
                [
                    'id' => DB::table('rap_materials')->where('rap_item_id', $rapItemAId)->where('material_id', $materialId)->value('id')
                        ?? '9c27fa51-0e5a-44ab-bf22-3d6e9c95d401',
                    'quantity_per_unit' => 0.45,
                    'unit_price' => 500000,
                    'total_quantity' => 13.5,
                    'total_cost' => 6750000,
                    'waste_factor' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            DB::table('rap_materials')->updateOrInsert(
                ['rap_item_id' => $rapItemBId, 'material_id' => $materialId],
                [
                    'id' => DB::table('rap_materials')->where('rap_item_id', $rapItemBId)->where('material_id', $materialId)->value('id')
                        ?? '9c27fa51-0e5a-44ab-bf22-3d6e9c95d402',
                    'quantity_per_unit' => 0.40,
                    'unit_price' => 500000,
                    'total_quantity' => 11.2,
                    'total_cost' => 5600000,
                    'waste_factor' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            DB::table('rap_materials')->updateOrInsert(
                ['rap_item_id' => $rapItemCId, 'material_id' => $materialId],
                [
                    'id' => DB::table('rap_materials')->where('rap_item_id', $rapItemCId)->where('material_id', $materialId)->value('id')
                        ?? '9c27fa51-0e5a-44ab-bf22-3d6e9c95d403',
                    'quantity_per_unit' => 0.42,
                    'unit_price' => 500000,
                    'total_quantity' => 12.6,
                    'total_cost' => 6300000,
                    'waste_factor' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            DB::table('daily_reports')->updateOrInsert(
                ['id' => $dailyReportId],
                [
                    'project_id' => $projectId,
                    'report_date' => '2026-04-12',
                    'shift' => 'day',
                    'weather' => 'clear',
                    'weather_impact' => 'none',
                    'created_by' => $userId,
                    'status' => 'approved',
                    'approval_level' => 4,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            DB::table('daily_report_work_items')->updateOrInsert(
                ['daily_report_id' => $dailyReportId, 'rap_item_id' => $rapItemAId],
                [
                    'id' => DB::table('daily_report_work_items')->where('daily_report_id', $dailyReportId)->where('rap_item_id', $rapItemAId)->value('id')
                        ?? '9c27fa51-0e5a-44ab-bf22-3d6e9c95d501',
                    'volume_planned' => 30,
                    'volume_actual' => 4.5,
                    'deviation' => -25.5,
                    'cumulative_volume' => 4.5,
                    'labor_count' => json_encode(['crew_a' => 4]),
                    'calculation_result' => json_encode(['note' => 'KPI test seed item A']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            DB::table('daily_report_work_items')->updateOrInsert(
                ['daily_report_id' => $dailyReportId, 'rap_item_id' => $rapItemBId],
                [
                    'id' => DB::table('daily_report_work_items')->where('daily_report_id', $dailyReportId)->where('rap_item_id', $rapItemBId)->value('id')
                        ?? '9c27fa51-0e5a-44ab-bf22-3d6e9c95d502',
                    'volume_planned' => 28,
                    'volume_actual' => 3.9,
                    'deviation' => -24.1,
                    'cumulative_volume' => 3.9,
                    'labor_count' => json_encode(['crew_b' => 3]),
                    'calculation_result' => json_encode(['note' => 'KPI test seed item B']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            DB::table('daily_report_work_items')->updateOrInsert(
                ['daily_report_id' => $dailyReportId, 'rap_item_id' => $rapItemCId],
                [
                    'id' => DB::table('daily_report_work_items')->where('daily_report_id', $dailyReportId)->where('rap_item_id', $rapItemCId)->value('id')
                        ?? '9c27fa51-0e5a-44ab-bf22-3d6e9c95d503',
                    'volume_planned' => 30,
                    'volume_actual' => 4.8,
                    'deviation' => -25.2,
                    'cumulative_volume' => 4.8,
                    'labor_count' => json_encode(['crew_c' => 3]),
                    'calculation_result' => json_encode(['note' => 'KPI test seed item C']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            DB::table('daily_report_equipment')->updateOrInsert(
                ['daily_report_id' => $dailyReportId, 'equipment_id' => $equipmentId],
                [
                    'id' => DB::table('daily_report_equipment')->where('daily_report_id', $dailyReportId)->where('equipment_id', $equipmentId)->value('id')
                        ?? '9c27fa51-0e5a-44ab-bf22-3d6e9c95d601',
                    'hm_start' => 100,
                    'hm_end' => 110.2,
                    'hm_used' => 10.2,
                    'condition' => 'normal',
                    'operator_name' => 'Operator KPI',
                    'fuel_filled' => 75,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            DB::table('daily_report_labor')->updateOrInsert(
                ['daily_report_id' => $dailyReportId, 'labor_type_id' => $laborTypeId],
                [
                    'id' => DB::table('daily_report_labor')->where('daily_report_id', $dailyReportId)->where('labor_type_id', $laborTypeId)->value('id')
                        ?? '9c27fa51-0e5a-44ab-bf22-3d6e9c95d701',
                    'quantity' => 10,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            DB::table('daily_report_material_usage')->updateOrInsert(
                ['daily_report_id' => $dailyReportId, 'material_id' => $materialId],
                [
                    'id' => DB::table('daily_report_material_usage')->where('daily_report_id', $dailyReportId)->where('material_id', $materialId)->value('id')
                        ?? '9c27fa51-0e5a-44ab-bf22-3d6e9c95d801',
                    'quantity' => 13,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            DB::table('journal_entries')->updateOrInsert(
                ['id' => $journalEntryId],
                [
                    'journal_code' => 'JE-KPI-20260412-001',
                    'journal_date' => '2026-04-12',
                    'description' => 'KPI test actual cost allocation',
                    'reference_type' => 'daily_report',
                    'reference_id' => $dailyReportId,
                    'source' => 'auto',
                    'posted' => true,
                    'fiscal_month' => 4,
                    'fiscal_year' => 2026,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            $lines = [
                // Debits (actual cost used by dashboard)
                ['id' => '9c27fa51-0e5a-44ab-bf22-3d6e9c95d901', 'coa_id' => $coaEquipmentExpenseId, 'dr' => 2550000, 'cr' => 0, 'desc' => 'Equipment cost KPI'],
                ['id' => '9c27fa51-0e5a-44ab-bf22-3d6e9c95d902', 'coa_id' => $coaLaborExpenseId, 'dr' => 2000000, 'cr' => 0, 'desc' => 'Labor cost KPI'],
                ['id' => '9c27fa51-0e5a-44ab-bf22-3d6e9c95d903', 'coa_id' => $coaMaterialExpenseId, 'dr' => 6500000, 'cr' => 0, 'desc' => 'Material cost KPI'],

                // Credits (to keep journal balanced)
                ['id' => '9c27fa51-0e5a-44ab-bf22-3d6e9c95d904', 'coa_id' => $coaEquipmentAllocationId, 'dr' => 0, 'cr' => 2550000, 'desc' => 'Equipment allocation KPI'],
                ['id' => '9c27fa51-0e5a-44ab-bf22-3d6e9c95d905', 'coa_id' => $coaAccruedPayableId, 'dr' => 0, 'cr' => 2000000, 'desc' => 'Accrued labor KPI'],
                ['id' => '9c27fa51-0e5a-44ab-bf22-3d6e9c95d906', 'coa_id' => $coaMaterialInventoryId, 'dr' => 0, 'cr' => 6500000, 'desc' => 'Material inventory KPI'],
            ];

            foreach ($lines as $line) {
                DB::table('journal_lines')->updateOrInsert(
                    ['id' => $line['id']],
                    [
                        'journal_entry_id' => $journalEntryId,
                        'coa_id' => $line['coa_id'],
                        'dr_amount' => $line['dr'],
                        'cr_amount' => $line['cr'],
                        'project_id' => $projectId,
                        'quarry_id' => null,
                        'description' => $line['desc'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                );
            }
        });
    }
}
