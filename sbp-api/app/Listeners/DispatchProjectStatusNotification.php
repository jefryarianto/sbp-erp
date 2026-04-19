<?php

namespace App\Listeners;

use App\Domain\Master\Models\Notification;
use App\Events\ProjectUpdated;

class DispatchProjectStatusNotification
{
    /**
     * Handle the event.
     */
    public function handle(ProjectUpdated $event): void
    {
        $project = $event->project;
        $original = $event->originalAttributes;

        // Only trigger notification on status changes
        if (! $original || ! isset($original['status'])) {
            return;
        }

        $newStatus = $project->status;
        $oldStatus = $original['status'];

        // Only notify on actual status change
        if ($newStatus === $oldStatus) {
            return;
        }

        // Get users to notify (project members)
        $users = $project->users()->get();

        foreach ($users as $user) {
            // Check user preferences - skip if they disabled project status notifications
            $preferences = $user->preferences ?? [];
            if (isset($preferences['notifications']['project_status']) && ! $preferences['notifications']['project_status']) {
                continue;
            }

            Notification::create([
                'user_id' => $user->id,
                'type' => 'project_status_changed',
                'title' => 'Status Proyek Berubah',
                'message' => "Proyek {$project->name} status berubah dari {$oldStatus} menjadi {$newStatus}",
                'action_url' => "/projects/{$project->id}",
                'metadata' => [
                    'project_id' => $project->id,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                ],
            ]);
        }
    }
}
