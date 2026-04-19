<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Master\Models\Project;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function __construct(
        private ActivityLogService $activityLogService,
    ) {
        $this->authorizeResource(Project::class, 'project');
    }

    public function index(Request $request)
    {
        $query = Project::with(['creator', 'users']);

        // Search by name
        if ($search = $request->input('search')) {
            $query->where('name', 'like', "%{$search}%");
        }

        // Filter by status
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Filter by risk level
        if ($riskLevel = $request->input('risk_level')) {
            $query->where('current_risk_level', $riskLevel);
        }

        $projects = $query->latest()->paginate(10)->withQueryString();

        return view('admin.projects.index', compact('projects'));
    }

    public function create()
    {
        return view('admin.projects.create');
    }

    public function store(StoreProjectRequest $request)
    {
        $validated = $request->validated();
        $validated['created_by'] = auth()->id();
        $validated['status'] = 'planning';

        $project = Project::create($validated);

        $this->activityLogService->logCreate(
            module: 'project',
            referenceId: (string) $project->getKey(),
            description: "Proyek \"{$project->name}\" berhasil dibuat."
        );

        return redirect()->route('admin.projects.index')
            ->with('success', 'Proyek berhasil dibuat.');
    }

    public function show(Project $project)
    {
        $project->load(['creator', 'dailyReports']);

        return view('admin.projects.show', compact('project'));
    }

    public function edit(Project $project)
    {
        return view('admin.projects.edit', compact('project'));
    }

    public function update(UpdateProjectRequest $request, Project $project)
    {
        $validated = $request->validated();
        $project->update($validated);

        $this->activityLogService->logUpdate(
            module: 'project',
            referenceId: (string) $project->getKey(),
            description: "Proyek \"{$project->name}\" berhasil diperbarui."
        );

        return redirect()->route('admin.projects.index')
            ->with('success', 'Proyek berhasil diperbarui.');
    }

    public function destroy(Project $project)
    {
        $projectName = $project->name;
        $projectId = (string) $project->getKey();

        $project->delete();

        $this->activityLogService->logDelete(
            module: 'project',
            referenceId: $projectId,
            description: "Proyek \"{$projectName}\" berhasil dihapus."
        );

        return redirect()->route('admin.projects.index')
            ->with('success', 'Proyek berhasil dihapus.');
    }

    public function approvals()
    {
        return view('admin.approvals.index');
    }

    public function dailyReports(Project $project)
    {
        $project->load(['dailyReports']);

        return view('admin.projects.daily-reports.index', compact('project'));
    }
}
