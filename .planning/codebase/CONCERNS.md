# Codebase Concerns

**Analysis Date:** 17 April 2026

## Tech Debt

### 1. Incomplete Authorization in Admin Routes
- **Issue:** Admin `ProjectController` has authorization commented out with TODO
- **Files:** `app/Http/Controllers/Admin/ProjectController.php` (line 17)
- **Impact:** Any authenticated user can access project CRUD without proper permission checks
- **Fix approach:** Uncomment `$this->authorizeResource(Project::class, 'project');` and ensure policies are registered

### 2. Inconsistent Domain Structure
- **Issue:** Services scattered in both `app/Services/` and `app/Domain/*/Services/`
- **Files:**
  - `app/Services/` (6 services)
  - `app/Domain/Master/Services/` (10 services)
  - `app/Domain/*/Services/` (3 services)
- **Impact:** Makes code harder to navigate; unclear ownership boundaries
- **Fix approach:** Consolidate all domain services under `app/Domain/*/Services/`

### 3. Large Service Classes
- **Issue:** Some services exceed 200 lines, violating single responsibility
- **Files:**
  - `app/Domain/Master/Services/DashboardService.php` (348 lines)
  - `app/Domain/Master/Services/PortfolioDashboardService.php` (257 lines)
  - `app/Domain/Master/Services/DashboardRapItemService.php` (224 lines)
- **Impact:** Harder to test, maintain, and debug
- **Fix approach:** Extract focused sub-services for each dashboard type

### 4. Hardcoded Fallback Values in Auto Journal
- **Issue:** Service uses hardcoded fallback values instead of failing loudly
- **Files:** `app/Domain/Finance/Services/AutoJournalFromDailyReportService.php`
  - `LABOR_RATE_FALLBACK = 100000` (line 16)
  - `MATERIAL_UNIT_COST_FALLBACK = 100000` (line 17)
- **Impact:** Silently produces incorrect journal entries when master data is missing
- **Fix approach:** Remove fallbacks; require complete RAP/equipment/labor data before allowing auto-journal

### 5. Commented-Out Risk Level Filter
- **Issue:** Filtering by risk level is commented out with note to add later
- **Files:** `app/Http/Controllers/Admin/ProjectController.php` (lines 35-40)
- **Impact:** Cannot filter projects by risk level in admin UI
- **Fix approach:** Implement relationship and uncomment filter code

### 6. Inconsistent Route Key Types
- **Issue:** Some routes use UUID pattern, others implicit int
- **Files:**
  - `routes/web.php` (line 73): `->whereUuid('project')`
  - `routes/api.php`: No UUID constraints on `{project}` parameters
- **Impact:** Potential ID enumeration vulnerabilities
- **Fix approach:** Add `->whereUuid('project')` to all API routes

## Security Considerations

### 1. Overly Permissive Form Request Authorization
- **Issue:** Multiple API form requests return `true` for `authorize()` without actual checks
- **Files:**
  - `app/Http/Requests/Api/StoreProjectRequest.php` (line 11)
  - `app/Http/Requests/Api/StoreDailyReportRequest.php` (line 12)
  - `app/Http/Requests/Api/StoreMaterialRequest.php` (line 11)
  - `app/Http/Requests/Api/StoreRAPHeaderRequest.php` (similar)
- **Impact:** Any authenticated API client can create resources without ownership validation
- **Fix approach:** Implement proper `authorize()` checks using policies or custom logic

### 2. Missing Ownership Validation in API Controllers
- **Issue:** API controllers don't verify user owns/has access to resource before mutations
- **Files:**
  - `app/Http/Controllers/Api/ProjectController.php`
  - `app/Http/Controllers/Api/RAPController.php`
  - `app/Http/Controllers/Api/MaterialController.php`
- **Impact:** Users can modify/delete resources they don't own
- **Fix approach:** Add ownership checks using policy gates

### 3. Incomplete API Validation for Project Creation
- **Issue:** `StoreProjectRequest` only validates name and created_by, missing critical fields
- **Files:** `app/Http/Requests/Api/StoreProjectRequest.php` (lines 19-22)
- **Current rules:**
  ```php
  'name' => ['required', 'string', 'max:100'],
  'created_by' => ['required', 'uuid', 'exists:users,id'],
  ```
- **Missing:** location, city, province, start_date, end_date, contract_value, status
- **Impact:** Incomplete project data can be created; inconsistent with database schema
- **Fix approach:** Add all required fields per `projects` table migration

### 4. Auth Token Security
- **Issue:** No token expiration or scopes configured
- **Files:** `app/Http/Controllers/Api/AuthController.php` (line 38)
- **Current:** `$user->createToken($credentials['device_name'] ?? 'api-client')`
- **Impact:** Tokens live forever; no way to revoke or limit scope
- **Fix approach:** Configure token abilities/scopes in Sanctum

## Known Bugs

### 1. Null Returns in Dashboard
- **Issue:** Methods return null without explanation
- **Files:**
  - `app/Http/Controllers/Admin/ProjectDashboardController.php` (lines 122, 131, 138)
- **Impact:** Inconsistent response types; potential type errors in consuming code
- **Fix approach:** Return empty collections or proper error responses

