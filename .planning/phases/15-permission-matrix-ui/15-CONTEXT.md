# Phase 15: Permission Matrix UI - Context

**Gathered:** 19 April 2026
**Status:** Ready for planning

<domain>
## Phase Boundary

Implement Permission Matrix UI: admin UI for managing Spatie permissions, role-permission matrix, permission inheritance. Uses existing Spatie permission system.

Scope: PERM-01, PERM-02, PERM-03, PERM-04, PERM-05

</domain>

<decisions>
## Implementation Decisions

### Matrix UI (PERM-01, PERM-02)
- Page: /admin/permissions/matrix
- Rows: roles (from Spatie)
- Columns: permissions (from Spatie)
- Cells: checkbox to toggle
- Save button to persist changes

### Permission Inheritance (PERM-03)
- Visual indicator if permission inherited from role group
- Override indicator if explicitly set

### Export (PERM-04)
- Export matrix as CSV

### Audit Log (PERM-05)
- Track permission changes: who changed what, when
- Use existing ActivityLog

### Downstream Agent's Discretion
- Exact table styling
- Bulk toggle options
- Filter by permission name

</decisions>

<specifics>
## Specific Requirements

From REQUIREMENTS.md:
- PERM-01: List all permissions in matrix — NEW
- PERM-02: Toggle permissions per role — NEW
- PERM-03: Permission inheritance viz — NEW
- PERM-04: Export permission matrix — NEW
- PERM-05: Permission audit log — Use existing ActivityLog

</specifics>

<canonical_refs>
## Canonical References

### Existing Patterns
- `sbp-api/app/Models/User.php` — hasRole() method
- Spatie permissions: Role, Permission models
- ActivityLog from Phase 6

### Admin UI Patterns
- Teams index from Phase 14 (similar grid structure)
- Users index from Phase 13

</canonical_refs>

<deferred>
## Deferred Ideas

- Permission groups (folders) — nice to have
- Permission templates — future

</deferred>

---

*Phase: 15-permission-matrix-ui*
*Context gathered: 19 April 2026 via auto-mode*