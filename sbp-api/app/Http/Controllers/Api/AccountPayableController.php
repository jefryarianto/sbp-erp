<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\Project;
use App\Domain\Master\Models\Vendor;
use App\Domain\Procurement\Models\AccountPayable;
use App\Domain\Procurement\Services\AccountPayablePaymentService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CreateAccountPayablePaymentRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class AccountPayableController extends Controller
{
    protected AccountPayablePaymentService $paymentService;

    public function __construct(AccountPayablePaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * List account payables with filters.
     *
     * @GET /api/account-payables
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $project = $request->get('project');
        $user = $request->user();

        $query = AccountPayable::query()
            ->with(['vendor', 'project', 'purchaseInvoice'])
            ->when($project instanceof Project, fn ($q) => $q->where('project_id', $project->getKey()))
            ->when($request->filled('vendor_id'), fn ($q) => $q->where('vendor_id', $request->string('vendor_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->boolean('outstanding'), fn ($q) => $q->scopeOutstanding())
            ->orderByDesc('created_at');

        return JsonResource::collection($query->paginate($request->integer('per_page', 20)));
    }

    /**
     * Get account payable detail.
     *
     * @GET /api/account-payables/{accountPayable}
     */
    public function show(Request $request, AccountPayable $accountPayable): JsonResource
    {
        $accountPayable->load([
            'vendor',
            'project',
            'purchaseInvoice',
            'ledgerMovements' => fn ($query) => $query->orderByDesc('created_at'),
            'payments' => fn ($query) => $query->orderByDesc('payment_date'),
        ]);

        return JsonResource::make($accountPayable);
    }

    /**
     * List payments for an account payable.
     *
     * @GET /api/account-payables/{accountPayable}/payments
     */
    public function payments(Request $request, AccountPayable $accountPayable): AnonymousResourceCollection
    {
        $payments = $accountPayable->payments()
            ->with('creator')
            ->orderByDesc('payment_date')
            ->paginate($request->integer('per_page', 20));

        return JsonResource::collection($payments);
    }

    /**
     * Record a payment for an account payable.
     *
     * @POST /api/account-payables/{accountPayable}/payments
     */
    public function storePayment(
        Request $request,
        AccountPayable $accountPayable,
        CreateAccountPayablePaymentRequest $paymentRequest
    ): JsonResource {
        // Validate AP is not void or already paid
        if ($accountPayable->status === AccountPayable::STATUS_VOID) {
            return JsonResource::make([
                'message' => 'Cannot record payment on a voided account payable.',
            ])->response()->setStatusCode(422);
        }

        if ($accountPayable->status === AccountPayable::STATUS_PAID) {
            return JsonResource::make([
                'message' => 'Account payable is already fully paid.',
            ])->response()->setStatusCode(422);
        }

        // Merge account_payable_id from route if not in request
        $data = $paymentRequest->validated();
        if (empty($data['account_payable_id'])) {
            $data['account_payable_id'] = $accountPayable->getKey();
        }

        // Record the payment
        $payment = $this->paymentService->recordPayment(
            $accountPayable,
            $data,
            $request->user()
        );

        return JsonResource::make($payment->load(['creator', 'accountPayable']))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Void an account payable.
     *
     * @POST /api/account-payables/{accountPayable}/void
     */
    public function void(Request $request, AccountPayable $accountPayable): JsonResource
    {
        $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        // Validate AP is not already void
        if ($accountPayable->status === AccountPayable::STATUS_VOID) {
            return JsonResource::make([
                'message' => 'Account payable is already voided.',
            ])->response()->setStatusCode(422);
        }

        // Void the account payable
        $voidedAp = $this->paymentService->voidAccountPayable(
            $accountPayable,
            $request->user(),
            $request->input('reason')
        );

        return JsonResource::make($voidedAp->fresh(['vendor', 'project', 'purchaseInvoice']));
    }
}