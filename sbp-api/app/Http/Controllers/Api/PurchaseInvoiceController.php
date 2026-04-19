<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\Project;
use App\Domain\Procurement\Models\PurchaseInvoice;
use App\Domain\Procurement\Services\PurchaseInvoiceService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ApprovePurchaseInvoiceMismatchRequest;
use App\Http\Requests\Api\PostPurchaseInvoiceRequest;
use App\Http\Requests\Api\StorePurchaseInvoiceRequest;
use App\Http\Requests\Api\UpdatePurchaseInvoiceRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseInvoiceController extends Controller
{
    public function index(Request $request, Project $project): JsonResponse
    {
        $user = $this->resolveActor($request);

        if (! $user->can('procurement.invoices.view') || ! $user->isAssignedToProject($project)) {
            abort(403);
        }

        $query = PurchaseInvoice::query()
            ->with(['vendor', 'purchaseOrder', 'creator', 'poster'])
            ->where('project_id', $project->getKey())
            ->orderByDesc('created_at');

        if (is_string($request->query('status')) && $request->query('status') !== '') {
            $query->where('status', $request->query('status'));
        }

        if (is_string($request->query('vendor_id')) && $request->query('vendor_id') !== '') {
            $query->where('vendor_id', $request->query('vendor_id'));
        }

        if (is_string($request->query('date_from')) && $request->query('date_from') !== '') {
            $query->whereDate('invoice_date', '>=', $request->query('date_from'));
        }

        if (is_string($request->query('date_to')) && $request->query('date_to') !== '') {
            $query->whereDate('invoice_date', '<=', $request->query('date_to'));
        }

        return response()->json($query->get());
    }

    public function store(
        StorePurchaseInvoiceRequest $request,
        Project $project,
        PurchaseInvoiceService $service,
    ): JsonResponse {
        $invoice = $service->createDraft($project, $request->validated(), $this->resolveActor($request));

        return response()->json($invoice, 201);
    }

    public function show(Request $request, Project $project, PurchaseInvoice $purchaseInvoice): JsonResponse
    {
        $user = $this->resolveActor($request);
        $this->ensureProjectScope($project, $purchaseInvoice);

        if (! $user->can('procurement.invoices.view') || ! $user->isAssignedToProject($project)) {
            abort(403);
        }

        return response()->json($purchaseInvoice->load([
            'project',
            'vendor',
            'purchaseOrder',
            'creator',
            'poster',
            'items.material',
            'items.purchaseOrderItem',
            'items.goodsReceiptItem.goodsReceipt',
            'matchResults' => fn ($query) => $query->latest('evaluated_at')->latest('created_at'),
        ]));
    }

    public function update(
        UpdatePurchaseInvoiceRequest $request,
        Project $project,
        PurchaseInvoice $purchaseInvoice,
        PurchaseInvoiceService $service,
    ): JsonResponse {
        $this->ensureProjectScope($project, $purchaseInvoice);

        return response()->json(
            $service->updateDraft($purchaseInvoice, $request->validated(), $this->resolveActor($request))
        );
    }

    public function post(
        PostPurchaseInvoiceRequest $request,
        Project $project,
        PurchaseInvoice $purchaseInvoice,
        PurchaseInvoiceService $service,
    ): JsonResponse {
        $this->ensureProjectScope($project, $purchaseInvoice);

        return response()->json($service->post($purchaseInvoice, $this->resolveActor($request)));
    }

    public function approveMismatch(
        ApprovePurchaseInvoiceMismatchRequest $request,
        Project $project,
        PurchaseInvoice $purchaseInvoice,
        PurchaseInvoiceService $service,
    ): JsonResponse {
        $this->ensureProjectScope($project, $purchaseInvoice);

        return response()->json(
            $service->approveMismatch(
                $purchaseInvoice,
                (string) $request->validated('reason'),
                $this->resolveActor($request),
            )
        );
    }

    public function rejectMismatch(
        ApprovePurchaseInvoiceMismatchRequest $request,
        Project $project,
        PurchaseInvoice $purchaseInvoice,
        PurchaseInvoiceService $service,
    ): JsonResponse {
        $this->ensureProjectScope($project, $purchaseInvoice);

        return response()->json(
            $service->rejectMismatch(
                $purchaseInvoice,
                (string) $request->validated('reason'),
                $this->resolveActor($request),
            )
        );
    }

    public function matchingHistory(Request $request, Project $project, PurchaseInvoice $purchaseInvoice): JsonResponse
    {
        $user = $this->resolveActor($request);
        $this->ensureProjectScope($project, $purchaseInvoice);

        if (! $user->can('procurement.invoices.view') || ! $user->isAssignedToProject($project)) {
            abort(403);
        }

        $history = $purchaseInvoice->matchResults()
            ->with(['purchaseInvoiceItem', 'evaluator'])
            ->orderByDesc('evaluated_at')
            ->orderByDesc('created_at')
            ->get();

        return response()->json($history);
    }

    private function resolveActor(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }

    private function ensureProjectScope(Project $project, PurchaseInvoice $purchaseInvoice): void
    {
        if ((string) $purchaseInvoice->project_id !== (string) $project->getKey()) {
            abort(404);
        }
    }
}
