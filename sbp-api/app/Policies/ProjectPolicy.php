<?php

namespace App\Policies;

use App\Domain\Master\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    /**
     * Roles mapping using Spatie permissions:
     * - super_admin: all access
     * - admin: full access
     * - project_manager: manage assigned projects only
     * - project_member: limited operational access on assigned projects
     * - viewer: read-only access
     */
    public function viewAny(User $user): bool
    {
        return $user->can('projects.view');
    }

    public function view(User $user, Project $project): bool
    {
        // Check permission first
        if (! $user->can('projects.view')) {
            return false;
        }

        // Super admin and admin can view all projects
        if ($user->hasRole(['super_admin', 'admin'])) {
            return true;
        }

        // Viewer can view all projects (read-only)
        if ($user->hasRole('viewer')) {
            return true;
        }

        // Project managers and members can view assigned projects
        if ($user->hasRole(['project_manager', 'project_member'])) {
            return $user->isAssignedToProject($project);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('projects.create');
    }

    public function update(User $user, Project $project): bool
    {
        // Check permission first
        if (! $user->can('projects.update')) {
            return false;
        }

        // Super admin and admin can update any project
        if ($user->hasRole(['super_admin', 'admin'])) {
            return true;
        }

        // Project manager can update assigned projects
        if ($user->hasRole('project_manager')) {
            return $user->isAssignedToProject($project);
        }

        return false;
    }

    public function delete(User $user, Project $project): bool
    {
        // Check permission first
        if (! $user->can('projects.delete')) {
            return false;
        }

        // Only super_admin and admin can delete projects
        return $user->hasRole(['super_admin', 'admin']);
    }

    public function viewDashboard(User $user, Project $project): bool
    {
        // All authenticated users can view dashboard if they can view the project
        return $this->view($user, $project);
    }

    public function updateProgress(User $user, Project $project): bool
    {
        // Check permission
        if (! $user->can('project_progress.update')) {
            return false;
        }

        // Admin and super_admin can update any project's progress
        if ($user->hasRole(['super_admin', 'admin'])) {
            return true;
        }

        // Project managers and members can update progress on assigned projects
        if ($user->hasRole(['project_manager', 'project_member'])) {
            return $user->isAssignedToProject($project);
        }

        return false;
    }

    public function updateCost(User $user, Project $project): bool
    {
        // Check permission
        if (! $user->can('project_cost.update')) {
            return false;
        }

        // Admin and super_admin can update any project's cost
        if ($user->hasRole(['super_admin', 'admin'])) {
            return true;
        }

        // Project managers can update cost on assigned projects
        if ($user->hasRole('project_manager')) {
            return $user->isAssignedToProject($project);
        }

        return false;
    }

    public function exportPdf(User $user, Project $project): bool
    {
        return $user->can('reports.export') && $this->view($user, $project);
    }
}
