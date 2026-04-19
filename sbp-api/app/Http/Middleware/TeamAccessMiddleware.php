<?php

namespace App\Http\Middleware;

use App\Domain\Master\Models\Team;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TeamAccessMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Check if user is a member of the team specified in the route parameter.
     * Supports multiple check types: 'member', 'manager', 'admin'.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $teamParam = 'team_id', string $checkType = 'member'): Response
    {
        if (!$request->user()) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        // Get team ID from route parameters
        $teamId = $request->route()->parameter($teamParam) ?? $request->input($teamParam);

        if (!$teamId) {
            abort(400, 'Parameter tim tidak ditemukan.');
        }

        // Super admin and admin have access to all teams
        if ($request->user()->hasRole(['super_admin', 'admin'])) {
            return $next($request);
        }

        // Find the team
        $team = Team::find($teamId);

        if (!$team) {
            abort(404, 'Tim tidak ditemukan.');
        }

        // Check team membership based on check type
        $hasAccess = match ($checkType) {
            'admin' => $this->isTeamAdmin($request->user(), $team),
            'manager' => $this->isTeamManager($request->user(), $team),
            default => $this->isTeamMember($request->user(), $team),
        };

        if (!$hasAccess) {
            abort(403, 'Anda bukan anggota tim ini.');
        }

        return $next($request);
    }

    /**
     * Check if user is a member of the team
     */
    protected function isTeamMember($user, Team $team): bool
    {
        return $team->users()->where('users.id', $user->id)->exists();
    }

    /**
     * Check if user is a manager of the team
     */
    protected function isTeamManager($user, Team $team): bool
    {
        return $team->users()
            ->where('users.id', $user->id)
            ->wherePivotIn('role_in_team', ['manager', 'admin'])
            ->exists();
    }

    /**
     * Check if user is an admin of the team
     */
    protected function isTeamAdmin($user, Team $team): bool
    {
        return $team->users()
            ->where('users.id', $user->id)
            ->wherePivot('role_in_team', 'admin')
            ->exists();
    }
}