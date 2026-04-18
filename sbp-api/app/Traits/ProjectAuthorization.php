<?php

namespace App\Traits;

use App\Domain\Master\Models\Project;
use Spatie\Permission\Traits\HasRoles;

trait ProjectAuthorization
{
    use HasRoles;

    /**
     * Check if user is assigned to a specific project
     */
    public function isAssignedToProject(Project $project): bool
    {
        // Super admin and admin have access to all projects
        if ($this->hasRole(['super_admin', 'admin'])) {
            return true;
        }

        // Check project_user pivot table
        return $this->projects()->where('projects.id', $project->id)->exists();
    }

    /**
     * Check if user is the manager of a specific project
     */
    public function isProjectManagerOf(Project $project): bool
    {
        // Super admin and admin have manager-level access to all projects
        if ($this->hasRole(['super_admin', 'admin'])) {
            return true;
        }

        // Check project_user pivot with manager role
        return $this->projects()
            ->where('projects.id', $project->id)
            ->wherePivot('role', 'manager')
            ->exists();
    }

    /**
     * Check if user has operational access to a project
     * (can update progress, costs, etc.)
     */
    public function hasOperationalAccessTo(Project $project): bool
    {
        // Super admin and admin have full access
        if ($this->hasRole(['super_admin', 'admin'])) {
            return true;
        }

        // Project managers and members assigned to the project have operational access
        if ($this->hasRole(['project_manager', 'project_member'])) {
            return $this->isAssignedToProject($project);
        }

        return false;
    }

    /**
     * Check if user has read-only access
     */
    public function hasReadOnlyAccess(): bool
    {
        return $this->hasRole(['viewer', 'project_member']);
    }

    /**
     * Check if user can manage users
     */
    public function canManageUsers(): bool
    {
        return $this->hasRole(['super_admin', 'admin']);
    }

    /**
     * Check if user can manage roles
     */
    public function canManageRoles(): bool
    {
        return $this->hasRole(['super_admin']);
    }

    /**
     * Check if user can manage settings
     */
    public function canManageSettings(): bool
    {
        return $this->hasRole(['super_admin', 'admin']);
    }

    /**
     * Check if user can create projects
     */
    public function canCreateProjects(): bool
    {
        return $this->hasPermissionTo('projects.create');
    }

    /**
     * Check if user can update a specific project
     */
    public function canUpdateProject(Project $project): bool
    {
        // Check permission first
        if (!$this->can('update', $project)) {
            return false;
        }

        // For project_manager, also check project assignment
        if ($this->hasRole('project_manager')) {
            return $this->isAssignedToProject($project);
        }

        return true;
    }

    /**
     * Check if user can delete a specific project
     */
    public function canDeleteProject(Project $project): bool
    {
        // Only super_admin and admin can delete projects
        return $this->hasRole(['super_admin', 'admin']);
    }

    /**
     * Get all projects user has access to
     */
    public function getAccessibleProjects()
    {
        // Super admin and admin see all projects
        if ($this->hasRole(['super_admin', 'admin'])) {
            return Project::query();
        }

        // Others see only assigned projects
        return Project::whereHas('users', function ($query) {
            $query->where('users.id', $this->id);
        });
    }

    /**
     * Get user's role name for display
     */
    public function getRoleDisplayName(): string
    {
        $role = $this->getRoleNames()->first();
        
        return match ($role) {
            'super_admin' => 'Super Admin',
            'admin' => 'Admin',
            'project_manager' => 'Project Manager',
            'project_member' => 'Project Member',
            'viewer' => 'Viewer',
            default => $role ?? 'Guest',
        };
    }
}