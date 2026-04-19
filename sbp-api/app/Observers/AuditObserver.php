<?php

namespace App\Observers;

use App\Domain\DailyReport\Models\DailyReport;
use App\Domain\Finance\Models\JournalEntry;
use App\Domain\Master\Models\Material;
use App\Domain\Master\Models\Project;
use App\Domain\Master\Models\Vendor;
use App\Domain\RAP\Models\RAPHeader;
use App\Services\ActivityLogService;
use Illuminate\Database\Eloquent\Model;

class AuditObserver
{
    protected array $modelsToObserve = [
        Project::class,
        DailyReport::class,
        JournalEntry::class,
        Vendor::class,
        Material::class,
        RAPHeader::class,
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
            Project::class => 'Proyek',
            DailyReport::class => 'Laporan Harian',
            JournalEntry::class => 'Entri Jurnal',
            Vendor::class => 'Vendor',
            Material::class => 'Material',
            RAPHeader::class => 'RAP',
            default => class_basename($modelClass),
        };
    }
}
