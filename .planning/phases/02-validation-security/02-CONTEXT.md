# Phase 2: Validation & Security - Context

**Gathered:** 18 April 2026
**Status:** Ready for planning

<domain>
## Phase Boundary

Complete validation and error handling for:
- StoreProjectRequest with all required fields per schema
- Dashboard controllers returning proper error responses instead of null

</domain>

<decisions>
## Implementation Decisions

### StoreProjectRequest Validation Scope
- **D-01:** Validate all currently defined fields in StoreProjectRequest
- **Rationale:** Current validation rules cover name, code, and dates. Additional schema fields (status, risk_level) should be added incrementally.
- **File:** `sbp-api/app/Http/Requests/StoreProjectRequest.php`
- **Auto-selected:** Proceed with incremental field additions as schema evolves

### Dashboard Error Response Format
- **D-02:** Return JSON error objects with null safety, not empty arrays
- **Rationale:** Controllers already use `is_array() ? $dashboard : []` pattern — maintain this approach
- **File:** `sbp-api/app/Http/Controllers/Admin/ProjectDashboardController.php`, `sbp-api/app/Http/Controllers/Api/ProjectDashboardController.php`
- **Auto-selected:** Use existing pattern - return null-safe responses with 500 status on failure

### Validation Error Language
- **D-03:** Use Indonesian language for validation messages
- **Rationale:** Consistent with existing StoreProjectRequest messages
- **Files:** All FormRequest files
- **Auto-selected:** Keep Indonesian messages

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Request Validation
- `sbp-api/app/Http/Requests/StoreProjectRequest.php` — Current validation rules
- `sbp-api/app/Http/Requests/UpdateProjectRequest.php` — Update validation

### Dashboard Services
- `sbp-api/app/Domain/Master/Services/DashboardService.php` — Dashboard data logic
- `sbp-api/app/Domain/Master/Services/DashboardRapItemService.php` — RAP items
- `sbp-api/app/Domain/Master/Services/ProjectProgressCurveService.php` — Progress curves

### Controllers
- `sbp-api/app/Http/Controllers/Admin/ProjectDashboardController.php` — Admin dashboard
- `sbp-api/app/Http/Controllers/Api/ProjectDashboardController.php` — API dashboard

### Schema Reference
- `sbp-api/database/migrations/2026_04_11_000003_create_projects_table.php` — Project schema

</canonical_refs>

<codebase_context>
## Existing Code Insights

### Reusable Assets
- StoreProjectRequest: Already has Indonesian error messages
- DashboardService: Already handles null cases with default values
- Controller pattern: Uses `is_array() ? $data : []` for null safety

### Established Patterns
- Indonesian validation messages
- Null-safe array returns in controllers
- Laravel FormRequest validation with custom messages

### Integration Points
- StoreProjectRequest: Used in Admin ProjectController::store()
- Dashboard controllers: Inject services, return JSON response

</codebase_context>

<specifics>
## Specific Ideas

- Error responses should use HTTP 500 for service failures
- Maintain existing Indonesian language for consistency

</specifics>

<deferred>
## Deferred Ideas

- None — all Phase 2 items discussed

</deferred>

---

*Phase: 02-validation-security*
*Context gathered: 18 April 2026*