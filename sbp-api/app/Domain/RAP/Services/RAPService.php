<?php

namespace App\Domain\RAP\Services;

use App\Domain\RAP\Models\RAPHeader;
use App\Domain\RAP\Models\RAPItem;
use App\Domain\RAP\Models\RAPOverhead;
use Illuminate\Support\Facades\DB;

class RAPService
{
    public function calculateTotalCost(string $rapHeaderId): string
    {
        return DB::transaction(function () use ($rapHeaderId): string {
            $header = RAPHeader::query()
                ->with([
                    'items.materials',
                    'items.equipment',
                    'items.labor',
                    'items.overheads',
                ])
                ->lockForUpdate()
                ->findOrFail($rapHeaderId);

            $totalCost = '0.00';

            foreach ($header->items as $item) {
                $itemTotals = $this->calculateItemCosts($item);
                $totalCost = bcadd($totalCost, $itemTotals['grand_total'], 2);
            }

            $header->forceFill(['total_value' => $totalCost])->save();

            return $totalCost;
        });
    }

    /**
     * @return array{material_total:string,equipment_total:string,labor_total:string,overhead_total:string,grand_total:string}
     */
    private function calculateItemCosts(RAPItem $item): array
    {
        $volume = (string) $item->volume_planned;
        $materialTotal = '0.00';
        $equipmentTotal = '0.00';
        $laborTotal = '0.00';
        $overheadTotal = '0.00';

        foreach ($item->materials as $material) {
            $baseQuantity = bcmul($volume, (string) $material->quantity_per_unit, 6);
            $wasteMultiplier = bcdiv(
                bcadd('100', (string) $material->waste_factor, 2),
                '100',
                6,
            );
            $totalQuantity = bcmul($baseQuantity, $wasteMultiplier, 6);
            $totalCost = bcmul($totalQuantity, (string) $material->unit_price, 2);

            $material->forceFill([
                'total_quantity' => $totalQuantity,
                'total_cost' => $totalCost,
            ])->save();

            $materialTotal = bcadd($materialTotal, $totalCost, 2);
        }

        foreach ($item->equipment as $equipment) {
            $totalHours = bcmul($volume, (string) $equipment->hours_per_unit, 4);
            $totalCost = bcmul($totalHours, (string) $equipment->hourly_rate, 2);

            $equipment->forceFill([
                'total_hours' => $totalHours,
                'total_cost' => $totalCost,
            ])->save();

            $equipmentTotal = bcadd($equipmentTotal, $totalCost, 2);
        }

        foreach ($item->labor as $labor) {
            $totalCost = bcmul($volume, (string) $labor->rate_per_unit, 2);

            $labor->forceFill([
                'total_cost' => $totalCost,
            ])->save();

            $laborTotal = bcadd($laborTotal, $totalCost, 2);
        }

        foreach ($item->overheads as $overhead) {
            $baseAmount = match ($overhead->apply_to) {
                'material' => $materialTotal,
                'equipment' => $equipmentTotal,
                'labor' => $laborTotal,
                'subtotal' => bcadd(bcadd($materialTotal, $equipmentTotal, 2), $laborTotal, 2),
            };

            $totalCost = $overhead->type === 'percentage'
                ? bcmul($baseAmount, bcdiv((string) $overhead->value, '100', 6), 2)
                : number_format((float) $overhead->value, 2, '.', '');

            $overhead->forceFill([
                'total_cost' => $totalCost,
            ])->save();

            $overheadTotal = bcadd($overheadTotal, $totalCost, 2);
        }

        $grandTotal = bcadd(
            bcadd($materialTotal, $equipmentTotal, 2),
            bcadd($laborTotal, $overheadTotal, 2),
            2,
        );

        return [
            'material_total' => $materialTotal,
            'equipment_total' => $equipmentTotal,
            'labor_total' => $laborTotal,
            'overhead_total' => $overheadTotal,
            'grand_total' => $grandTotal,
        ];
    }
}
