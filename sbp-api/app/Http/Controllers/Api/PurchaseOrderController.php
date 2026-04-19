<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\Project;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Domain\Procurement\Models\PurchaseRequisition;
use App\Domain\Procurement\Services\PurchaseOrderService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CancelPurchaseOrderRequest;
use App\Http\Requests\Api\IssuePurchaseOrderRequest;
use App\Http\Requests\Api\StorePurchaseOrderRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseOrderController extends Controller
{
    public function index(Request $request, Project $project): JsonResponse
    {
        $user = $this->resolveActor($request);

        if (! $user->can('procurement.orders.view') || ! $user->isAssignedToProject($project)) {
            abort(403);
        }

        $orders = PurchaseOrder::query()
            ->with(['vendor', 'orderer', 'items.material', 'purchaseRequisition'])
            ->where('project_id', $project->getKey())
            ->orderByDesc('created_at')
            ->get();

        return response()->json($orders);
    }

    public function store(
        StorePurchaseOrderRequest $request,
        Project $project,
        PurchaseRequisition $purchaseRequisition,
        PurchaseOrderService $service,
    ): JsonResponse {
        $this->ensureRequisitionProjectScope($project, $purchaseRequisition);

        $order = $service->createFromRequisition($purchaseRequisition, $request->validated(), $this->resolveActor($request));

        return response()->json($order, 201);
    }

    public function show(Request $request, Project $project, PurchaseOrder $purchaseOrder): JsonResponse
    {
        $user = $this->resolveActor($request);
        $this->ensureOrderProjectScope($project, $purchaseOrder);

        if (! $user->can('procurement.orders.view') || ! $user->isAssignedToProject($project)) {
            abort(403);
        }

        return response()->json($purchaseOrder->load([
            'project',
            'vendor',
            'orderer',
            'purchaseRequisition',
            'items.material',
            'items.purchaseRequisitionItem',
        ]));
    }

    public function issue(
        IssuePurchaseOrderRequest $request,
        Project $project,
        PurchaseOrder $purchaseOrder,
        PurchaseOrderService $service,
    ): JsonResponse {
        $this->ensureOrderProjectScope($project, $purchaseOrder);

        return response()->json($service->issue($purchaseOrder, $this->resolveActor($request)));
    }

    public function cancel(
        CancelPurchaseOrderRequest $request,
        Project $project,
        PurchaseOrder $purchaseOrder,
        PurchaseOrderService $service,
    ): JsonResponse {
        $this->ensureOrderProjectScope($project, $purchaseOrder);

        return response()->json(
            $service->cancel($purchaseOrder, $this->resolveActor($request), $request->validated('reason'))
        );
    }

    private function resolveActor(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }

    private function ensureRequisitionProjectScope(Project $project, PurchaseRequisition $purchaseRequisition): void
    {
        if ($purchaseRequisition->project_id !== $project->getKey()) {
            abort(404);
        }
    }

    private function ensureOrderProjectScope(Project $project, PurchaseOrder $purchaseOrder): void
    {
        if ($purchaseOrder->project_id !== $project->getKey()) {
            abort(404);
        }
    }
}
