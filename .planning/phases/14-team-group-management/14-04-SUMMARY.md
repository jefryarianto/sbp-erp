---
phase: 14-team-group-management
plan: 04
subsystem: Team Permissions
tags:
  - middleware
  - permissions
  - team-access
  - gates
dependency_graph:
  requires:
    - 14-01 Team Model
  provides:
    - team.view gate
    - team.manage gate
    - TeamAccessMiddleware
  affects:
    - routes/api.php
    - routes/web.php
tech_stack:
  added:
    - Team gates (team.view, team.manage)
    - User team relationship methods
  patterns:
    - Laravel Gate for authorization
    - BelongsToMany team relationship
key_files:
  created: []
  modified:
    - sbp-api/app/Models/User.php
    - sbp-api/app/Providers/AppServiceProvider.php
decisions:
  - Middleware already existed from 14-02 phase
  - Gates registered via Gate::define() in AppServiceProvider
  - User model enhanced with team relationship
metrics:
  duration_minutes: 5
  completed_date: 19 April 2026
---

# Phase 14 Plan 04: Team-Based Permissions Summary

**Objective:** Team-based permissions middleware for TEAM-03 - check team membership before allowing access.

## Overview

Implementasi team-based permissions menggunakan Laravel Gate. User harus menjadi member tim untuk dapat akses resource tim.

## What's Built

### TeamAccessMiddleware
Middleware sudah tersedia dari fase sebelumnya (14-02).Menyediakan:
- `member` - cek keanggotaan basic
- `manager` - cek team leader/manager/admin
- `admin` - cek team admin

### Gates Registered
Dua gate terdaftar di AppServiceProvider:

| Gate | Description | Access |
|------|-------------|--------|
| `team.view` | View team resources | Admin + team members |
| `team.manage` | Manage team settings | Admin + team leaders |

### User Model Enhancements
Method baru ditambahkan ke User model:

```php
public function teams(): BelongsToMany
public function isTeamLeader(Team $team): bool
public function isTeamMember(Team $team): bool
public function canManageTeam(Team $team): bool
```

## Usage

### Middleware di Routes
```php
Route::middleware(['auth', 'team.access:team_id,member'])->group(function () {
    Route::get('/teams/{team}', [TeamController::class, 'show']);
});

Route::middleware(['auth', 'team.access:team_id,manager'])->group(function () {
    Route::put('/teams/{team}', [TeamController::class, 'update']);
});
```

### Gates di Code
```php
Gate::authorize('team.view', $team);
Gate::authorize('team.manage', $team);
```

## Verification

- [x] User->teams() relationship works
- [x] TeamAccessMiddleware exists and registered
- [x] Middleware registered as 'team.access' in bootstrap/app.php
- [x] team.view gate registered
- [x] team.manage gate registered

## Commits

| Hash | Message |
|------|--------|
| 693cc4b | feat(14-04): add team permissions middleware and gates |

## Deviations from Plan

None - plan executed as written. TeamAccessMiddleware already existed.

## Threat Flags

None - existing middleware with no new surface.