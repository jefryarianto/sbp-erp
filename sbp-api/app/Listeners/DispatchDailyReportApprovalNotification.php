<?php

namespace App\Listeners;

use App\Domain\Master\Models\Notification;
use App\Events\DailyReportUpdated;

class DispatchDailyReportApprovalNotification
{
    /**
     * Handle the event.
     */
    public function handle(DailyReportUpdated $event): void
    {
        $dailyReport = $event->dailyReport;
        $original = $event->originalAttributes;

        // Only trigger notification on status changes (specifically approval)
        if (!$original || !isset($original['status'])) {
            return;
        }

        $newStatus = $dailyReport->status;
        $oldStatus = $original['status'];

        // Only notify on approval status change
        if ($newStatus !== 'approved' || $oldStatus === 'approved') {
            return;
        }

        $project = $dailyReport->project;

        // Get users to notify (project members)
        $users = $project->assignedUsers()->get();

        foreach ($users as $user) {
            // Check user preferences - skip if they disabled daily report notifications
            $preferences = $user->preferences ?? [];
            if (isset($preferences['notifications']['daily_report_approval']) && !$preferences['notifications']['daily_report_approval']) {
                continue;
            }

            // Don't notify the user who approved it
            if ($user->id === $dailyReport->created_by) {
                continue;
            }

            Notification::create([
                'user_id' => $user->id,
                'type' => 'daily_report_approved',
                'title' => 'Laporan Harian Disetujui',
                'message' => "Laporan harian {$dailyReport->report_date->format('d/m/Y')} untuk proyek {$project->name} telah disetujui",
                'action_url' => "/projects/{$project->id}/daily-reports/{$dailyReport->id}",
                'metadata' => [
                    'daily_report_id' => $dailyReport->id,
                    'project_id' => $project->id,
                    'report_date' => $dailyReport->report_date->toIso8601String(),
                ],
            ]);
        }
    }
}