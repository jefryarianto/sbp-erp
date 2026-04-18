# Phase 5: Code Cleanup - Context

**Gathered:** 2026-04-18
**Status:** Ready for planning

<domain>
## Phase Boundary

Address remaining code quality issues across the codebase:
- Hardcoded fallbacks in AutoJournalFromDailyReportService
- Risk level filter in Admin ProjectController
- UUID constraints on API routes
- User model hasRole method conflict (ARCH-01)
- Approval flow validation before submit
- COA validation error messages

</domain>

<decisions>
## Implementation Decisions

### QUAL-01: Remove Hardcoded Fallbacks
- **D-01:** Replace hardcoded fallback constants with configuration or project settings
- **D-02:** LABOR_RATE_FALLBACK (100000) → fail if missing rather than fallback
- **D-03:** MATERIAL_UNIT_COST_FALLBACK (100000) → use RAP pricing or fail
- **Recommendation:** Throw ValidationException instead of silent fallback to ensure data integrity

### QUAL-02: Risk Level Filter in Admin ProjectController
- **D-04:** Add risk_level filter parameter to index() method
- **D-05:** Support filtering by: low, medium, high, critical
- **D-06:** Default to showing all risk levels (no filter)

### QUAL-03: UUID Constraints on API Routes
- **D-07:** Add route model binding for UUID validation
- **D-08:** Return 404 for invalid UUID format (not 500)
- **D-09:** Use Laravel's implicit route binding

### ARCH-01: User Model hasRole Method
- **D-10:** Already resolved - trait alias protects Spatie's hasRole method
- **D-11:** Custom hasRole accepts projectId parameter for future project-scoped roles

### ARCH-02: Approval Flow Validation
- **D-12:** Validate approval flow exists before allowing daily report submit
- **D-13:** Return clear error: "No approval flow configured for this project"

### ARCH-03: COA Validation Error Messages
- **D-14:** Already has clear messages in findRequiredCoa method
- **D-15:** Message format: "Required COA [code] ([name]) is missing. Seed minimum COA first."

### Claude's Discretion
- Exact implementation approach for each change
- Test coverage requirements
- Whether to add logging for removed fallbacks

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Target Files
- `app/Domain/Finance/Services/AutoJournalFromDailyReportService.php` — QUAL-01
- `app/Http/Controllers/Admin/ProjectController.php` — QUAL-02
- `app/Models/User.php` — ARCH-01
- `routes/api.php` — QUAL-03
- `app/Domain/Approval/Services/DailyReportApprovalService.php` — ARCH-02

### Prior Phase Context
- `.planning/phases/04-test-coverage/04-CONTEXT.md` — Test patterns (Phase 4)
- `.planning/PROJECT.md` — Core value and constraints

</canonical_refs>

 code_context
## Existing Code Insights

### Reusable Assets
- AutoJournalFromDailyReportService already has detailed balance checking
- User model has trait composition pattern
- ProjectController already has filtering capability

### Established Patterns
- ValidationException for error messages
- Route model binding for UUID
- Trait alias for method override

### Integration Points
- Finance domain connects to DailyReport
- Approval domain connects to Project
- Admin controllers connect to ProjectPolicy

</code_context>

<specifics>
## Specific Ideas

No additional specific requirements — follow existing code patterns.

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 05-code-cleanup*
*Context gathered: 2026-04-18*