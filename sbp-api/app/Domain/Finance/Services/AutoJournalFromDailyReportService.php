<?php

namespace App\Domain\Finance\Services;

use App\Domain\DailyReport\Models\DailyReport;
use App\Domain\Finance\Models\JournalEntry;
use App\Domain\Master\Models\Coa;
use App\Domain\RAP\Models\RAPMaterial;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AutoJournalFromDailyReportService
{
    private const EQUIPMENT_EXPENSE_COA_CODE = '5103';

    private const LABOR_EXPENSE_COA_CODE = '5102';

    private const MATERIAL_EXPENSE_COA_CODE = '5101';

    private const MATERIAL_INVENTORY_COA_CODE = '1202';

    private const EQUIPMENT_ALLOCATION_COA_CODE = '2191';

    private const ACCRUED_PAYABLE_COA_CODE = '2102';

    public function execute(string $dailyReportId): JournalEntry
    {
        return DB::transaction(function () use ($dailyReportId): JournalEntry {
            $dailyReport = DailyReport::query()
                ->with(['workItems.rapItem.materials', 'equipmentUsages.equipment', 'laborEntries.laborType', 'materialUsages'])
                ->lockForUpdate()
                ->findOrFail($dailyReportId);

            $this->ensureNoDuplicateAutoJournal($dailyReportId);

            $equipmentCost = $this->calculateEquipmentCost($dailyReport);
            $laborCostResult = $this->calculateLaborCost($dailyReport);
            $laborCost = $laborCostResult['amount'];
            $materialCost = $this->calculateMaterialCost($dailyReport);
            $totalCost = bcadd(bcadd($equipmentCost, $laborCost, 2), $materialCost, 2);

            if (bccomp($totalCost, '0.00', 2) <= 0) {
                throw ValidationException::withMessages([
                    'daily_report_id' => ['Unable to create journal because total calculated cost is zero.'],
                ]);
            }

            $equipmentExpenseCoa = $this->findRequiredCoa(self::EQUIPMENT_EXPENSE_COA_CODE, 'Beban Peralatan');
            $laborExpenseCoa = $this->findRequiredCoa(self::LABOR_EXPENSE_COA_CODE, 'Beban Tenaga Kerja');
            $materialExpenseCoa = bccomp($materialCost, '0.00', 2) > 0
              ? $this->findRequiredCoa(self::MATERIAL_EXPENSE_COA_CODE, 'Beban Material')
              : null;
            $materialInventoryCoa = bccomp($materialCost, '0.00', 2) > 0
              ? $this->findRequiredCoa(self::MATERIAL_INVENTORY_COA_CODE, 'Persediaan Material')
              : null;
            $equipmentAllocationCoa = bccomp($equipmentCost, '0.00', 2) > 0
              ? $this->findRequiredCoa(self::EQUIPMENT_ALLOCATION_COA_CODE, 'Alokasi Peralatan')
              : null;
            $accruedPayableCoa = $this->findRequiredCoa(self::ACCRUED_PAYABLE_COA_CODE, 'Hutang / Accrued Cost');

            $journalDate = Carbon::parse((string) $dailyReport->report_date);

            $journalEntry = JournalEntry::query()->create([
                'journal_code' => $this->generateJournalCode($journalDate),
                'journal_date' => $journalDate->toDateString(),
                'description' => sprintf('Auto journal from daily report %s', $dailyReport->getKey()),
                'reference_type' => 'daily_report',
                'reference_id' => $dailyReport->getKey(),
                'source' => 'auto',
                'posted' => false,
                'fiscal_month' => (int) $journalDate->format('m'),
                'fiscal_year' => (int) $journalDate->format('Y'),
            ]);

            $debitTotal = '0.00';
            $creditTotal = '0.00';

            if (bccomp($equipmentCost, '0.00', 2) > 0) {
                $journalEntry->lines()->create([
                    'coa_id' => $equipmentExpenseCoa->getKey(),
                    'dr_amount' => $equipmentCost,
                    'cr_amount' => 0,
                    'project_id' => $dailyReport->project_id,
                    'description' => 'Auto debit equipment cost from daily report',
                ]);

                $debitTotal = bcadd($debitTotal, $equipmentCost, 2);

                $journalEntry->lines()->create([
                    'coa_id' => $equipmentAllocationCoa?->getKey(),
                    'dr_amount' => 0,
                    'cr_amount' => $equipmentCost,
                    'project_id' => $dailyReport->project_id,
                    'description' => 'Auto credit equipment allocation from daily report',
                ]);

                $creditTotal = bcadd($creditTotal, $equipmentCost, 2);
            }

            if (bccomp($laborCost, '0.00', 2) > 0 || $laborCostResult['should_create_legacy_lines']) {
                $journalEntry->lines()->create([
                    'coa_id' => $laborExpenseCoa->getKey(),
                    'dr_amount' => $laborCost,
                    'cr_amount' => 0,
                    'project_id' => $dailyReport->project_id,
                    'description' => 'Auto debit labor cost from daily report',
                ]);

                $debitTotal = bcadd($debitTotal, $laborCost, 2);

                $journalEntry->lines()->create([
                    'coa_id' => $accruedPayableCoa->getKey(),
                    'dr_amount' => 0,
                    'cr_amount' => $laborCost,
                    'project_id' => $dailyReport->project_id,
                    'description' => 'Auto credit accrued labor cost from daily report',
                ]);

                $creditTotal = bcadd($creditTotal, $laborCost, 2);
            }

            if (bccomp($materialCost, '0.00', 2) > 0) {
                $journalEntry->lines()->create([
                    'coa_id' => $materialExpenseCoa?->getKey(),
                    'dr_amount' => $materialCost,
                    'cr_amount' => 0,
                    'project_id' => $dailyReport->project_id,
                    'description' => 'Auto debit material cost from daily report',
                ]);

                $debitTotal = bcadd($debitTotal, $materialCost, 2);

                $journalEntry->lines()->create([
                    'coa_id' => $materialInventoryCoa?->getKey(),
                    'dr_amount' => 0,
                    'cr_amount' => $materialCost,
                    'project_id' => $dailyReport->project_id,
                    'description' => 'Auto credit material inventory from daily report',
                ]);

                $creditTotal = bcadd($creditTotal, $materialCost, 2);
            }

            if (bccomp($debitTotal, $creditTotal, 2) !== 0) {
                throw ValidationException::withMessages([
                    'journal_lines' => ['Total debit must equal total credit.'],
                ]);
            }

            return $journalEntry->load('lines');
        });
    }

    private function ensureNoDuplicateAutoJournal(string $dailyReportId): void
    {
        $alreadyExists = JournalEntry::query()
            ->where('reference_type', 'daily_report')
            ->where('reference_id', $dailyReportId)
            ->where('source', 'auto')
            ->exists();

        if ($alreadyExists) {
            throw ValidationException::withMessages([
                'daily_report_id' => ['Auto journal already exists for this daily report.'],
            ]);
        }
    }

    private function calculateEquipmentCost(DailyReport $dailyReport): string
    {
        $total = '0.00';

        foreach ($dailyReport->equipmentUsages as $usage) {
            $hmUsed = (string) $usage->hm_used;
            $hourlyRate = (string) ($usage->equipment?->hourly_rate ?? '0');
            $lineTotal = bcmul($hmUsed, $hourlyRate, 2);
            $total = bcadd($total, $lineTotal, 2);
        }

        return $total;
    }

    /**
     * @return array{amount: string, should_create_legacy_lines: bool}
     */
    private function calculateLaborCost(DailyReport $dailyReport): array
    {
        if ($dailyReport->laborEntries->isNotEmpty()) {
            $total = '0.00';

            foreach ($dailyReport->laborEntries as $laborEntry) {
                $quantity = (string) $laborEntry->quantity;
                $rawDailyRate = $laborEntry->laborType?->daily_rate;

                if ($rawDailyRate === null || (float) $rawDailyRate <= 0) {
                    throw ValidationException::withMessages([
                        'labor_rate' => [sprintf(
                            'Cannot create auto journal: labor type "%s" has no daily rate configured.',
                            $laborEntry->laborType?->name ?? $laborEntry->labor_type_id
                        )],
                    ]);
                }

                $dailyRate = number_format((float) $rawDailyRate, 2, '.', '');
                $lineTotal = bcmul($quantity, $dailyRate, 2);
                $total = bcadd($total, $lineTotal, 2);
            }

            return [
                'amount' => $total,
                'should_create_legacy_lines' => false,
            ];
        }

        $laborTotalHeadcount = 0;

        foreach ($dailyReport->workItems as $workItem) {
            if (! is_array($workItem->labor_count)) {
                continue;
            }

            foreach ($workItem->labor_count as $count) {
                $laborTotalHeadcount += (int) $count;
            }
        }

        // Backward compatibility: old daily reports can have labor_count in work items
        // without detailed labor entries/rates. Keep journal structure consistent.
        return [
            'amount' => '0.00',
            'should_create_legacy_lines' => $laborTotalHeadcount > 0,
        ];
    }

    private function calculateMaterialCost(DailyReport $dailyReport): string
    {
        if ($dailyReport->materialUsages->isEmpty()) {
            return '0.00';
        }

        $total = '0.00';

        foreach ($dailyReport->materialUsages as $materialUsage) {
            $unitPrice = $this->resolveMaterialUnitPrice($dailyReport, (string) $materialUsage->material_id);
            $lineTotal = bcmul((string) $materialUsage->quantity, $unitPrice, 2);
            $total = bcadd($total, $lineTotal, 2);
        }

        return $total;
    }

    private function resolveMaterialUnitPrice(DailyReport $dailyReport, string $materialId): string
    {
        $rapItemIds = $dailyReport->workItems->pluck('rap_item_id')->filter()->values()->all();

        if ($rapItemIds === []) {
            throw ValidationException::withMessages([
                'material_price' => [sprintf(
                    'Cannot create auto journal: material "%s" has no RAP context. Daily report must have work items linked to RAP.',
                    $materialId
                )],
            ]);
        }

        $unitPrice = RAPMaterial::query()
            ->whereIn('rap_item_id', $rapItemIds)
            ->where('material_id', $materialId)
            ->avg('unit_price');

        if ($unitPrice === null || (float) $unitPrice <= 0) {
            throw ValidationException::withMessages([
                'material_price' => [sprintf(
                    'Cannot create auto journal: material "%s" has no unit price in RAP. Please configure material pricing in RAP.',
                    $materialId
                )],
            ]);
        }

        return number_format((float) $unitPrice, 2, '.', '');
    }

    private function generateJournalCode(Carbon $journalDate): string
    {
        $datePrefix = $journalDate->format('Ymd');
        $latestJournalCodeToday = JournalEntry::query()
            ->whereDate('journal_date', $journalDate->toDateString())
            ->where('journal_code', 'like', sprintf('JE-%s-%%', $datePrefix))
            ->orderByDesc('journal_code')
            ->lockForUpdate()
            ->value('journal_code');

        $lastSequence = 0;

        if (is_string($latestJournalCodeToday) && preg_match('/^JE-\d{8}-(\d{3})$/', $latestJournalCodeToday, $matches) === 1) {
            $lastSequence = (int) $matches[1];
        }

        return sprintf('JE-%s-%03d', $datePrefix, $lastSequence + 1);
    }

    private function findRequiredCoa(string $code, string $name): Coa
    {
        $coa = Coa::query()->where('code', $code)->first();

        if ($coa !== null) {
            return $coa;
        }

        throw ValidationException::withMessages([
            'coa' => [sprintf('Required COA %s (%s) is missing. Seed minimum COA first.', $code, $name)],
        ]);
    }
}
