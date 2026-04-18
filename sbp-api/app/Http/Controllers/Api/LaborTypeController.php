<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\LaborType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreLaborTypeRequest;
use Illuminate\Http\JsonResponse;

class LaborTypeController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            LaborType::query()->orderBy('code')->get(),
        );
    }

    public function store(StoreLaborTypeRequest $request): JsonResponse
    {
        $laborType = LaborType::query()->create($request->validated());

        return response()->json($laborType, 201);
    }
}
