<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\EquipmentCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreEquipmentCategoryRequest;
use Illuminate\Http\JsonResponse;

class EquipmentCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            EquipmentCategory::query()->orderBy('name')->get(),
        );
    }

    public function store(StoreEquipmentCategoryRequest $request): JsonResponse
    {
        $category = EquipmentCategory::query()->create($request->validated());

        return response()->json($category, 201);
    }
}
