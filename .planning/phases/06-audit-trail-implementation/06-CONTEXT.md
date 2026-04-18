# Phase 6: Audit Trail Implementation - Context

**Gathered:** 18 April 2026
**Status:** Ready for planning

<domain>
## Phase Boundary

Implement audit trail for tracking all create/update/delete operations on construction project data. Uses existing ActivityLog infrastructure extended with old/new values storage.

</domain>

<decisions>
## Implementation Decisions

### Implementation Approach
- **D-01:** Extend existing `activity_logs` table instead of creating new `audit_logs` table
- **Rationale:** Reuses existing ActivityLogService and model, simpler integration with admin UI
- **Files:** `app/Domain/Master/Models/ActivityLog.php`, `app/Services/ActivityLogService.php`

### Data Storage Format
- **D-02:** Use JSON columns for `old_values` and `new_values`
- **Rationale:** Flexible - stores any field changes without schema modifications
- **Columns:** Add `old_values` (json), `new_values` (json) to activity_logs table

### Data Captured
- **D-03:** Full audit trail - action, entity, user, old_values, new_values, ip_address, user_agent
- **Rationale:** Complete change history for compliance and debugging

### Additional Entities
- **D-04:** Track: Project, DailyReport, JournalEntry, Vendor, Material, RAP (6 entities)
- **Rationale:** Covers all key construction project data
- **Implementation:** Create AuditObserver for automatic logging

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Existing Audit Infrastructure
- `sbp-api/app/Services/ActivityLogService.php` — Existing logging service
- `sbp-api/app/Domain/Master/Models/ActivityLog.php` — Existing model
- `sbp-api/app/Http/Controllers/Admin/ProjectController.php` — Where observer applies

### Models to Observe
- `sbp-api/app/Domain/Master/Models/Project.php`
- `sbp-api/app/Domain/DailyReport/Models/DailyReport.php`
- `sbp-api/app/Domain/Finance/Models/JournalEntry.php`
- `sbp-api/app/Domain/Master/Models/Vendor.php`
- `sbp-api/app/Domain/Master/Models/Material.php`
- `sbp-api/app/Domain/RAP/Models/RAPHeader.php`

</canonical_refs>

<codebase_context>
## Existing Code Insights

### Reusable Assets
- ActivityLogService: Already has logCreate, logUpdate, logDelete methods
- ActivityLog model: Exists in app/Domain/Master/Models/
- UsesUuidPrimaryKey trait: Standard on all models

### Established Patterns
- Laravel Observers for model events (retrieved, created, updated, deleted)
- JSON columns for flexible data storage (used in other models)
- ActivityLog already used in ProjectController

### Integration Points
- ActivityLogService: Extend with logWithOldNew() method
- ActivityLog model: Add old_values, new_values, ip_address, user_agent columns
- AppServiceProvider: Register AuditObserver
- API routes: Add /api/audit-logs endpoint

</codebase_context>

<specifics>
## Specific Ideas

- Add ip_address and user_agent to ActivityLog via request() helper in observer
- Use observer's retrieving, created, updated, deleted events
- JSON encode only changed attributes (use->getChanges() and getOriginal())

</specifics>

<deferred>
## Deferred Ideas

- Real-time audit notifications via WebSocket — future phase
- Audit log export to CSV/PDF — future phase
- Audit retention policies — future phase
- API versioning — separate milestone

</deferred>

---

*Phase: 06-audit-trail-implementation*
*Context gathered: 18 April 2026*