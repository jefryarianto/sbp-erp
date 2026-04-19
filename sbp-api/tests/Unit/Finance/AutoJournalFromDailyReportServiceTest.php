<?php

namespace Tests\Unit\Finance;

use App\Domain\DailyReport\Models\DailyReport;
use App\Domain\Finance\Models\JournalEntry;
use App\Domain\Finance\Services\AutoJournalFromDailyReportService;
use App\Domain\Master\Models\Coa;
use App\Domain\Master\Models\Equipment;
use App\Domain\Master\Models\LaborType;
use App\Domain\Master\Models\Project;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AutoJournalFromDailyReportServiceTest extends TestCase
{
    private AutoJournalFromDailyReportService $service;

    private Project $project;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new AutoJournalFromDailyReportService;
        $this->user = User::factory()->create();
        $this->project = Project::make([
            'id' => (string) Str::uuid(),
            'name' => 'Test Project',
            'code' => 'PRJ-TEST',
            'created_by' => $this->user->id,
        ]);
        $this->project->save();
    }

    private function createDailyReport(array $overrides = []): DailyReport
    {
        return DailyReport::make(array_merge([
            'id' => (string) Str::uuid(),
            'project_id' => $this->project->id,
            'created_by' => $this->user->id,
            'report_date' => now()->toDateString(),
            'shift' => 'day',
            'weather' => 'clear',
            'weather_impact' => 'none',
            'status' => 'draft',
            'approval_level' => 0,
        ], $overrides));
    }

    public function test_execute_throws_when_total_cost_is_zero(): void
    {
        $dailyReport = $this->createDailyReport();
        $dailyReport->save();

        $this->expectException(ValidationException::class);
        $this->service->execute($dailyReport->id);
    }

    public function test_execute_throws_when_debit_not_equal_credit(): void
    {
        $dailyReport = $this->createDailyReport();
        $dailyReport->save();

        $equipment = Equipment::make([
            'id' => (string) Str::uuid(),
            'code' => 'EQ-001',
            'name' => 'Excavator',
            'hourly_rate' => 150000,
        ]);
        $equipment->save();

        $dailyReport->equipmentUsages()->create([
            'id' => (string) Str::uuid(),
            'equipment_id' => $equipment->id,
            'hm_used' => 5,
            'hm_remaining' => 10,
        ]);

        $this->expectException(ValidationException::class);
        $this->service->execute($dailyReport->id);
    }

    public function test_execute_creates_journal_with_correct_lines(): void
    {
        Coa::create(['id' => (string) Str::uuid(), 'code' => '5103', 'name' => 'Beban Peralatan', 'type' => 'debit', 'normal_balance' => 'debit', 'level' => 1, 'is_active' => true]);
        Coa::create(['id' => (string) Str::uuid(), 'code' => '5102', 'name' => 'Beban Tenaga Kerja', 'type' => 'debit', 'normal_balance' => 'debit', 'level' => 1, 'is_active' => true]);
        Coa::create(['id' => (string) Str::uuid(), 'code' => '5101', 'name' => 'Beban Material', 'type' => 'debit', 'normal_balance' => 'debit', 'level' => 1, 'is_active' => true]);
        Coa::create(['id' => (string) Str::uuid(), 'code' => '1202', 'name' => 'Persediaan Material', 'type' => 'credit', 'normal_balance' => 'debit', 'level' => 1, 'is_active' => true]);
        Coa::create(['id' => (string) Str::uuid(), 'code' => '2191', 'name' => 'Alokasi Peralatan', 'type' => 'credit', 'normal_balance' => 'debit', 'level' => 1, 'is_active' => true]);
        Coa::create(['id' => (string) Str::uuid(), 'code' => '2102', 'name' => 'Hutang Accrued', 'type' => 'credit', 'normal_balance' => 'credit', 'level' => 1, 'is_active' => true]);

        $dailyReport = $this->createDailyReport();
        $dailyReport->save();

        $equipment = Equipment::make([
            'id' => (string) Str::uuid(),
            'code' => 'EQ-002',
            'name' => 'Excavator 2',
            'hourly_rate' => 100000,
        ]);
        $equipment->save();

        $dailyReport->equipmentUsages()->create([
            'id' => (string) Str::uuid(),
            'equipment_id' => $equipment->id,
            'hm_used' => 1,
            'hm_remaining' => 9,
        ]);

        $laborType = LaborType::make([
            'id' => (string) Str::uuid(),
            'code' => 'LT-001',
            'name' => 'Tukang',
            'daily_rate' => 150000,
        ]);
        $laborType->save();

        $dailyReport->laborEntries()->create([
            'id' => (string) Str::uuid(),
            'labor_type_id' => $laborType->id,
            'quantity' => 2,
        ]);

        $journalEntry = $this->service->execute($dailyReport->id);

        $this->assertInstanceOf(JournalEntry::class, $journalEntry);
        $this->assertNotEmpty($journalEntry->lines);
        $this->assertDatabaseHas('journal_entries', [
            'id' => $journalEntry->id,
            'reference_type' => 'daily_report',
            'reference_id' => $dailyReport->id,
        ]);
    }

    public function test_execute_throws_for_duplicate_auto_journal(): void
    {
        Coa::create(['id' => (string) Str::uuid(), 'code' => '5103', 'name' => 'Beban Peralatan', 'type' => 'debit', 'normal_balance' => 'debit', 'level' => 1, 'is_active' => true]);
        Coa::create(['id' => (string) Str::uuid(), 'code' => '5102', 'name' => 'Beban TK', 'type' => 'debit', 'normal_balance' => 'debit', 'level' => 1, 'is_active' => true]);
        Coa::create(['id' => (string) Str::uuid(), 'code' => '2191', 'name' => 'Alokasi', 'type' => 'credit', 'normal_balance' => 'debit', 'level' => 1, 'is_active' => true]);
        Coa::create(['id' => (string) Str::uuid(), 'code' => '2102', 'name' => 'Hutang', 'type' => 'credit', 'normal_balance' => 'credit', 'level' => 1, 'is_active' => true]);

        $dailyReport = $this->createDailyReport();
        $dailyReport->save();

        $equipment = Equipment::make([
            'id' => (string) Str::uuid(),
            'code' => 'EQ-003',
            'name' => 'Excavator 3',
            'hourly_rate' => 100000,
        ]);
        $equipment->save();

        $dailyReport->equipmentUsages()->create([
            'id' => (string) Str::uuid(),
            'equipment_id' => $equipment->id,
            'hm_used' => 1,
            'hm_remaining' => 9,
        ]);

        $this->service->execute($dailyReport->id);

        $this->expectException(ValidationException::class);
        $this->service->execute($dailyReport->id);
    }

    public function test_calculate_equipment_cost_uses_hourly_rate(): void
    {
        $dailyReport = $this->createDailyReport();
        $dailyReport->save();

        $equipment = Equipment::make([
            'id' => (string) Str::uuid(),
            'code' => 'EQ-004',
            'name' => 'Excavator 4',
            'hourly_rate' => 200000,
        ]);
        $equipment->save();

        $dailyReport->equipmentUsages()->create([
            'id' => (string) Str::uuid(),
            'equipment_id' => $equipment->id,
            'hm_used' => 3,
            'hm_remaining' => 7,
        ]);

        $reflector = new \ReflectionClass($this->service);
        $method = $reflector->getMethod('calculateEquipmentCost');
        $method->setAccessible(true);

        $result = $method->invoke($this->service, $dailyReport);

        $this->assertSame('600000.00', $result);
    }

    public function test_calculate_labor_cost_uses_daily_rate(): void
    {
        $dailyReport = $this->createDailyReport();
        $dailyReport->save();

        $laborType = LaborType::make([
            'id' => (string) Str::uuid(),
            'code' => 'LT-002',
            'name' => 'Tukang 2',
            'daily_rate' => 250000,
        ]);
        $laborType->save();

        $dailyReport->laborEntries()->create([
            'id' => (string) Str::uuid(),
            'labor_type_id' => $laborType->id,
            'quantity' => 5,
        ]);

        $reflector = new \ReflectionClass($this->service);
        $method = $reflector->getMethod('calculateLaborCost');
        $method->setAccessible(true);

        $result = $method->invoke($this->service, $dailyReport);

        $this->assertSame('1250000.00', $result);
    }

    public function test_calculate_material_cost_resolves_from_rap(): void
    {
        $dailyReport = $this->createDailyReport();
        $dailyReport->save();

        $reflector = new \ReflectionClass($this->service);
        $method = $reflector->getMethod('calculateMaterialCost');
        $method->setAccessible(true);

        $result = $method->invoke($this->service, $dailyReport);

        $this->assertSame('0.00', $result);
    }

    public function test_execute_throws_when_required_coa_missing(): void
    {
        $dailyReport = $this->createDailyReport();
        $dailyReport->save();

        $equipment = Equipment::make([
            'id' => (string) Str::uuid(),
            'code' => 'EQ-005',
            'name' => 'Excavator 5',
            'hourly_rate' => 100000,
        ]);
        $equipment->save();

        $dailyReport->equipmentUsages()->create([
            'id' => (string) Str::uuid(),
            'equipment_id' => $equipment->id,
            'hm_used' => 1,
            'hm_remaining' => 9,
        ]);

        $this->expectException(ValidationException::class);
        $this->service->execute($dailyReport->id);
    }

    protected function getEnvironmentSetUp(): array
    {
        return [
            'APP_ENV' => 'testing',
        ];
    }
}
