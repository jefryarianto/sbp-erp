<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateTeamRequest;
use App\Http\Requests\UpdateTeamRequest;
use App\Models\Team;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        $query = Team::query();

        // Search by name
        if ($search = $request->input('search')) {
            $query->where('name', 'like', "%{$search}%");
        }

        // Search by description
        if ($search = $request->input('search')) {
            $query->orWhere('description', 'like', "%{$search}%");
        }

        $teams = $query->withCount('users')->latest()->paginate(10)->withQueryString();

        return view('admin.teams.index', compact('teams'));
    }

    public function create()
    {
        return view('admin.teams.form', ['team' => new Team()]);
    }

    public function store(CreateTeamRequest $request)
    {
        Team::create($request->validated());

        return redirect()->route('admin.teams.index')
            ->with('success', 'Tim berhasil dibuat.');
    }

    public function show(Team $team)
    {
        $team->load('users');

        return view('admin.teams.show', compact('team'));
    }

    public function edit(Team $team)
    {
        return view('admin.teams.form', compact('team'));
    }

    public function update(UpdateTeamRequest $request, Team $team)
    {
        $team->update($request->validated());

        return redirect()->route('admin.teams.show', $team)
            ->with('success', 'Tim berhasil diperbarui.');
    }

    public function destroy(Team $team)
    {
        $teamName = $team->name;
        $team->delete();

        return redirect()->route('admin.teams.index')
            ->with('success', 'Tim "' . $teamName . '" berhasil dihapus.');
    }
}