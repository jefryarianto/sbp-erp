<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddTeamMemberRequest;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;

class TeamMemberController extends Controller
{
    /**
     * Display team members list and non-members for adding
     */
    public function members(Team $team)
    {
        $team->load('users');

        $members = $team->users()->withPivot('role_in_team')->get();

        // Get users who are not members of this team
        $memberUserIds = $team->users()->pluck('users.id')->toArray();
        $nonMembers = User::whereNotIn('id', $memberUserIds)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.teams.members', compact('team', 'members', 'nonMembers'));
    }

    /**
     * Add a user to the team
     */
    public function addMember(AddTeamMemberRequest $request, Team $team)
    {
        $user = User::findOrFail($request->user_id);
        $roleInTeam = $request->role_in_team ?? 'member';

        $team->addUser($user, $roleInTeam);

        return redirect()->route('admin.teams.members', $team)
            ->with('success', 'Anggota "' . $user->name . '" berhasil ditambahkan ke tim.');
    }

    /**
     * Remove a user from the team
     */
    public function removeMember(Team $team, User $user)
    {
        $userName = $user->name;
        $team->removeUser($user);

        return redirect()->route('admin.teams.members', $team)
            ->with('success', 'Anggota "' . $userName . '" berhasil dihapus dari tim.');
    }

    /**
     * Display team dashboard with projects overview
     */
    public function dashboard(Team $team)
    {
        $team->load(['users', 'projects']);

        $members = $team->users()->withPivot('role_in_team')->get();
        $projects = $team->projects()->with('client')->get();

        return view('admin.teams.dashboard', compact('team', 'members', 'projects'));
    }
}