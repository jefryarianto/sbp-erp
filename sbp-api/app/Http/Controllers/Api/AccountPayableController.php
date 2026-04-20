<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\Project;
use App\Domain\Master\Models\Vendor;
use App\Domain\Procurement\Models\AccountPayable;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class AccountPayableController extends Controller
{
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
}