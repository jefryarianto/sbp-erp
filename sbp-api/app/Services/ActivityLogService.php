<?php

namespace App\Services;

use App\Domain\Master\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

class ActivityLogService
{
    public function log(string $action, string $module, ?string $referenceId = null, ?string $description = null): ActivityLog
    {
        return ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'module' => $module,
            'reference_id' => $referenceId,
            'description' => $description,
        ]);
    }

    public function logCreate(string $module, string $referenceId, string $description): ActivityLog
    {
        return $this->log('create', $module, $referenceId, $description);
    }

    public function logUpdate(string $module, string $referenceId, string $description): ActivityLog
    {
        return $this->log('update', $module, $referenceId, $description);
    }

    public function logDelete(string $module, string $referenceId, string $description): ActivityLog
    {
        return $this->log('delete', $module, $referenceId, $description);
    }

    public function logUpdateProgress(string $module, string $referenceId, string $description): ActivityLog
    {
        return $this->log('update_progress', $module, $referenceId, $description);
    }

    public function logUpdateCost(string $module, string $referenceId, string $description): ActivityLog
    {
        return $this->log('update_cost', $module, $referenceId, $description);
    }

    public function logWithOldNew(
        string $action,
        string $module,
        ?string $referenceId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $description = null
    ): ActivityLog {
        $ipAddress = request()->ip();
        $userAgent = request()->userAgent();

        return ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'module' => $module,
            'reference_id' => $referenceId,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);
    }
}
