<?php

use App\Domain\Master\Services\PortfolioSnapshotService;
use App\Domain\Master\Services\ProjectRiskSnapshotService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('portfolio:snapshot', function (PortfolioSnapshotService $portfolioSnapshotService): void {
    $snapshot = $portfolioSnapshotService->storeDailySnapshot();

    $this->info(sprintf('Portfolio snapshot stored for %s.', (string) $snapshot->snapshot_date));
})->purpose('Store daily portfolio performance snapshot');

Artisan::command('project-risk:snapshot', function (ProjectRiskSnapshotService $projectRiskSnapshotService): void {
    $stored = $projectRiskSnapshotService->storeDailySnapshots();

    $this->info(sprintf('Project risk snapshots stored for %d projects.', $stored));
})->purpose('Store daily project risk snapshots');

Schedule::command('portfolio:snapshot')->dailyAt('00:10');
Schedule::command('project-risk:snapshot')->dailyAt('00:20');
Schedule::command('portfolio:send-weekly-report')->weeklyOn(1, '08:00');
