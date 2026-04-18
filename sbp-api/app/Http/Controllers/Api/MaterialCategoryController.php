<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\MaterialCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreMaterialCategoryRequest;
use Illuminate\Http\JsonResponse;

class MaterialCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            MaterialCategory::query()->orderBy('name')->get(),
        );
    }

    public function store(StoreMaterialCategoryRequest $request): JsonResponse
    {
        $category = MaterialCategory::query()->create($request->validated());

        return response()->json($category, 201);
    }
}
