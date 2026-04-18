<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\ActivityLog;
use App\Domain\Master\Models\Project;
use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;

class AuditLogController extends Controller
{
    /**
     * Get audit log history with filters.
     */
    public function index(): AnonymousResourceCollection
    {
        $query = ActivityLog::query()
            ->whereNotNull('reference_id')
            ->with('user');

        // Filter by entity type
        if (request()->has('entity_type')) {
            $query->where('module', request('entity_type'));
        }

        // Filter by user
        if (request()->has('user_id')) {
            $query->where('user_id', request('user_id'));
        }

        // Filter by date range
        if (request()->has('start_date')) {
            $query->whereDate('created_at', '>=', request('start_date'));
        }

        if (request()->has('end_date')) {
            $query->whereDate('created_at', '<=', request('end_date'));
        }

        $perPage = request('per_page', 20);

        return AuditLogResource::collection(
            $query->orderBy('created_at', 'desc')
                ->paginate($perPage)
        );
    }

    /**
     * Get single audit log with full old/new values.
     */
    public function show(ActivityLog $auditLog): AuditLogResource
    {
        return new AuditLogResource($auditLog->load('user'));
    }

    /**
     * Get audit history for a specific project.
     */
    public function projectHistory(Project $project): AnonymousResourceCollection
    {
        $query = ActivityLog::query()
            ->where('module', $project->getMorphClass())
            ->where('reference_id', $project->id)
            ->with('user');

        // Filter by date range
        if (request()->has('start_date')) {
            $query->whereDate('created_at', '>=', request('start_date'));
        }

        if (request()->has('end_date')) {
            $query->whereDate('created_at', '<=', request('end_date'));
        }

        $perPage = request('per_page', 20);

        return AuditLogResource::collection(
            $query->orderBy('created_at', 'desc')
                ->paginate($perPage)
        );
    }
}