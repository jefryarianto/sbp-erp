<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\Project;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreProjectRequest;
use Illuminate\Http\JsonResponse;

class ProjectController extends Controller
{
    public function store(StoreProjectRequest $request): JsonResponse
    {
        $project = Project::query()->create($request->validated());

        return response()->json($project->load('creator'), 201);
    }
}
