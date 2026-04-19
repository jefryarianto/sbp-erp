# Phase 13: User Management - Context

**Gathered:** 19 April 2026
**Status:** Ready for planning
**Source:** Auto mode (requirements only)

<domain>
## Phase Boundary

User Management phase (Phase 13) implements:
- USER-01: Create user CRUD (create, edit, delete, view users)
- USER-02: Role assignment during user creation/editing
- USER-03: User profile page (name, email, password change)
- USER-04: User list with search and filter (by role, status)
- USER-05: User status toggle (active/inactive)
- USER-06: Password reset via email token
- USER-07: Last login tracking
- USER-08: User invited by field (track who invited)

This is a CRUD + profile management phase. No complex integrations.

</domain>

<decisions>
## Implementation Decisions

### USER-01: User CRUD
- Use existing User model in sbp-api/app/Models/User.php
- Create Livewire components for admin UI
- Use Laravel's built-in auth for password hashing

### USER-02: Role Assignment
- Use Spatie Permission (already installed)
- Role assignment via pivot or Spatie's role system

### USER-03: User Profile
- Separate profile page component
- Password change with validation

### USER-04: User List
- Livewire table with search/filter
- Filter by role, status (active/inactive)

### USER-05: User Status Toggle
- is_active field on User model
- Toggle action in admin UI

### USER-06: Password Reset
- Use Laravel's built-in password reset
- Email token based

### USER-07: Last Login Tracking
- Add last_login_at field to User model
- Update on successful login

### USER-08: Invited By
- Add invited_by field to User model
- Track who created/invited the user

### Claude's Discretion
- Use existing User model (already has is_active, uuid, Spatie roles)
- Use Livewire for admin UI (per AGENTS.md convention)
- Use Laravel's built-in password reset (not custom)
- Admin routes: /admin/users, /admin/users/{id}, /admin/users/create

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Existing Codebase Patterns
- sbp-api/app/Models/User.php — existing User model with UUID, Spatie roles
- sbp-api/app/Domain/ — domain organization per AGENTS.md

### Project Guidelines
- AGENTS.md — Laravel 11 + Livewire + Blade
- ARCHITECTURE.md — Domain-driven design, service layer
- CONVENTIONS.md — Naming conventions

</canonical_refs>

<specifics>
## Specific Ideas

Based on existing User.php:
- Already has is_active in Fillable
- Already uses Spatie HasRoles
- Already has UsesUuidPrimaryKey trait
- Already has SoftDeletes

Missing for this phase:
- last_login_at field
- invited_by field (foreign key to users)

</specifics>

<deferred>
## Deferred Ideas

None — all USER-01..08 will be implemented in this phase.

</deferred>

---

*Phase: 13-user-management*
*Context gathered: 19 April 2026 via auto mode*