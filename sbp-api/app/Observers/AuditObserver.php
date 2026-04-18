<?php

namespace App\Observers;

use App\Services\ActivityLogService;
use Illuminate\Database\Eloquent\Model;

class AuditObserver
{
    protected array $modelsToObserve = [
        \App\Domain\Master\Models\Project::class,
        \App\Domain\DailyReport\Models\DailyReport::class,
        \App\Domain\Finance\Models\JournalEntry::class,
        \App\Domain\Master\Models\Vendor::class,
        \App\Domain\Master\Models\Material::class,
        \App\Domain\RAP\Models\RAPHeader::class,
    ];

    public function created(Model $model): void
    {
        $this->logActivity('create', $model, null, $model->getAttributes());
    }

    public function updated(Model $model): void
    {
        $this->logActivity('update', $model, $model->getOriginal(), $model->getChanges());
    }

    public function deleted(Model $model): void
    {
        $this->logActivity('delete', $model, $model->getAttributes(), null);
    }

    protected function logActivity(string $action, Model $model, ?array $oldValues, ?array $newValues): void
    {
        $module = $model->getMorphClass();
        $referenceId = $model->getKey();

        $description = match ($action) {
            'create' => "Membuat {$this->getEntityName($module)} baru",
            'update' => "Memperbarui {$this->getEntityName($module)}",
            'delete' => "Menghapus {$this->getEntityName($module)}",
            default => "Aksi {$action} pada {$this->getEntityName($module)}",
        };

        app(ActivityLogService::class)->logWithOldNew(
            $action,
            $module,
            $referenceId ? (string) $referenceId : null,
            $oldValues,
            $newValues,
            $description
        );
    }

    protected function getEntityName(string $modelClass): string
    {
        return match ($modelClass) {
            \App\Domain\Master\Models\Project::class => 'Proyek',
            \App\Domain\DailyReport\Models\DailyReport::class => 'Laporan Harian',
            \App\Domain\Finance\Models\JournalEntry::class => 'Entri Jurnal',
            \App\Domain\Master\Models\Vendor::class => 'Vendor',
            \App\Domain\Master\Models\Material::class => 'Material',
            \App\Domain\RAP\Models\RAPHeader::class => 'RAP',
            default => class_basename($modelClass),
        };
    }
}