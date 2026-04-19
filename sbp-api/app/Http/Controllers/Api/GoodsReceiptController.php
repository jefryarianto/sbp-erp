<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\Project;
use App\Domain\Procurement\Models\GoodsReceipt;
use App\Domain\Procurement\Models\PurchaseOrder;
use App\Domain\Procurement\Services\RecordGoodsReceiptService;
use App\Domain\Procurement\Services\UpdateGoodsReceiptService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CreateGoodsReceiptRequest;
use App\Http\Requests\Api\UpdateGoodsReceiptRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controller untuk goods receipt API endpoints.
 */
class GoodsReceiptController extends Controller
{
    public function index(Request $request, Project $project): JsonResponse
    {
        $user = $this->resolveActor($request);

        if (! $user->can('procurement.receipts.view') || ! $user->isAssignedToProject($project)) {
            abort(403);
        }

        $receipts = GoodsReceipt::query()
            ->with(['purchaseOrder', 'receiver', 'items.material', 'items.purchaseOrderItem'])
            ->where('project_id', $project->getKey())
            ->orderByDesc('created_at')
            ->get();

        return response()->json($receipts);
    }

    public function store(
        CreateGoodsReceiptRequest $request,
        Project $project,
        PurchaseOrder $purchaseOrder,
        RecordGoodsReceiptService $service,
    ): JsonResponse {
        $this->ensureOrderProjectScope($project, $purchaseOrder);

        $receipt = $service->create($purchaseOrder, $request->validated(), $this->resolveActor($request));

        return response()->json($receipt, 201);
    }

    public function show(Request $request, Project $project, GoodsReceipt $goodsReceipt): JsonResponse
    {
        $user = $this->resolveActor($request);
        $this->ensureReceiptProjectScope($project, $goodsReceipt);

        if (! $user->can('procurement.receipts.view') || ! $user->isAssignedToProject($project)) {
            abort(403);
        }

        return response()->json($goodsReceipt->load([
            'purchaseOrder',
            'purchaseOrder.vendor',
            'receiver',
            'project',
            'items.purchaseOrderItem',
            'items.purchaseOrderItem.purchaseRequisitionItem',
            'items.material',
        ]));
    }

    public function receive(
        Request $request,
        Project $project,
        GoodsReceipt $goodsReceipt,
        UpdateGoodsReceiptService $service,
    ): JsonResponse {
        $this->ensureReceiptProjectScope($project, $goodsReceipt);

        $user = $this->resolveActor($request);

        if (! $user->can('procurement.receipts.receive')) {
            abort(403, 'Anda tidak memiliki akses untuk menerima barang.');
        }

        $updatedReceipt = $service->applyReceiptWithRollback($goodsReceipt, $user->getKey());

        return response()->json($updatedReceipt);
    }

    public function update(
        UpdateGoodsReceiptRequest $request,
        Project $project,
        GoodsReceipt $goodsReceipt,
        UpdateGoodsReceiptService $service,
    ): JsonResponse {
        $this->ensureReceiptProjectScope($project, $goodsReceipt);
        $user = $this->resolveActor($request);

        if (! $user->can('procurement.receipts.create') || ! $user->hasOperationalAccessTo($project)) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah goods receipt.');
        }

        return response()->json($service->updateReceipt($goodsReceipt, $request->validated()));
    }

    public function cancel(
        Request $request,
        Project $project,
        GoodsReceipt $goodsReceipt,
        UpdateGoodsReceiptService $service,
    ): JsonResponse {
        $this->ensureReceiptProjectScope($project, $goodsReceipt);
        $user = $this->resolveActor($request);

        if (! $user->can('procurement.receipts.cancel') || ! $user->hasOperationalAccessTo($project)) {
            abort(403, 'Anda tidak memiliki akses untuk membatalkan goods receipt.');
        }

        $reason = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ])['reason'];

        return response()->json($service->cancelReceipt($goodsReceipt, $reason));
    }

    private function resolveActor(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }

    private function ensureOrderProjectScope(Project $project, PurchaseOrder $purchaseOrder): void
    {
        if ($purchaseOrder->project_id !== $project->getKey()) {
            abort(404);
        }
    }

    private function ensureReceiptProjectScope(Project $project, GoodsReceipt $goodsReceipt): void
    {
        if ($goodsReceipt->project_id !== $project->getKey()) {
            abort(404);
        }
    }
}
