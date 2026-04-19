<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\Equipment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreEquipmentRequest;
use Illuminate\Http\JsonResponse;

class EquipmentController extends Controller
{
    public function index(): JsonResponse
    {
        $equipment = Equipment::query()
            ->with('category')
            ->orderBy('code')
            ->get();

        return response()->json($equipment);
    }

    public function store(StoreEquipmentRequest $request): JsonResponse
    {
        $equipment = Equipment::query()->create([
            ...$request->validated(),
            'ownership' => $request->validated('ownership', 'own'),
        ]);

        return response()->json(
            $equipment->load('category'),
            201,
        );
    }
}
