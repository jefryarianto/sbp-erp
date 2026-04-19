<?php

namespace App\Models;

use App\Domain\Approval\Models\ApprovalHistory;
use App\Domain\Master\Models\Notification as DomainNotification;
use App\Domain\Master\Models\Project;
use App\Traits\ProjectAuthorization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use Concerns\UsesUuidPrimaryKey;
    use HasApiTokens;
    use HasFactory;
    use HasRoles {
        HasRoles::hasRole as spatieHasRole;
    }
    use Notifiable;
    use ProjectAuthorization;
    use SoftDeletes;

    protected $guard_name = 'web';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'invited_by',
    ];

    /**
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login' => 'datetime',
            'password' => 'hashed',
            'preferences' => 'array',
        ];
    }

    /**
     * Get projects assigned to this user via pivot table
     */
    public function assignedProjects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_user')
            ->withPivot('role', 'notes')
            ->withTimestamps();
    }

    /**
     * Get projects created by this user
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'created_by');
    }

    public function approvalHistories(): HasMany
    {
        return $this->hasMany(ApprovalHistory::class, 'approver_user_id');
    }

    /**
     * Custom notifications relation using notifications.user_id.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(DomainNotification::class, 'user_id');
    }

    /**
     * Custom unread notifications query.
     */
    public function unreadNotifications(): HasMany
    {
        return $this->notifications()->whereNull('read_at');
    }

    /**
     * Custom read notifications query.
     */
    public function readNotifications(): HasMany
    {
        return $this->notifications()->whereNotNull('read_at');
    }

    /**
     * Get the user who invited this user
     */
    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /**
     * Get users invited by this user
     */
    public function invitedUsers(): HasMany
    {
        return $this->hasMany(User::class, 'invited_by');
    }

    /**
     * Check if user has any of the given roles (legacy compatibility)
     */
    public function hasRole($roles, ?string $projectId = null): bool
    {
        return $this->spatieHasRole($roles);
    }

    public function hasAnyRole(array $roles): bool
    {
        return $this->hasRole($roles);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin') || $this->hasRole('super_admin');
    }

    /**
     * Get teams this user belongs to.
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_user')
            ->withPivot('role_in_team')
            ->withTimestamps();
    }

    /**
     * Check if user is a leader of the given team.
     */
    public function isTeamLeader(Team $team): bool
    {
        return $this->teams()
            ->wherePivot('role_in_team', 'leader')
            ->where('teams.id', $team->id)
            ->exists();
    }

    /**
     * Check if user is a member of the given team.
     */
    public function isTeamMember(Team $team): bool
    {
        return $this->teams()
            ->where('teams.id', $team->id)
            ->exists();
    }

    /**
     * Check if user can manage the given team (leader or admin role in team).
     */
    public function canManageTeam(Team $team): bool
    {
        return $this->teams()
            ->wherePivotIn('role_in_team', ['leader', 'manager', 'admin'])
            ->where('teams.id', $team->id)
            ->exists();
    }
}
