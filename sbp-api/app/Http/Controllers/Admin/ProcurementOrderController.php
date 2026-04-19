<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Master\Models\Project;
use App\Domain\Master\Models\Vendor;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProcurementOrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $query = PurchaseOrder::query()
            ->with(['project', 'vendor', 'orderer', 'purchaseRequisition'])
            ->when($request->filled('status'), function ($builder) use ($request): void {
                $builder->where('status', $request->string('status'));
            })
            ->when($request->filled('project_id'), function ($builder) use ($request): void {
                $builder->where('project_id', $request->string('project_id'));
            })
            ->when($request->filled('vendor_id'), function ($builder) use ($request): void {
                $builder->where('vendor_id', $request->string('vendor_id'));
            })
            ->when($request->filled('date_from'), function ($builder) use ($request): void {
                $builder->whereDate('order_date', '>=', $request->date('date_from'));
            })
            ->when($request->filled('date_to'), function ($builder) use ($request): void {
                $builder->whereDate('order_date', '<=', $request->date('date_to'));
            })
            ->orderByDesc('created_at');

        if (! $user->hasRole(['super_admin', 'admin'])) {
            $projectIds = $user->assignedProjects()->pluck('projects.id');
            $query->whereIn('project_id', $projectIds);
        }

        return view('admin.procurement.orders.index', [
            'orders' => $query->paginate(15)->withQueryString(),
            'projects' => $this->availableProjects($user),
            'vendors' => Vendor::query()->where('is_active', true)->orderBy('name')->get(),
            'statuses' => ['draft', 'issued', 'partially_received', 'received', 'cancelled'],
        ]);
    }

    public function show(Request $request, PurchaseOrder $purchaseOrder): View
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $purchaseOrder->load([
            'project',
            'vendor',
            'orderer',
            'purchaseRequisition',
            'items.material',
            'items.purchaseRequisitionItem',
            'goodsReceipts.receiver',
        ]);

        if (! $user->isAssignedToProject($purchaseOrder->project)) {
            abort(403);
        }

        return view('admin.procurement.orders.show', [
            'order' => $purchaseOrder,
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
