<?php

namespace App\Observers;

use App\Domain\DailyReport\Models\DailyReport;
use App\Events\DailyReportCreated;
use App\Events\DailyReportDeleted;
use App\Events\DailyReportUpdated;

class DailyReportObserver
{
    /**
     * Handle the DailyReport "created" event.
     */
    public function created(DailyReport $dailyReport): void
    {
        event(new DailyReportCreated($dailyReport, 'created', now()->toIso8601String()));
    }

    /**
     * Handle the DailyReport "updated" event.
     */
    public function updated(DailyReport $dailyReport): void
    {
        $original = $dailyReport->getOriginal();
        event(new DailyReportUpdated($dailyReport, $original, 'updated', now()->toIso8601String()));
    }

    /**
     * Handle the DailyReport "deleted" event.
     */
    public function deleted(DailyReport $dailyReport): void
    {
        event(new DailyReportDeleted($dailyReport->id, $dailyReport->project_id, 'deleted', now()->toIso8601String()));
    }
}
