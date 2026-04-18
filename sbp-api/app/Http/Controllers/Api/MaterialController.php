<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\Material;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreMaterialRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MaterialController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $materials = Material::query()
            ->with('category')
            ->when(
                $request->boolean('active_only'),
                fn ($query) => $query->where('is_active', true)
            )
            ->orderBy('code')
            ->get();

        return response()->json($materials);
    }

    public function store(StoreMaterialRequest $request): JsonResponse
    {
        $material = Material::query()->create([
            ...$request->validated(),
            'cost_method' => $request->validated('cost_method', 'fifo'),
            'is_active' => $request->validated('is_active', true),
        ]);

        return response()->json(
            $material->load('category'),
            201,
        );
    }
}
