<?php

namespace App\Http\Controllers\Api;

use App\Domain\RAP\Models\RAPHeader;
use App\Domain\RAP\Models\RAPItem;
use App\Domain\RAP\Services\RAPService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreRAPHeaderRequest;
use App\Http\Requests\Api\StoreRAPItemRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class RAPController extends Controller
{
    public function store(StoreRAPHeaderRequest $request): JsonResponse
    {
        $header = RAPHeader::query()->create([
            ...$request->validated(),
            'version' => $request->validated('version', 1),
            'revision_number' => $request->validated('revision_number', 0),
            'status' => $request->validated('status', 'draft'),
            'total_value' => 0,
        ]);

        return response()->json($this->loadHeader($header), 201);
    }

    public function show(RAPHeader $rapHeader): JsonResponse
    {
        return response()->json($this->loadHeader($rapHeader));
    }

    public function storeItem(StoreRAPItemRequest $request, RAPHeader $rapHeader): JsonResponse
    {
        $item = DB::transaction(function () use ($request, $rapHeader): RAPItem {
            $item = $rapHeader->items()->create([
                'parent_id' => $request->validated('parent_id'),
                'code' => $request->validated('code'),
                'description' => $request->validated('description'),
                'unit' => $request->validated('unit'),
                'volume_planned' => $request->validated('volume_planned'),
                'sort_order' => $request->validated('sort_order', 0),
                'level' => $request->validated('level'),
            ]);

            foreach ($request->validated('materials', []) as $material) {
                $item->materials()->create([
                    ...$material,
                    'total_quantity' => 0,
                    'total_cost' => 0,
                    'waste_factor' => $material['waste_factor'] ?? 0,
                ]);
            }

            foreach ($request->validated('equipment', []) as $equipment) {
                $item->equipment()->create([
                    ...$equipment,
                    'total_hours' => 0,
                    'total_cost' => 0,
                ]);
            }

            foreach ($request->validated('labor', []) as $labor) {
                $item->labor()->create([
                    ...$labor,
                    'total_cost' => 0,
                ]);
            }

            foreach ($request->validated('overheads', []) as $overhead) {
                $item->overheads()->create([
                    ...$overhead,
                    'total_cost' => 0,
                ]);
            }

            return $item;
        });

        return response()->json(
            $item->load(['materials.material', 'equipment.equipmentResource', 'labor.laborType', 'overheads']),
            201,
        );
    }

    public function calculate(RAPHeader $rapHeader, RAPService $rapService): JsonResponse
    {
        $rapService->calculateTotalCost($rapHeader->getKey());

        return response()->json($this->loadHeader($rapHeader->fresh()));
    }

    private function loadHeader(RAPHeader $header): RAPHeader
    {
        return $header->load([
            'project',
            'creator',
            'items.parent',
            'items.children',
            'items.materials.material',
            'items.equipment.equipmentResource',
            'items.labor.laborType',
            'items.overheads',
        ]);
    }
}
