<?php

namespace Tests\Feature\DailyReport;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DailyReportModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_daily_report(): void
    {
        [$user, $projectId] = $this->seedProjectContext();

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports", [
            'report_date' => '2026-04-11',
            'shift' => 'day',
            'weather' => 'clear',
            'weather_impact' => 'none',
            'created_by' => $user->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('project_id', $projectId)
            ->assertJsonPath('status', 'draft');

        $this->assertDatabaseHas('daily_reports', [
            'project_id' => $projectId,
            'created_by' => $user->id,
            'status' => 'draft',
            'shift' => 'day',
            'weather' => 'clear',
        ]);
    }

    public function test_it_adds_equipment_with_valid_hm(): void
    {
        [$user, $projectId, $dailyReportId, $equipmentId] = $this->seedDailyReportWithEquipment();

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/equipment", [
            'equipment_id' => $equipmentId,
            'hm_start' => 100.25,
            'hm_end' => 108.75,
            'condition' => 'normal',
            'operator_name' => 'Operator A',
            'fuel_filled' => 20.5,
        ]);

        $response->assertCreated()
            ->assertJsonPath('equipment_id', $equipmentId)
            ->assertJsonPath('hm_used', '8.50');

        $this->assertDatabaseHas('daily_report_equipment', [
            'daily_report_id' => $dailyReportId,
            'equipment_id' => $equipmentId,
            'hm_used' => 8.50,
        ]);
    }

    public function test_it_rejects_work_item_when_cumulative_volume_exceeds_rap_planned_volume(): void
    {
        [, $projectId, $dailyReportId, $rapItemId] = $this->seedDailyReportForWorkItemValidation();

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/work-items", [
            'rap_item_id' => $rapItemId,
            'volume_planned' => 10,
            'volume_actual' => 11,
            'deviation' => 1,
            'cumulative_volume' => 11,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['cumulative_volume']);
    }

    public function test_it_rejects_equipment_when_hm_used_exceeds_24_hours(): void
    {
        [, $projectId, $dailyReportId, $equipmentId] = $this->seedDailyReportWithEquipment();

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/equipment", [
            'equipment_id' => $equipmentId,
            'hm_start' => 100,
            'hm_end' => 130.5,
            'condition' => 'warning',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['hm_used']);
    }

    public function test_it_submits_daily_report_from_draft_to_submitted(): void
    {
        [, $projectId, $dailyReportId] = $this->seedDailyReportWithEquipment();

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/submit", []);

        $response->assertOk()
            ->assertJsonPath('id', $dailyReportId)
            ->assertJsonPath('status', 'submitted');

        $this->assertDatabaseHas('daily_reports', [
            'id' => $dailyReportId,
            'status' => 'submitted',
        ]);

        $this->assertDatabaseHas('approvals', [
            'approvable_type' => 'daily_reports',
            'approvable_id' => $dailyReportId,
            'status' => 'pending',
            'current_level' => 1,
        ]);
    }

    public function test_approve_increments_level(): void
    {
        [$user, $projectId, $dailyReportId] = $this->seedAndSubmitDailyReportForApproval();
        Sanctum::actingAs($user);

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", [
            'comments' => 'Approved at level 1',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('current_level', 2);

        $this->assertDatabaseHas('approvals', [
            'approvable_type' => 'daily_reports',
            'approvable_id' => $dailyReportId,
            'status' => 'pending',
            'current_level' => 2,
        ]);

        $this->assertDatabaseHas('approval_history', [
            'approval_id' => $response->json('id'),
            'level' => 1,
            'approver_user_id' => $user->id,
            'action' => 'approved',
            'comments' => 'Approved at level 1',
        ]);

        $this->assertDatabaseHas('daily_reports', [
            'id' => $dailyReportId,
            'approval_level' => 1,
            'status' => 'submitted',
        ]);
    }

    public function test_final_approve_marks_daily_report_approved(): void
    {
        [$user, $projectId, $dailyReportId] = $this->seedAndSubmitDailyReportForApproval();
        Sanctum::actingAs($user);

        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", [])->assertOk();
        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", [])->assertOk();
        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", [])->assertOk();

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", [
            'comments' => 'Final approval',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'approved');

        $this->assertDatabaseHas('approvals', [
            'approvable_type' => 'daily_reports',
            'approvable_id' => $dailyReportId,
            'status' => 'approved',
            'current_level' => 4,
        ]);

        $this->assertDatabaseHas('daily_reports', [
            'id' => $dailyReportId,
            'approval_level' => 4,
            'status' => 'approved',
        ]);
    }

    public function test_locked_behavior_works_after_final_approval(): void
    {
        [$user, $projectId, $dailyReportId] = $this->seedAndSubmitDailyReportForApproval();
        Sanctum::actingAs($user);

        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", [])->assertOk();
        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", [])->assertOk();
        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", [])->assertOk();
        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", [])->assertOk();

        $laborTypeId = $this->seedLaborType('LB-DR-LOCK-001', 'Helper', 120000);

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/labor", [
            'labor_type_id' => $laborTypeId,
            'quantity' => 2,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Daily report is locked and cannot be modified',
            ]);
    }

    public function test_submit_endpoint_rejects_non_draft_reports(): void
    {
        [, $projectId, $dailyReportId] = $this->seedAndSubmitDailyReportForApproval();

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/submit", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_approved_report_cannot_add_work_item_material_labor_or_equipment(): void
    {
        [$user, $projectId, $dailyReportId] = $this->seedAndSubmitDailyReportForApproval();
        Sanctum::actingAs($user);

        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", [])->assertOk();
        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", [])->assertOk();
        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", [])->assertOk();
        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", [])->assertOk();

        $rapItemId = (string) DB::table('daily_report_work_items')
            ->where('daily_report_id', $dailyReportId)
            ->value('rap_item_id');

        $equipmentId = (string) DB::table('daily_report_equipment')
            ->where('daily_report_id', $dailyReportId)
            ->value('equipment_id');

        $materialId = $this->seedMaterial('MT-DR-LOCK-ALL-001', 'Split');
        $laborTypeId = $this->seedLaborType('LB-DR-LOCK-ALL-001', 'Operator', 130000);

        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/work-items", [
            'rap_item_id' => $rapItemId,
            'volume_planned' => 10,
            'volume_actual' => 1,
            'deviation' => -9,
            'cumulative_volume' => 9,
        ])->assertStatus(422)
            ->assertJson([
                'message' => 'Daily report is locked and cannot be modified',
            ]);

        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/material-usage", [
            'material_id' => $materialId,
            'quantity' => 1,
        ])->assertStatus(422)
            ->assertJson([
                'message' => 'Daily report is locked and cannot be modified',
            ]);

        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/labor", [
            'labor_type_id' => $laborTypeId,
            'quantity' => 1,
        ])->assertStatus(422)
            ->assertJson([
                'message' => 'Daily report is locked and cannot be modified',
            ]);

        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/equipment", [
            'equipment_id' => $equipmentId,
            'hm_start' => 20,
            'hm_end' => 22,
            'condition' => 'normal',
            'operator_name' => 'Locked operator',
            'fuel_filled' => 5,
        ])->assertStatus(422)
            ->assertJson([
                'message' => 'Daily report is locked and cannot be modified',
            ]);
    }

    public function test_reject_marks_daily_report_rejected(): void
    {
        [$user, $projectId, $dailyReportId] = $this->seedAndSubmitDailyReportForApproval();
        Sanctum::actingAs($user);

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/reject", [
            'comments' => 'Rejected due to mismatch',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'rejected');

        $this->assertDatabaseHas('approvals', [
            'approvable_type' => 'daily_reports',
            'approvable_id' => $dailyReportId,
            'status' => 'rejected',
        ]);

        $this->assertDatabaseHas('daily_reports', [
            'id' => $dailyReportId,
            'status' => 'rejected',
        ]);

        $this->assertDatabaseHas('approval_history', [
            'approval_id' => $response->json('id'),
            'approver_user_id' => $user->id,
            'action' => 'rejected',
            'comments' => 'Rejected due to mismatch',
        ]);
    }

    public function test_cannot_approve_twice_after_final_approval(): void
    {
        [$user, $projectId, $dailyReportId] = $this->seedAndSubmitDailyReportForApproval();
        Sanctum::actingAs($user);

        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", [])->assertOk();
        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", [])->assertOk();
        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", [])->assertOk();
        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", [])->assertOk();

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/approve", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['approval']);

        $this->assertSame(
            4,
            DB::table('approval_history')
                ->join('approvals', 'approvals.id', '=', 'approval_history.approval_id')
                ->where('approvals.approvable_type', 'daily_reports')
                ->where('approvals.approvable_id', $dailyReportId)
                ->count(),
        );
    }

    public function test_it_adds_labor_to_daily_report(): void
    {
        [, $projectId, $dailyReportId] = $this->seedDailyReportForAutoJournal();
        $laborTypeId = $this->seedLaborType('LB-DR-001', 'Tukang', 150000);

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/labor", [
            'labor_type_id' => $laborTypeId,
            'quantity' => 3,
        ]);

        $response->assertCreated()
            ->assertJsonPath('labor_type_id', $laborTypeId)
            ->assertJsonPath('quantity', 3);

        $this->assertDatabaseHas('daily_report_labor', [
            'daily_report_id' => $dailyReportId,
            'labor_type_id' => $laborTypeId,
            'quantity' => 3,
        ]);
    }

    public function test_it_adds_material_usage_to_daily_report(): void
    {
        [, $projectId, $dailyReportId] = $this->seedDailyReportForAutoJournal();
        $materialId = $this->seedMaterial('MT-DR-001', 'Semen');

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/material-usage", [
            'material_id' => $materialId,
            'quantity' => 2.5,
        ]);

        $response->assertCreated()
            ->assertJsonPath('material_id', $materialId)
            ->assertJsonPath('quantity', '2.5000');

        $this->assertDatabaseHas('daily_report_material_usage', [
            'daily_report_id' => $dailyReportId,
            'material_id' => $materialId,
            'quantity' => 2.5,
        ]);
    }

    public function test_apply_stock_reduces_material_usage_from_project_stock(): void
    {
        [$user, $projectId, $dailyReportId, $materialId] = $this->seedDailyReportForStockApply();

        $this->seedProjectStock($projectId, $materialId, 10, 150000);

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/apply-stock", []);

        $response->assertCreated()
            ->assertJsonPath('daily_report_id', $dailyReportId);

        $this->assertDatabaseHas('stocks', [
            'location_type' => 'project',
            'location_id' => $projectId,
            'material_id' => $materialId,
            'quantity' => 8,
        ]);
    }

    public function test_apply_stock_creates_stock_mutation(): void
    {
        [$user, $projectId, $dailyReportId, $materialId] = $this->seedDailyReportForStockApply();

        $this->seedProjectStock($projectId, $materialId, 5, 125000);

        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/apply-stock", [])
            ->assertCreated();

        $this->assertDatabaseHas('stock_mutations', [
            'reference_type' => 'daily_report',
            'reference_id' => $dailyReportId,
            'source_type' => 'project',
            'destination_type' => 'usage',
            'material_id' => $materialId,
            'quantity' => -2,
            'unit_cost' => 125000,
            'created_by' => $user->id,
        ]);
    }

    public function test_apply_stock_rejects_when_stock_is_insufficient(): void
    {
        [$user, $projectId, $dailyReportId, $materialId] = $this->seedDailyReportForStockApply();

        $this->seedProjectStock($projectId, $materialId, 1, 100000);

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/apply-stock", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['stock']);
    }

    public function test_apply_stock_rejects_duplicate_application_for_same_daily_report(): void
    {
        [$user, $projectId, $dailyReportId, $materialId] = $this->seedDailyReportForStockApply();

        $this->seedProjectStock($projectId, $materialId, 10, 100000);

        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/apply-stock", [])
            ->assertCreated();

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/apply-stock", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['daily_report_id']);
    }

    public function test_it_creates_auto_journal_from_daily_report(): void
    {
        [, $projectId, $dailyReportId] = $this->seedDailyReportForAutoJournal();

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/auto-journal", []);

        $response->assertCreated()
            ->assertJsonPath('reference_type', 'daily_report')
            ->assertJsonPath('reference_id', $dailyReportId)
            ->assertJsonPath('source', 'auto');

        $this->assertDatabaseHas('journal_entries', [
            'reference_type' => 'daily_report',
            'reference_id' => $dailyReportId,
            'source' => 'auto',
        ]);

        $journalEntryId = $response->json('id');
        $this->assertDatabaseCount('journal_lines', 4);
        $this->assertDatabaseHas('journal_lines', [
            'journal_entry_id' => $journalEntryId,
            'project_id' => $projectId,
        ]);
    }

    public function test_it_rejects_duplicate_auto_journal_creation(): void
    {
        [, $projectId, $dailyReportId] = $this->seedDailyReportForAutoJournal();

        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/auto-journal", [])
            ->assertCreated();

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/auto-journal", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['daily_report_id']);
    }

    public function test_auto_journal_debit_equals_credit(): void
    {
        [, $projectId, $dailyReportId] = $this->seedDailyReportForAutoJournal();

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/auto-journal", []);
        $response->assertCreated();

        $journalEntryId = $response->json('id');

        $debit = (string) DB::table('journal_lines')
            ->where('journal_entry_id', $journalEntryId)
            ->sum('dr_amount');

        $credit = (string) DB::table('journal_lines')
            ->where('journal_entry_id', $journalEntryId)
            ->sum('cr_amount');

        $this->assertSame(number_format((float) $debit, 2, '.', ''), number_format((float) $credit, 2, '.', ''));
    }

    public function test_auto_journal_includes_labor_cost_line(): void
    {
        [, $projectId, $dailyReportId] = $this->seedDailyReportForAutoJournalWithLaborAndMaterial();

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/auto-journal", []);
        $response->assertCreated();

        $journalEntryId = $response->json('id');

        $this->assertTrue(
            DB::table('journal_lines as jl')
                ->join('coa as c', 'c.id', '=', 'jl.coa_id')
                ->where('jl.journal_entry_id', $journalEntryId)
                ->where('c.code', '5102')
                ->where('jl.dr_amount', 300000)
                ->exists(),
        );

        $this->assertTrue(
            DB::table('journal_lines as jl')
                ->join('coa as c', 'c.id', '=', 'jl.coa_id')
                ->where('jl.journal_entry_id', $journalEntryId)
                ->where('c.code', '2102')
                ->where('jl.cr_amount', 300000)
                ->exists(),
        );
    }

    public function test_auto_journal_includes_material_cost_line(): void
    {
        [, $projectId, $dailyReportId] = $this->seedDailyReportForAutoJournalWithLaborAndMaterial();

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/auto-journal", []);
        $response->assertCreated();

        $journalEntryId = $response->json('id');

        $this->assertTrue(
            DB::table('journal_lines as jl')
                ->join('coa as c', 'c.id', '=', 'jl.coa_id')
                ->where('jl.journal_entry_id', $journalEntryId)
                ->where('c.code', '5101')
                ->where('jl.dr_amount', 200000)
                ->exists(),
        );

        $this->assertTrue(
            DB::table('journal_lines as jl')
                ->join('coa as c', 'c.id', '=', 'jl.coa_id')
                ->where('jl.journal_entry_id', $journalEntryId)
                ->where('c.code', '1202')
                ->where('jl.cr_amount', 200000)
                ->exists(),
        );
    }

    public function test_auto_journal_debit_equals_credit_after_adding_labor_and_material(): void
    {
        [, $projectId, $dailyReportId] = $this->seedDailyReportForAutoJournalWithLaborAndMaterial();

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/auto-journal", []);
        $response->assertCreated();

        $journalEntryId = $response->json('id');

        $debit = (string) DB::table('journal_lines')
            ->where('journal_entry_id', $journalEntryId)
            ->sum('dr_amount');

        $credit = (string) DB::table('journal_lines')
            ->where('journal_entry_id', $journalEntryId)
            ->sum('cr_amount');

        $this->assertSame(number_format((float) $debit, 2, '.', ''), number_format((float) $credit, 2, '.', ''));
    }

    public function test_cannot_add_work_item_after_approved(): void
    {
        [, $projectId, $dailyReportId, $rapItemId] = $this->seedDailyReportForWorkItemValidation();

        DB::table('daily_reports')
            ->where('id', $dailyReportId)
            ->update(['status' => 'approved']);

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/work-items", [
            'rap_item_id' => $rapItemId,
            'volume_planned' => 10,
            'volume_actual' => 5,
            'deviation' => -5,
            'cumulative_volume' => 5,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Daily report is locked and cannot be modified',
            ]);
    }

    public function test_cannot_modify_material_after_approved(): void
    {
        [, $projectId, $dailyReportId] = $this->seedDailyReportForAutoJournal();
        $materialId = $this->seedMaterial('MT-DR-LOCK-001', 'Batu Kali');

        DB::table('daily_reports')
            ->where('id', $dailyReportId)
            ->update(['status' => 'approved']);

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/material-usage", [
            'material_id' => $materialId,
            'quantity' => 1,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Daily report is locked and cannot be modified',
            ]);
    }

    public function test_cannot_re_submit_after_approved(): void
    {
        [, $projectId, $dailyReportId] = $this->seedAndSubmitDailyReportForApproval();

        DB::table('daily_reports')
            ->where('id', $dailyReportId)
            ->update(['status' => 'approved']);

        $response = $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/submit", []);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Daily report is locked and cannot be modified',
            ]);
    }

    /**
     * @return array{0: User, 1: string}
     */
    private function seedProjectContext(): array
    {
        $this->seedApprovalFlow();

        $user = User::query()->create([
            'name' => 'Daily Report Tester',
            'email' => 'daily-report@example.com',
            'password' => 'secret123',
        ]);

        $projectId = (string) Str::uuid();
        DB::table('projects')->insert([
            'id' => $projectId,
            'name' => 'Project Daily Report',
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$user, $projectId];
    }

    /**
     * @return array{0: User, 1: string, 2: string}
     */
    private function seedAndSubmitDailyReportForApproval(): array
    {
        [$user, $projectId, $dailyReportId] = $this->seedDailyReportForAutoJournal();

        $this->postJson("/api/projects/{$projectId}/daily-reports/{$dailyReportId}/submit", [])
            ->assertOk();

        return [$user, $projectId, $dailyReportId];
    }

    private function seedApprovalFlow(): void
    {
        $exists = DB::table('approval_flows')
            ->where('module', 'daily_report')
            ->exists();

        if ($exists) {
            return;
        }

        DB::table('approval_flows')->insert([
            'id' => (string) Str::uuid(),
            'flow_name' => 'Default Daily Report Approval Flow',
            'module' => 'daily_report',
            'levels' => json_encode([
                ['level' => 1, 'role' => 'mandor'],
                ['level' => 2, 'role' => 'site_manager'],
                ['level' => 3, 'role' => 'project_manager'],
                ['level' => 4, 'role' => 'manager'],
            ], JSON_THROW_ON_ERROR),
        ]);
    }

    /**
     * @return array{0: User, 1: string, 2: string, 3: string}
     */
    private function seedDailyReportWithEquipment(): array
    {
        [$user, $projectId] = $this->seedProjectContext();

        $equipmentCategoryId = (string) Str::uuid();
        DB::table('equipment_categories')->insert([
            'id' => $equipmentCategoryId,
            'name' => 'Excavator',
        ]);

        $equipmentId = (string) Str::uuid();
        DB::table('equipment')->insert([
            'id' => $equipmentId,
            'code' => 'EQ-DR-001',
            'name' => 'Excavator X',
            'category_id' => $equipmentCategoryId,
            'type' => 'excavator',
            'ownership' => 'own',
            'hourly_rate' => 120000,
            'fuel_rate' => 15,
            'status' => 'available',
        ]);

        $dailyReportId = (string) Str::uuid();
        DB::table('daily_reports')->insert([
            'id' => $dailyReportId,
            'project_id' => $projectId,
            'report_date' => '2026-04-11',
            'shift' => 'day',
            'weather' => 'clear',
            'weather_impact' => 'none',
            'created_by' => $user->id,
            'status' => 'draft',
            'approval_level' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$user, $projectId, $dailyReportId, $equipmentId];
    }

    /**
     * @return array{0: User, 1: string, 2: string, 3: string}
     */
    private function seedDailyReportForWorkItemValidation(): array
    {
        [$user, $projectId] = $this->seedProjectContext();

        $dailyReportId = (string) Str::uuid();
        DB::table('daily_reports')->insert([
            'id' => $dailyReportId,
            'project_id' => $projectId,
            'report_date' => '2026-04-19',
            'shift' => 'day',
            'weather' => 'clear',
            'weather_impact' => 'none',
            'created_by' => $user->id,
            'status' => 'draft',
            'approval_level' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rapHeaderId = (string) Str::uuid();
        DB::table('rap_headers')->insert([
            'id' => $rapHeaderId,
            'project_id' => $projectId,
            'version' => 1,
            'revision_number' => 0,
            'status' => 'draft',
            'total_value' => 1000,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rapItemId = (string) Str::uuid();
        DB::table('rap_items')->insert([
            'id' => $rapItemId,
            'rap_header_id' => $rapHeaderId,
            'parent_id' => null,
            'code' => 'WV.1',
            'description' => 'Work item validation RAP',
            'unit' => 'm3',
            'volume_planned' => 10,
            'sort_order' => 1,
            'level' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$user, $projectId, $dailyReportId, $rapItemId];
    }

    /**
     * @return array{0: User, 1: string, 2: string}
     */
    private function seedDailyReportForAutoJournal(): array
    {
        [$user, $projectId, $dailyReportId, $equipmentId] = $this->seedDailyReportWithEquipment();

        $rapHeaderId = (string) Str::uuid();
        DB::table('rap_headers')->insert([
            'id' => $rapHeaderId,
            'project_id' => $projectId,
            'version' => 1,
            'revision_number' => 0,
            'status' => 'draft',
            'total_value' => 0,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rapItemId = (string) Str::uuid();
        DB::table('rap_items')->insert([
            'id' => $rapItemId,
            'rap_header_id' => $rapHeaderId,
            'parent_id' => null,
            'code' => 'A.1',
            'description' => 'Auto Journal Work Item',
            'unit' => 'm3',
            'volume_planned' => 100,
            'sort_order' => 1,
            'level' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('daily_report_work_items')->insert([
            'id' => (string) Str::uuid(),
            'daily_report_id' => $dailyReportId,
            'rap_item_id' => $rapItemId,
            'volume_planned' => 10,
            'volume_actual' => 8,
            'deviation' => -2,
            'cumulative_volume' => 8,
            'labor_count' => json_encode(['tukang' => 2, 'kenek' => 3], JSON_THROW_ON_ERROR),
            'calculation_result' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('daily_report_equipment')->insert([
            'id' => (string) Str::uuid(),
            'daily_report_id' => $dailyReportId,
            'equipment_id' => $equipmentId,
            'hm_start' => 10,
            'hm_end' => 12,
            'hm_used' => 2,
            'condition' => 'normal',
            'operator_name' => 'Operator Auto Journal',
            'fuel_filled' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('coa')->insert([
            [
                'id' => (string) Str::uuid(),
                'code' => '5101',
                'name' => 'Beban Material Proyek',
                'parent_id' => null,
                'type' => 'expense',
                'normal_balance' => 'debit',
                'level' => 2,
                'is_active' => true,
            ],
            [
                'id' => (string) Str::uuid(),
                'code' => '5102',
                'name' => 'Beban Tenaga Kerja',
                'parent_id' => null,
                'type' => 'expense',
                'normal_balance' => 'debit',
                'level' => 2,
                'is_active' => true,
            ],
            [
                'id' => (string) Str::uuid(),
                'code' => '5103',
                'name' => 'Beban Peralatan',
                'parent_id' => null,
                'type' => 'expense',
                'normal_balance' => 'debit',
                'level' => 2,
                'is_active' => true,
            ],
            [
                'id' => (string) Str::uuid(),
                'code' => '2102',
                'name' => 'Hutang Borongan',
                'parent_id' => null,
                'type' => 'liability',
                'normal_balance' => 'credit',
                'level' => 2,
                'is_active' => true,
            ],
            [
                'id' => (string) Str::uuid(),
                'code' => '1202',
                'name' => 'Persediaan Proyek',
                'parent_id' => null,
                'type' => 'asset',
                'normal_balance' => 'debit',
                'level' => 2,
                'is_active' => true,
            ],
            [
                'id' => (string) Str::uuid(),
                'code' => '2191',
                'name' => 'Alokasi Peralatan',
                'parent_id' => null,
                'type' => 'liability',
                'normal_balance' => 'credit',
                'level' => 2,
                'is_active' => true,
            ],
        ]);

        return [$user, $projectId, $dailyReportId];
    }

    /**
     * @return array{0: User, 1: string, 2: string}
     */
    private function seedDailyReportForAutoJournalWithLaborAndMaterial(): array
    {
        [$user, $projectId, $dailyReportId] = $this->seedDailyReportForAutoJournal();

        $laborTypeId = $this->seedLaborType('LB-DR-002', 'Kenek', 100000);
        DB::table('daily_report_labor')->insert([
            'id' => (string) Str::uuid(),
            'daily_report_id' => $dailyReportId,
            'labor_type_id' => $laborTypeId,
            'quantity' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $materialId = $this->seedMaterial('MT-DR-002', 'Pasir');
        DB::table('daily_report_material_usage')->insert([
            'id' => (string) Str::uuid(),
            'daily_report_id' => $dailyReportId,
            'material_id' => $materialId,
            'quantity' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rapItemId = DB::table('daily_report_work_items')->where('daily_report_id', $dailyReportId)->value('rap_item_id');

        DB::table('rap_materials')->insert([
            'id' => (string) Str::uuid(),
            'rap_item_id' => $rapItemId,
            'material_id' => $materialId,
            'quantity_per_unit' => 1,
            'unit_price' => 100000,
            'total_quantity' => 0,
            'total_cost' => 0,
            'waste_factor' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$user, $projectId, $dailyReportId];
    }

    private function seedLaborType(string $code, string $name, float $dailyRate): string
    {
        $laborTypeId = (string) Str::uuid();
        DB::table('labor_types')->insert([
            'id' => $laborTypeId,
            'code' => $code,
            'name' => $name,
            'daily_rate' => $dailyRate,
        ]);

        return $laborTypeId;
    }

    private function seedMaterial(string $code, string $name): string
    {
        $categoryId = (string) Str::uuid();
        DB::table('material_categories')->insert([
            'id' => $categoryId,
            'name' => sprintf('%s Category', $name),
            'parent_id' => null,
        ]);

        $materialId = (string) Str::uuid();
        DB::table('materials')->insert([
            'id' => $materialId,
            'code' => $code,
            'name' => $name,
            'category_id' => $categoryId,
            'unit' => 'm3',
            'cost_method' => 'fifo',
            'is_active' => true,
        ]);

        return $materialId;
    }

    /**
     * @return array{0: User, 1: string, 2: string, 3: string}
     */
    private function seedDailyReportForStockApply(): array
    {
        [$user, $projectId, $dailyReportId] = $this->seedDailyReportForAutoJournal();

        $materialId = (string) DB::table('daily_report_material_usage')
            ->where('daily_report_id', $dailyReportId)
            ->value('material_id');

        if ($materialId === '') {
            $materialId = $this->seedMaterial('MT-DR-STOCK-001', 'Batu Split');

            DB::table('daily_report_material_usage')->insert([
                'id' => (string) Str::uuid(),
                'daily_report_id' => $dailyReportId,
                'material_id' => $materialId,
                'quantity' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return [$user, $projectId, $dailyReportId, $materialId];
    }

    private function seedProjectStock(
        string $projectId,
        string $materialId,
        float $quantity,
        float $unitCostAvg,
    ): void {
        DB::table('stocks')->insert([
            'id' => (string) Str::uuid(),
            'location_type' => 'project',
            'location_id' => $projectId,
            'material_id' => $materialId,
            'quantity' => $quantity,
            'unit_cost_avg' => $unitCostAvg,
        ]);
    }
}
