<?php

namespace App\Domain\Procurement\Services;

use App\Domain\Approval\Models\Approval;
use App\Domain\Approval\Models\ApprovalFlow;
use App\Domain\Master\Models\Project;
use App\Domain\Procurement\Models\PurchaseRequisition;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseRequisitionService
{
    public function createDraft(Project $project, array $data, User $actor): PurchaseRequisition
    {
        $this->ensureCanCreateForProject($actor, $project);

        return DB::transaction(function () use ($project, $data, $actor): PurchaseRequisition {
            $requisition = PurchaseRequisition::query()->create([
                'document_number' => $this->generateDocumentNumber(),
                'project_id' => $project->getKey(),
                'requested_by' => $actor->getKey(),
                'status' => 'draft',
                'notes' => Arr::get($data, 'notes'),
            ]);

            $this->syncItems($requisition, Arr::get($data, 'items', []));

            return $this->loadRequisition($requisition);
        });
    }

    public function updateDraft(PurchaseRequisition $requisition, array $data, User $actor): PurchaseRequisition
    {
        $locked = PurchaseRequisition::query()
            ->with('project')
            ->lockForUpdate()
            ->findOrFail($requisition->getKey());

        $this->ensureCanCreateForProject($actor, $locked->project);

        if (! $locked->isDraft()) {
            throw ValidationException::withMessages([
                'status' => ['Only draft purchase requisition can be updated.'],
            ]);
        }

        return DB::transaction(function () use ($locked, $data): PurchaseRequisition {
            $locked->update([
                'notes' => Arr::get($data, 'notes'),
            ]);

            $this->syncItems($locked, Arr::get($data, 'items', []));

            return $this->loadRequisition($locked);
        });
    }

    public function submit(PurchaseRequisition $requisition, User $actor): PurchaseRequisition
    {
        return DB::transaction(function () use ($requisition, $actor): PurchaseRequisition {
            $locked = PurchaseRequisition::query()
                ->with(['project', 'items'])
                ->lockForUpdate()
                ->findOrFail($requisition->getKey());

            $this->ensureCanSubmitForProject($actor, $locked->project);

            if (! $locked->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => ['Only draft purchase requisition can be submitted.'],
                ]);
            }

            if ($locked->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => ['Purchase requisition requires at least one item before submission.'],
                ]);
            }

            $flow = ApprovalFlow::query()
                ->where('module', 'purchase_requisition')
                ->lockForUpdate()
                ->first();

            if ($flow === null) {
                throw ValidationException::withMessages([
                    'approval_flow' => ['Approval flow for module purchase_requisition is not configured.'],
                ]);
            }

            $approval = Approval::query()->firstOrNew([
                'approvable_type' => 'purchase_requisitions',
                'approvable_id' => $locked->getKey(),
            ]);

            $approval->flow_id = $flow->getKey();
            $approval->current_level = 1;
            $approval->status = 'pending';
            $approval->save();

            $locked->update([
                'status' => 'submitted',
                'submitted_at' => now(),
                'approved_at' => null,
                'rejected_at' => null,
            ]);

            return $this->loadRequisition($locked);
        });
    }

    public function approve(PurchaseRequisition $requisition, User $actor, ?string $comments = null): PurchaseRequisition
    {
        return DB::transaction(function () use ($requisition, $actor, $comments): PurchaseRequisition {
            $locked = PurchaseRequisition::query()
                ->with('project')
                ->lockForUpdate()
                ->findOrFail($requisition->getKey());

            $this->ensureCanApproveForProject($actor, $locked->project);

            if ($locked->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'status' => ['Only submitted purchase requisition can be approved.'],
                ]);
            }

            $approval = $this->findPendingApprovalForUpdate($locked);
            $currentLevel = (int) $approval->current_level;
            $lastLevel = $this->resolveLastLevel($approval->flow?->levels ?? []);

            $approval->histories()->create([
                'level' => $currentLevel,
                'approver_user_id' => $actor->getKey(),
                'action' => 'approved',
                'action_at' => now(),
                'comments' => $comments,
            ]);

            if ($lastLevel <= 2 || $currentLevel >= $lastLevel) {
                $approval->update([
                    'status' => 'approved',
                ]);

                $locked->update([
                    'status' => 'approved',
                    'approved_at' => now(),
                ]);

                return $this->loadRequisition($locked);
            }

            $approval->update([
                'current_level' => $currentLevel + 1,
            ]);

            return $this->loadRequisition($locked);
        });
    }

    public function reject(PurchaseRequisition $requisition, User $actor, ?string $comments = null): PurchaseRequisition
    {
        return DB::transaction(function () use ($requisition, $actor, $comments): PurchaseRequisition {
            $locked = PurchaseRequisition::query()
                ->with('project')
                ->lockForUpdate()
                ->findOrFail($requisition->getKey());

            $this->ensureCanRejectForProject($actor, $locked->project);

            if ($locked->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'status' => ['Only submitted purchase requisition can be rejected.'],
                ]);
            }

            $approval = $this->findPendingApprovalForUpdate($locked);

            $approval->histories()->create([
                'level' => (int) $approval->current_level,
                'approver_user_id' => $actor->getKey(),
                'action' => 'rejected',
                'action_at' => now(),
                'comments' => $comments,
            ]);

            $approval->update([
                'status' => 'rejected',
            ]);

            $locked->update([
                'status' => 'rejected',
                'rejected_at' => now(),
            ]);

            return $this->loadRequisition($locked);
        });
    }

    public function loadRequisition(PurchaseRequisition $requisition): PurchaseRequisition
    {
        return $requisition->fresh([
            'project',
            'requester',
            'items.material',
            'approval.flow',
            'approval.histories.approver',
        ]);
    }

    private function syncItems(PurchaseRequisition $requisition, array $items): void
    {
        $normalizedItems = Collection::make($items)
            ->map(function (array $item): array {
                $quantityRequested = (string) Arr::get($item, 'quantity_requested', '0');

                if (bccomp($quantityRequested, '0', 4) <= 0) {
                    throw ValidationException::withMessages([
                        'items' => ['Quantity requested must be greater than zero for every item.'],
                    ]);
                }

                return [
                    'material_id' => Arr::get($item, 'material_id'),
                    'quantity_requested' => $quantityRequested,
                    'notes' => Arr::get($item, 'notes'),
                ];
            });

        if ($normalizedItems->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => ['Purchase requisition requires at least one item.'],
            ]);
        }

        $requisition->items()->delete();

        foreach ($normalizedItems as $item) {
            $requisition->items()->create([
                'material_id' => $item['material_id'],
                'quantity_requested' => $item['quantity_requested'],
                'quantity_ordered' => '0',
                'notes' => $item['notes'],
            ]);
        }
    }

    private function findPendingApprovalForUpdate(PurchaseRequisition $requisition): Approval
    {
        $approval = Approval::query()
            ->with('flow')
            ->where('approvable_type', 'purchase_requisitions')
            ->where('approvable_id', $requisition->getKey())
            ->lockForUpdate()
            ->first();

        if ($approval === null) {
            throw ValidationException::withMessages([
                'approval' => ['Approval record does not exist for this purchase requisition.'],
            ]);
        }

        if (in_array($approval->status, ['approved', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'approval' => ['This purchase requisition has already been finalized.'],
            ]);
        }

        return $approval;
    }

    private function resolveLastLevel(array $levels): int
    {
        $lastLevel = Collection::make($levels)
            ->pluck('level')
            ->filter(fn ($level) => is_numeric($level))
            ->map(fn ($level) => (int) $level)
            ->max();

        return max(1, (int) ($lastLevel ?? 1));
    }

    private function ensureCanCreateForProject(User $actor, Project $project): void
    {
        if (! $actor->can('procurement.requisitions.create') || ! $actor->hasOperationalAccessTo($project)) {
            abort(403, 'Anda tidak memiliki akses untuk membuat purchase requisition pada proyek ini.');
        }
    }

    private function ensureCanSubmitForProject(User $actor, Project $project): void
    {
        if (! $actor->can('procurement.requisitions.submit') || ! $actor->hasOperationalAccessTo($project)) {
            abort(403, 'Anda tidak memiliki akses untuk submit purchase requisition pada proyek ini.');
        }
    }

    private function ensureCanApproveForProject(User $actor, Project $project): void
    {
        if (! $actor->can('procurement.requisitions.approve') || ! $actor->isAssignedToProject($project)) {
            abort(403, 'Anda tidak memiliki akses untuk approve purchase requisition pada proyek ini.');
        }
    }

    private function ensureCanRejectForProject(User $actor, Project $project): void
    {
        if (! $actor->can('procurement.requisitions.reject') || ! $actor->isAssignedToProject($project)) {
            abort(403, 'Anda tidak memiliki akses untuk reject purchase requisition pada proyek ini.');
        }
    }

    private function generateDocumentNumber(): string
    {
        $datePrefix = now()->format('Ymd');

        $latest = PurchaseRequisition::query()
            ->where('document_number', 'like', sprintf('PR-%s-%%', $datePrefix))
            ->orderByDesc('document_number')
            ->lockForUpdate()
            ->value('document_number');

        $lastSequence = 0;

        if (is_string($latest) && preg_match('/^PR-\d{8}-(\d{3})$/', $latest, $matches) === 1) {
            $lastSequence = (int) $matches[1];
        }

        return sprintf('PR-%s-%03d', $datePrefix, $lastSequence + 1);
    }
}
