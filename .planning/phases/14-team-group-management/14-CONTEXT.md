# Phase 14: Team/Group Management - Context

**Gathered:** 19 April 2026
**Status:** Ready for planning

<domain>
## Phase Boundary

Implement team/group management: create teams, add/remove users, team-based permissions, team dashboard. Continues from Phase 13 User Management.

Scope: TEAM-01, TEAM-02, TEAM-03, TEAM-04

</domain>

<decisions>
## Implementation Decisions

### Database (TEAM-01)
- Table: `teams` (id, name, description, created_at, updated_at)
- Table: `team_user` (pivot: team_id, user_id, role_in_team)
- Use UUID primary keys

### Relationships (TEAM-02)
- Team belongsToMany Users (via team_user pivot)
- User belongsToMany Teams
- Team model: add/removeUser() methods

### Permissions (TEAM-03)
- Check team membership before allowing access
- Middleware: `can:manage_team,{team_id}` or similar pattern
- Spatie permissions still work at user level

### Dashboard (TEAM-04)
- Team dashboard: projects list, members list
- Team leader can view all team data

### Downstream Agent's Discretion
- Exact dashboard columns
- Team role in pivot (leader, member)
- Notification on team join/leave

</decisions>

<specifics>
## Specific Requirements

From REQUIREMENTS.md:
- TEAM-01: Create/edit/delete teams — NEW
- TEAM-02: Add/remove users to team — NEW
- TEAM-03: Team-based permissions — Extend existing
- TEAM-04: Team dashboard — NEW

</specifics>

<canonical_refs>
## Canonical References

### Existing Patterns
- `sbp-api/app/Models/User.php` — User model (for relationship)
- `sbp-api/app/Domain/Master/Models/Project.php` — For team dashboard reference
- `sbp-api/app/Http/Controllers/Admin/UserController.php` — CRUD pattern from Phase 13

### Database Patterns
- Migration: UUID primary keys
- Pivot tables: standard Laravel BelongsToMany

</canonical_refs>

<deferred>
## Deferred Ideas

- Team-level permissions override user-level — could be complex, defer
- Team notifications — future phase

</deferred>

---

*Phase: 14-team-group-management*
*Context gathered: 19 April 2026 via auto-mode*