### 2. User Role Check Conflict
- **Issue:** `User` model overrides `hasRole` method, potential conflicts with Spatie trait
- **Files:** `app/Models/User.php` (lines 75-88)
- **Impact:** The wrapper method may hide Spatie trait bugs or cause unexpected behavior
- **Fix approach:** Remove wrapper; use trait method directly

### 3. Missing is_active Check on User Login
- **Issue:** Login doesn't verify user `is_active` flag
- **Files:**
  - `app/Http/Controllers/Api/AuthController.php`
  - `app/Http/Controllers/Auth/LoginController.php`
- **Impact:** Inactive users can still authenticate
- **Fix approach:** Add `->where('is_active', true)` to auth queries

## Performance Bottlenecks

### 1. Missing Database Indexes
- **Issue:** No explicit indexes on frequently queried columns
- **Potential gaps:**
  - `daily_reports.project_id` + `report_date` (composite index needed)
  - `journal_entries.reference_id` + `reference_type`
  - `project_user.user_id` (for assignment lookups)
- **Impact:** Slow queries as data grows
- **Fix approach:** Add migration for missing indexes

### 2. Missing Eager Loading in Some Queries
- **Issue:** Some relationships loaded implicitly
- **Files:** `app/Http/Controllers/Admin/ProjectController.php` (line 23)
  - Only loads `'creator'`, not other common relationships
- **Impact:** N+1 query problems on list pages
- **Fix approach:** Use query debugging to identify and fix

### 3. Large Dashboards Load All Data
- **Issue:** Dashboard services compute all metrics in single request
- **Files:** `app/Domain/Master/Services/DashboardService.php`
- **Impact:** Slow page loads for projects with many daily reports
- **Fix approach:** Implement pagination or cached snapshots

## Fragile Areas

### 1. Approval Flow Assumption
- **Issue:** Assumes exactly one ApprovalFlow for 'daily_report' module
- **Files:** `app/Domain/Approval/Services/DailyReportApprovalService.php` (lines 25-33)
- **Why fragile:** Creating approval without configured flow throws unclear error
- **Safe modification:** Validate flow exists before allowing submit
- **Test coverage:** Need test for missing flow scenario

### 2. Journal Balance Validation
- **Issue:** Balance check happens after all lines created (side effect)
- **Files:** `app/Domain/Finance/Services/AutoJournalFromDailyReportService.php` (lines 142-146)
- **Why fragile:** Failed balance throws error but already created journal lines
- **Safe modification:** Validate totals before creating lines; use savepoints
- **Test coverage:** Need test for unbalanced scenarios

### 3. COA Dependency
- **Issue:** Auto-journal requires specific COA codes to exist
- **Files:** `app/Domain/Finance/Services/AutoJournalFromDailyReportService.php` (lines 292-303)
- **Why fragile:** Without seeded COA, auto-journal always fails
- **Safe modification:** Clear error message; document seed requirement

## Scaling Limits

### 1. Default SQLite Database
- **Current capacity:** Limited to single concurrent writer
- **Limit:** No true concurrency; locking issues at scale
- **Scaling path:** Migrate to MySQL/PostgreSQL in production

### 2. No API Rate Limiting
- **Current capacity:** Unlimited (default Laravel limits apply)
- **Limit:** No per-user or per-endpoint rate limits
- **Scaling path:** Implement Laravel middleware rate limits

### 3. Session-Driven Auth
- **Current:** Web routes use session; API uses Sanctum tokens
- **Limit:** Session config may need tuning for high load
- **Scaling path:** Consider token-only auth; use Redis for sessions

## Test Coverage Gaps

### 1. No Tests for Critical Services
- **Files:** `app/Domain/Finance/Services/AutoJournalFromDailyReportService.php`
- **What's not tested:** Balance checking, duplicate prevention, COA validation
- **Risk:** Silent data corruption if logic breaks
- **Priority:** HIGH

### 2. No Tests for Approval Flow Edge Cases
- **Files:** `app/Domain/Approval/Services/DailyReportApprovalService.php`
- **What's not tested:** Multiple approvals, re-submit after reject, concurrent approval
- **Risk:** Incorrect approval state
- **Priority:** HIGH

### 3. Authorization Policy Tests
- **Files:** `app/Policies/ProjectPolicy.php`
- **What's not tested:** All permission combinations with project assignments
- **Risk:** Unauthorized access
- **Priority:** HIGH

## Missing Critical Features

### 1. No Audit Trail for Changes
- **Problem:** Projects have no built-in change tracking beyond activity log
- **Blocks:** Compliance requirements, change history
- **Recommendation:** Add temporal tables or model events

### 2. No API Versioning
- **Problem:** All endpoints under `/api/v1` but no versioning strategy
- **Blocks:** Backward-incompatible changes
- **Recommendation:** Implement API resource versioning

### 3. No Webhook / Event System
- **Problem:** No event dispatching for external systems
- **Blocks:** Real-time integrations, third-party sync
- **Recommendation:** Add Laravel events for key domain actions

### 4. No Data Export Validation
- **Problem:** PDF/Excel exports skip validation layer
- **Blocks:** Exporting invalid data without detection
- **Recommendation:** Add service layer validation before export

---

*Concerns audit: 17 April 2026*