# Phase 3: Performance - Context

**Gathered:** 18 April 2026
**Status:** Ready for planning

<domain>
## Phase Boundary

Optimize queries and add database indexes:
- Database indexes for frequently queried columns (daily_reports, journal_entries, project_user)
- Eager loading in ProjectController to prevent N+1 queries

</domain>

<decisions>
## Implementation Decisions

### Database Index Strategy
- **D-01:** Add composite index on daily_reports(project_id, report_date)
- **Rationale:** Frequently queried for date range reports
- **Auto-selected:** Proceed with composite index

- **D-02:** Add composite index on journal_entries(reference_id, reference_type)
- **Rationale:** Used for polymorphic relationship lookups

- **D-03:** Add index on project_user(user_id)
- **Rationale:** Used for user assignment lookups

### Eager Loading in ProjectController
- **D-04:** Add eager loading for all common relationships in index() method
- **Rationale:** Prevents N+1 queries when loading project lists
- **Implementation:** Change `Project::with('creator')` to `Project::with(['creator', 'projectUsers', 'dailyReports'])`

- **D-05:** Add eager loading in show() method for relationships accessed in view
- **Rationale:** show() already loads 'creator' and 'dailyReports' - confirm this pattern is sufficient

### Index Migration Approach
- **D-06:** Use Laravel migration with Index migration
- **Rationale:** Maintains version control over schema changes
- **Auto-selected:** Use standard Laravel migration pattern

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Database Schema
- `sbp-api/database/migrations/2026_04_11_000003_create_projects_table.php` — Project schema
- `sbp-api/database/migrations/` — Existing migrations for reference

### Controllers
- `sbp-api/app/Http/Controllers/Admin/ProjectController.php` — Admin ProjectController
- `sbp-api/app/Http/Controllers/Api/ProjectController.php` — API ProjectController

### Models
- `sbp-api/app/Domain/Master/Models/Project.php` — Project model with relationships
- `sbp-api/app/Domain/DailyReport/Models/DailyReport.php` — DailyReport model
- `sbp-api/app/Domain/Finance/Models/JournalEntry.php` — JournalEntry model

### Concerns (from codebase analysis)
- `.planning/codebase/CONCERNS.md` §116-132 — Performance bottleneck details

</canonical_refs>

<codebase_context>
## Existing Code Insights

### Reusable Assets
- Admin ProjectController already has eager loading for 'creator' in index()
- show() method already loads 'creator' and 'dailyReports'
- CONCERNS.md already identifies specific index gaps

### Established Patterns
- Laravel migration pattern for schema changes
- Eloquent relationships with 'with()' for eager loading
- Null-safe responses maintained in Phase 2

### Integration Points
- Index migration: Add to database/migrations/
- ProjectController: Modify with() calls
- Test coverage: Add after implementation

</code_context>

<specifics>
## Specific Ideas

- Composite indexes preferred over single-column for frequently queried together columns
- Consider dashboard pagination in future (out of scope for PERF-01/PERF-02)

</specifics>

<deferred>
## Deferred Ideas

- Dashboard pagination (large dashboards load all data) — future phase
- Cache snapshots for dashboard metrics — future phase

</deferred>

---

*Phase: 03-performance*
*Context gathered: 18 April 2026*