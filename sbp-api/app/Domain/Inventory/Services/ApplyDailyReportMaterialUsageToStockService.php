<?php

namespace App\Domain\Inventory\Services;

use App\Domain\DailyReport\Models\DailyReport;
use App\Domain\Inventory\Models\Stock;
use App\Domain\Inventory\Models\StockMutation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplyDailyReportMaterialUsageToStockService
{
    public function execute(string $dailyReportId, ?string $actorUserId = null): void
    {
        DB::transaction(function () use ($dailyReportId, $actorUserId): void {
            $dailyReport = DailyReport::query()
                ->with(['project', 'materialUsages.material'])
                ->lockForUpdate()
                ->findOrFail($dailyReportId);

            $this->ensureNoDuplicateStockApplication($dailyReportId);

            foreach ($dailyReport->materialUsages as $materialUsage) {
                $stock = Stock::query()
                    ->where('location_type', 'project')
                    ->where('location_id', (string) $dailyReport->project_id)
                    ->where('material_id', (string) $materialUsage->material_id)
                    ->lockForUpdate()
                    ->first();

                if ($stock === null) {
                    throw ValidationException::withMessages([
                        'stock' => [sprintf('Stock for material %s is not found in this project.', $materialUsage->material_id)],
                    ]);
                }

                if (bccomp((string) $stock->quantity, (string) $materialUsage->quantity, 4) < 0) {
                    throw ValidationException::withMessages([
                        'stock' => [sprintf('Insufficient stock for material %s.', $materialUsage->material_id)],
                    ]);
                }

                $newQuantity = bcsub((string) $stock->quantity, (string) $materialUsage->quantity, 4);

                $stock->update([
                    'quantity' => $newQuantity,
                ]);

                StockMutation::query()->create([
                    'mutation_code' => $this->generateMutationCode(),
                    'mutation_date' => Carbon::now(),
                    'source_type' => 'project',
                    'destination_type' => 'usage',
                    'material_id' => $materialUsage->material_id,
                    'quantity' => bcmul((string) $materialUsage->quantity, '-1', 4),
                    'reference_type' => 'daily_report',
                    'reference_id' => $dailyReportId,
                    'unit_cost' => $stock->unit_cost_avg,
                    'created_by' => $actorUserId ?? $dailyReport->created_by,
                ]);
            }
        });
    }

    private function ensureNoDuplicateStockApplication(string $dailyReportId): void
    {
        $alreadyApplied = StockMutation::query()
            ->where('reference_type', 'daily_report')
            ->where('reference_id', $dailyReportId)
            ->where('destination_type', 'usage')
            ->exists();

        if ($alreadyApplied) {
            throw ValidationException::withMessages([
                'daily_report_id' => ['Stock mutation already applied for this daily report.'],
            ]);
        }
    }

    private function generateMutationCode(): string
    {
        $datePrefix = now()->format('Ymd');

        $latestCode = StockMutation::query()
            ->whereDate('mutation_date', now()->toDateString())
            ->where('mutation_code', 'like', sprintf('SM-%s-%%', $datePrefix))
            ->orderByDesc('mutation_code')
            ->lockForUpdate()
            ->value('mutation_code');

        $lastSequence = 0;

        if (is_string($latestCode) && preg_match('/^SM-\d{8}-(\d{3})$/', $latestCode, $matches) === 1) {
            $lastSequence = (int) $matches[1];
        }

        return sprintf('SM-%s-%03d', $datePrefix, $lastSequence + 1);
    }
}
