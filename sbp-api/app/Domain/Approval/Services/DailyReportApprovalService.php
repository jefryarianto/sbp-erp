<?php

namespace App\Domain\Approval\Services;

use App\Domain\Approval\Models\Approval;
use App\Domain\Approval\Models\ApprovalFlow;
use App\Domain\DailyReport\Models\DailyReport;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DailyReportApprovalService
{
    public function initializeOnSubmit(DailyReport $dailyReport): Approval
    {
        return DB::transaction(function () use ($dailyReport): Approval {
            $lockedDailyReport = DailyReport::query()->lockForUpdate()->findOrFail($dailyReport->getKey());

            if ($lockedDailyReport->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => ['Only draft report can be submitted.'],
                ]);
            }

            $flow = ApprovalFlow::query()
                ->where('module', 'daily_report')
                ->lockForUpdate()
                ->first();

            if ($flow === null) {
                throw ValidationException::withMessages([
                    'approval_flow' => ['Approval flow for module daily_report is not configured.'],
                ]);
            }

            $approval = Approval::query()->firstOrNew([
                'approvable_type' => 'daily_reports',
                'approvable_id' => $lockedDailyReport->getKey(),
            ]);

            $approval->flow_id = $flow->getKey();
            $approval->current_level = 1;
            $approval->status = 'pending';
            $approval->save();

            $lockedDailyReport->update([
                'status' => 'submitted',
            ]);

            return $approval->fresh(['flow', 'histories']);
        });
    }

    public function approve(DailyReport $dailyReport, string $approverUserId, ?string $comments = null): Approval
    {
        return DB::transaction(function () use ($dailyReport, $approverUserId, $comments): Approval {
            $lockedDailyReport = DailyReport::query()->lockForUpdate()->findOrFail($dailyReport->getKey());
            $approval = $this->findPendingApprovalForUpdate($lockedDailyReport);
            $currentLevel = (int) $approval->current_level;

            $approval->histories()->create([
                'level' => $currentLevel,
                'approver_user_id' => $approverUserId,
                'action' => 'approved',
                'action_at' => now(),
                'comments' => $comments,
            ]);

            $lastLevel = $this->resolveLastLevel($approval->flow?->levels ?? []);

            // Compatibility rule: 2-level flows are finalized on first approval.
            if ($lastLevel <= 2 || $currentLevel >= $lastLevel) {
                $approval->update([
                    'status' => 'approved',
                ]);

                $lockedDailyReport->update([
                    'approval_level' => $currentLevel,
                    'status' => 'approved',
                ]);

                return $approval->fresh(['flow', 'histories']);
            }

            if ($currentLevel < $lastLevel) {
                $approval->update([
                    'current_level' => $currentLevel + 1,
                ]);

                $lockedDailyReport->update([
                    'approval_level' => $currentLevel,
                ]);

                return $approval->fresh(['flow', 'histories']);
            }

            return $approval->fresh(['flow', 'histories']);
        });
    }

    public function reject(DailyReport $dailyReport, string $approverUserId, ?string $comments = null): Approval
    {
        return DB::transaction(function () use ($dailyReport, $approverUserId, $comments): Approval {
            $lockedDailyReport = DailyReport::query()->lockForUpdate()->findOrFail($dailyReport->getKey());
            $approval = $this->findPendingApprovalForUpdate($lockedDailyReport);

            $approval->histories()->create([
                'level' => (int) $approval->current_level,
                'approver_user_id' => $approverUserId,
                'action' => 'rejected',
                'action_at' => now(),
                'comments' => $comments,
            ]);

            $approval->update([
                'status' => 'rejected',
            ]);

            $lockedDailyReport->update([
                'status' => 'rejected',
            ]);

            return $approval->fresh(['flow', 'histories']);
        });
    }

    private function findPendingApprovalForUpdate(DailyReport $dailyReport): Approval
    {
        $approval = Approval::query()
            ->with('flow')
            ->where('approvable_type', 'daily_reports')
            ->where('approvable_id', $dailyReport->getKey())
            ->lockForUpdate()
            ->first();

        if ($approval === null) {
            throw ValidationException::withMessages([
                'approval' => ['Approval record does not exist for this daily report.'],
            ]);
        }

        if (in_array($approval->status, ['approved', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'approval' => ['This item has already been finalized.'],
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
}
