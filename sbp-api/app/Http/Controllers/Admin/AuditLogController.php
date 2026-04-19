<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Master\Models\ActivityLog;
use App\Domain\Master\Models\Project;
use App\Http\Controllers\Controller;

class AuditLogController extends Controller
{
    /**
     * Display audit log list with filters.
     */
    public function index()
    {
        $query = ActivityLog::query()
            ->whereNotNull('reference_id')
            ->with('user');

        if (request()->has('entity_type') && request('entity_type')) {
            $query->where('module', request('entity_type'));
        }

        if (request()->has('user_id') && request('user_id')) {
            $query->where('user_id', request('user_id'));
        }

        if (request()->has('start_date') && request('start_date')) {
            $query->whereDate('created_at', '>=', request('start_date'));
        }

        if (request()->has('end_date') && request('end_date')) {
            $query->whereDate('created_at', '<=', request('end_date'));
        }

        $auditLogs = $query->orderBy('created_at', 'desc')->paginate(20);

        // Get filter options
        $entityTypes = ActivityLog::query()
            ->whereNotNull('reference_id')
            ->distinct()
            ->pluck('module')
            ->filter()
            ->values();

        return view('admin.audit-logs.index', compact('auditLogs', 'entityTypes'));
    }

    /**
     * Display single audit log detail.
     */
    public function show(ActivityLog $auditLog)
    {
        $auditLog->load('user');

        return view('admin.audit-logs.show', compact('auditLog'));
    }

    /**
     * Display audit history for a specific project.
     */
    public function projectHistory(Project $project)
    {
        $query = ActivityLog::query()
            ->where('module', $project->getMorphClass())
            ->where('reference_id', $project->id)
            ->with('user');

        if (request()->has('start_date') && request('start_date')) {
            $query->whereDate('created_at', '>=', request('start_date'));
        }

        if (request()->has('end_date') && request('end_date')) {
            $query->whereDate('created_at', '<=', request('end_date'));
        }

        $auditLogs = $query->orderBy('created_at', 'desc')->paginate(20);

        return view('admin.audit-logs.index', compact('auditLogs', 'project'));
    }
}
