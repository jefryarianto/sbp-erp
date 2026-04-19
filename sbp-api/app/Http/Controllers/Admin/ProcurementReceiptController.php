<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Inventory\Models\StockMutation;
use App\Domain\Master\Models\Project;
use App\Domain\Master\Models\Vendor;
use App\Domain\Procurement\Models\GoodsReceipt;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProcurementReceiptController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $query = GoodsReceipt::query()
            ->with(['project', 'receiver', 'purchaseOrder.vendor'])
            ->when($request->filled('status'), function ($builder) use ($request): void {
                $builder->where('status', $request->string('status'));
            })
            ->when($request->filled('project_id'), function ($builder) use ($request): void {
                $builder->where('project_id', $request->string('project_id'));
            })
            ->when($request->filled('vendor_id'), function ($builder) use ($request): void {
                $builder->whereHas('purchaseOrder', function ($poQuery) use ($request): void {
                    $poQuery->where('vendor_id', $request->string('vendor_id'));
                });
            })
            ->when($request->filled('date_from'), function ($builder) use ($request): void {
                $builder->whereDate('receipt_date', '>=', $request->date('date_from'));
            })
            ->when($request->filled('date_to'), function ($builder) use ($request): void {
                $builder->whereDate('receipt_date', '<=', $request->date('date_to'));
            })
            ->orderByDesc('created_at');

        if (! $user->hasRole(['super_admin', 'admin'])) {
            $projectIds = $user->assignedProjects()->pluck('projects.id');
            $query->whereIn('project_id', $projectIds);
        }

        return view('admin.procurement.receipts.index', [
            'receipts' => $query->paginate(15)->withQueryString(),
            'projects' => $this->availableProjects($user),
            'vendors' => Vendor::query()->where('is_active', true)->orderBy('name')->get(),
            'statuses' => ['draft', 'received', 'cancelled'],
        ]);
    }

    public function show(Request $request, GoodsReceipt $goodsReceipt): View
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $goodsReceipt->load([
            'project',
            'receiver',
            'purchaseOrder.vendor',
            'purchaseOrder.purchaseRequisition',
            'items.material',
            'items.purchaseOrderItem',
        ]);

        if (! $user->isAssignedToProject($goodsReceipt->project)) {
            abort(403);
        }

        $mutations = StockMutation::query()
            ->with('material')
            ->where('reference_type', 'goods_receipt')
            ->where('reference_id', (string) $goodsReceipt->getKey())
            ->orderByDesc('mutation_date')
            ->get();

        return view('admin.procurement.receipts.show', [
            'receipt' => $goodsReceipt,
            'mutations' => $mutations,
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
