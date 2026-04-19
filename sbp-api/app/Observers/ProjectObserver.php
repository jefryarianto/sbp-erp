<?php

namespace App\Observers;

use App\Domain\Master\Models\Project;
use App\Events\ProjectCreated;
use App\Events\ProjectDeleted;
use App\Events\ProjectUpdated;

class ProjectObserver
{
    /**
     * Handle the Project "created" event.
     */
    public function created(Project $project): void
    {
        event(new ProjectCreated($project, 'created', now()->toIso8601String()));
    }

    /**
     * Handle the Project "updated" event.
     */
    public function updated(Project $project): void
    {
        $original = $project->getOriginal();
        event(new ProjectUpdated($project, $original, 'updated', now()->toIso8601String()));
    }

    /**
     * Handle the Project "deleted" event.
     */
    public function deleted(Project $project): void
    {
        event(new ProjectDeleted($project->id, 'deleted', now()->toIso8601String()));
    }
}
