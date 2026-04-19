<?php

namespace App\Models;

use App\Models\Concerns\UsesUuidPrimaryKey;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    use UsesUuidPrimaryKey;

    protected $fillable = ['name', 'description'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_user')
            ->withPivot('role_in_team')
            ->withTimestamps();
    }

    public function addUser(User $user, ?string $roleInTeam = 'member'): void
    {
        $this->users()->attach($user->id, ['role_in_team' => $roleInTeam]);
    }

    public function removeUser(User $user): void
    {
        $this->users()->detach($user->id);
    }

    public function isLeader(User $user): bool
    {
        return $this->users()
            ->wherePivot('role_in_team', 'leader')
            ->where('users.id', $user->id)
            ->exists();
    }
}