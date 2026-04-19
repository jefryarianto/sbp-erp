<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\Project;
use App\Domain\Procurement\Models\PurchaseRequisition;
use App\Domain\Procurement\Services\PurchaseRequisitionService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ProcessPurchaseRequisitionApprovalRequest;
use App\Http\Requests\Api\StorePurchaseRequisitionRequest;
use App\Http\Requests\Api\SubmitPurchaseRequisitionRequest;
use App\Http\Requests\Api\UpdatePurchaseRequisitionRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseRequisitionController extends Controller
{
    public function index(Request $request, Project $project): JsonResponse
    {
        $user = $this->resolveActor($request);

        if (! $user->can('procurement.requisitions.view') || ! $user->isAssignedToProject($project)) {
            abort(403);
        }

        $requisitions = PurchaseRequisition::query()
            ->with(['requester', 'items.material', 'approval'])
            ->where('project_id', $project->getKey())
            ->orderByDesc('created_at')
            ->get();

        return response()->json($requisitions);
    }

    public function store(
        StorePurchaseRequisitionRequest $request,
        Project $project,
        PurchaseRequisitionService $service,
    ): JsonResponse {
        $requisition = $service->createDraft($project, $request->validated(), $this->resolveActor($request));

        return response()->json($requisition, 201);
    }

    public function show(Request $request, Project $project, PurchaseRequisition $purchaseRequisition): JsonResponse
    {
        $user = $this->resolveActor($request);
        $this->ensureProjectScope($project, $purchaseRequisition);

        if (! $user->can('procurement.requisitions.view') || ! $user->isAssignedToProject($project)) {
            abort(403);
        }

        return response()->json($purchaseRequisition->load([
            'project',
            'requester',
            'items.material',
            'approval.flow',
            'approval.histories.approver',
        ]));
    }

    public function update(
        UpdatePurchaseRequisitionRequest $request,
        Project $project,
        PurchaseRequisition $purchaseRequisition,
        PurchaseRequisitionService $service,
    ): JsonResponse {
        $this->ensureProjectScope($project, $purchaseRequisition);

        return response()->json(
            $service->updateDraft($purchaseRequisition, $request->validated(), $this->resolveActor($request))
        );
    }

    public function submit(
        SubmitPurchaseRequisitionRequest $request,
        Project $project,
        PurchaseRequisition $purchaseRequisition,
        PurchaseRequisitionService $service,
    ): JsonResponse {
        $this->ensureProjectScope($project, $purchaseRequisition);

        return response()->json($service->submit($purchaseRequisition, $this->resolveActor($request)));
    }

    public function approve(
        ProcessPurchaseRequisitionApprovalRequest $request,
        Project $project,
        PurchaseRequisition $purchaseRequisition,
        PurchaseRequisitionService $service,
    ): JsonResponse {
        $this->ensureProjectScope($project, $purchaseRequisition);

        return response()->json(
            $service->approve($purchaseRequisition, $this->resolveActor($request), $request->validated('comments'))
        );
    }

    public function reject(
        ProcessPurchaseRequisitionApprovalRequest $request,
        Project $project,
        PurchaseRequisition $purchaseRequisition,
        PurchaseRequisitionService $service,
    ): JsonResponse {
        $this->ensureProjectScope($project, $purchaseRequisition);

        return response()->json(
            $service->reject($purchaseRequisition, $this->resolveActor($request), $request->validated('comments'))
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

    private function ensureProjectScope(Project $project, PurchaseRequisition $purchaseRequisition): void
    {
        if ($purchaseRequisition->project_id !== $project->getKey()) {
            abort(404);
        }
    }
}
