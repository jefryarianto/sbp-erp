<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\Vendor;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreVendorRequest;
use Illuminate\Http\JsonResponse;

class VendorController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Vendor::query()->orderBy('code')->get(),
        );
    }

    public function store(StoreVendorRequest $request): JsonResponse
    {
        $vendor = Vendor::query()->create([
            ...$request->validated(),
            'is_active' => $request->validated('is_active', true),
        ]);

        return response()->json($vendor, 201);
    }
}
