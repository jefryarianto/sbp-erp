# Phase 1: Authorization Fixes - Context

**Gathered:** 18 April 2026
**Status:** Ready for planning

<domain>
## Phase Boundary

Secure all API and Web endpoints with proper authorization, ensuring:
- Admin routes have active policy enforcement
- Users can only access resources they own or are assigned to
- Inactive users cannot authenticate
- API tokens have proper security controls

</domain>

<decisions>
## Implementation Decisions

### Authorization Implementation
- **D-01:** Uncomment `$this->authorizeResource(Project::class, 'project');` in Admin ProjectController constructor
- **Rationale:** ProjectPolicy already exists and is registered. Just needs to be activated.
- **File:** `app/Http/Controllers/Admin/ProjectController.php` line 17

### is_active Check Location
- **D-02:** Add is_active check in Auth guard configuration
- **Rationale:** Applies uniformly to both API (Sanctum) and Web (session) authentication
- **Implementation:** Add to `config/auth.php` via custom authentication guard or in `AuthServiceProvider`

### Token Configuration
- **D-03:** Use abilities-based tokens with expiration
- **Rationale:** Provides fine-grained access control and token lifecycle management
- **Implementation:** 
  - Token abilities: `['projects-view', 'projects-create', 'reports-export']`
  - Expiration: 7 days (configurable via .env)
- **Files:** `app/Http/Controllers/Api/AuthController.php`

### Policy Organization
- **D-04:** Extend existing ProjectPolicy (already done) — no changes needed
- **Rationale:** ProjectPolicy already implements role-based and project-assignment logic

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Project Authorization
- `sbp-api/app/Policies/ProjectPolicy.php` — Existing authorization logic
- `sbp-api/app/Providers/AuthServiceProvider.php` — Policy registration
- `sbp-api/app/Http/Controllers/Admin/ProjectController.php` — Admin routes

### Authentication
- `sbp-api/app/Http/Controllers/Api/AuthController.php` — API login
- `sbp-api/app/Http/Controllers/Auth/LoginController.php` — Web login
- `sbp-api/config/auth.php` — Auth configuration
- `sbp-api/app/Models/User.php` — User model with roles

### Concerns (from codebase analysis)
- `.planning/codebase/CONCERNS.md` §7-11 — AUTH-01 to AUTH-04 detailed concerns

</canonical_refs>

<codebase_context>
## Existing Code Insights

### Reusable Assets
- ProjectPolicy: Fully implemented with role-based and assignment-based access
- ActivityLogService: Already integrated in ProjectController for audit
- UsesUuidPrimaryKey trait: Standard on all models

### Established Patterns
- Laravel resource authorization via authorizeResource()
- Spatie permissions: `projects.view`, `projects.create`, etc.
- Role hierarchy: super_admin > admin > project_manager > project_member > viewer

### Integration Points
- AuthServiceProvider: Register policies
- ProjectController: Add authorizeResource() call
- AuthController: Add token abilities and expiration

</codebase_context>

<specifics>
## Specific Ideas

- CONFIG_TOKEN_EXPIRATION env var for token expiration days
- is_active check should use same pattern as existing role checks

</specifics>

<deferred>
## Deferred Ideas

- Form request ownership validation (AUTH-02, AUTH-03) — handled in Phase 2 (Validation)
- None other — all Phase 1 items discussed

</deferred>

---

*Phase: 01-authorization-fixes*
*Context gathered: 18 April 2026*