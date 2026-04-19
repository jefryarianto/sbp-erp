<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Master\Models\Project;
use App\Domain\Procurement\Models\PurchaseRequisition;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProcurementRequisitionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $query = PurchaseRequisition::query()
            ->with(['project', 'requester'])
            ->when($request->filled('status'), function ($builder) use ($request): void {
                $builder->where('status', $request->string('status'));
            })
            ->when($request->filled('project_id'), function ($builder) use ($request): void {
                $builder->where('project_id', $request->string('project_id'));
            })
            ->when($request->filled('date_from'), function ($builder) use ($request): void {
                $builder->whereDate('created_at', '>=', $request->date('date_from'));
            })
            ->when($request->filled('date_to'), function ($builder) use ($request): void {
                $builder->whereDate('created_at', '<=', $request->date('date_to'));
            })
            ->orderByDesc('created_at');

        if (! $user->hasRole(['super_admin', 'admin'])) {
            $projectIds = $user->assignedProjects()->pluck('projects.id');
            $query->whereIn('project_id', $projectIds);
        }

        $requisitions = $query->paginate(15)->withQueryString();
        $projects = $this->availableProjects($user);

        return view('admin.procurement.requisitions.index', [
            'requisitions' => $requisitions,
            'projects' => $projects,
            'statuses' => ['draft', 'submitted', 'approved', 'rejected', 'converted'],
        ]);
    }

    public function show(Request $request, PurchaseRequisition $purchaseRequisition): View
    {
        $user = $request->user();
        abort_if($user === null, 401);

        if (! $user->isAssignedToProject($purchaseRequisition->project)) {
            abort(403);
        }

        $purchaseRequisition->load([
            'project',
            'requester',
            'items.material',
            'purchaseOrders.vendor',
            'purchaseOrders.goodsReceipts',
        ]);

        return view('admin.procurement.requisitions.show', [
            'requisition' => $purchaseRequisition,
        ]);
    }

    private function availableProjects($user)
    {
        if ($user->hasRole(['super_admin', 'admin'])) {
            return Project::query()->orderBy('name')->get();
        }

        return $user->assignedProjects()->orderBy('projects.name')->get();
    }
}
