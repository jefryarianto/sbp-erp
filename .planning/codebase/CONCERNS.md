# Codebase Concerns

**Analysis Date:** 19 April 2026

## Tech Debt

### 1. Inconsistent Domain Structure
- **Issue:** Services scattered in both `app/Services/` and `app/Domain/*/Services/`
- **Files:**
  - `app/Services/` (6 services: ActivityLog, AlertDetection, ProjectActionPlan, ProjectBenchmark, ProjectPredictiveRisk, WebhookDispatcher)
  - `app/Domain/Master/Services/` (15+ services)
  - `app/Domain/*/Services/` (Approval, DailyReport, Finance, Inventory, RAP services)
- **Impact:** Makes code harder to navigate; unclear ownership boundaries
- **Fix approach:** Consolidate all domain services under `app/Domain/*/Services/`. Move `app/Services/` content to appropriate domain folders.

### 2. Large Service Classes
- **Issue:** Some services exceed 200+ lines, violating single responsibility principle
- **Files:**
  - `app/Domain/Master/Services/DashboardService.php` (348 lines)
  - `app/Domain/Master/Services/PortfolioDashboardService.php` (257 lines)
  - `app/Domain/Master/Services/DashboardRapItemService.php` (224 lines)
  - `app/Domain/Finance/Services/AutoJournalFromDailyReportService.php` (310 lines)
- **Impact:** Harder to test, maintain, and debug
- **Fix approach:** Extract focused sub-services for each dashboard type or concern. Split AutoJournalFromDailyReportService into smaller services.

### 3. Inconsistent Route Key Types
- **Issue:** Web routes use UUID constraints but API routes don't
- **Files:**
  - `routes/web.php` (lines 93-223): All use `->whereUuid('project')`, `->whereUuid('team')`, etc.
  - `routes/api.php`: No UUID constraints on route parameters like `{project}`, `{rapHeader}`
- **Impact:** Potential ID enumeration vulnerabilities in API
- **Fix approach:** Add `->whereUuid('project')` to all API routes with route model binding

### 4. Large Controller Methods
- **Issue:** Some controllers handle too many concerns
- **Files:** `app/Http/Controllers/Api/DailyReportController.php` - handles CRUD + work items + equipment + labor + material + stock + submit + approve + reject + auto-journal
- **Impact:** Hard to test, multiple responsibility violations
- **Fix approach:** Split into separate controllers per resource or use dedicated request handlers

### 5. Hardcoded Logic in Auto-Journal Service
- **Issue:** Service uses hardcoded COA codes (5101, 5102, 5103, etc.)
- **Files:** `app/Domain/Finance/Services/AutoJournalFromDailyReportService.php` (lines 16-21)
- **Impact:** Configuration locked in code; requires code change to modify COA mapping
- **Fix approach:** Move COA mappings to configuration or database table

### 6. Missing Indexes on Pivot Tables
- **Issue:** Pivot tables may lack composite indexes for common queries
- **Files:** `project_user`, `team_user` pivot tables
- **Impact:** Slow assignment lookups as users and projects grow
- **Fix approach:** Add migrations for `idx_project_user_user_id_project_id`, `idx_team_user_user_id_team_id`

## Security Considerations

### 1. Form Request Authorization Gaps
- **Issue:** Multiple API form requests return `true` for `authorize()` without actual permission checks
- **Files:**
  - `app/Http/Requests/Api/StoreProjectRequest.php` (line 11): `return true;`
  - `app/Http/Requests/Api/StoreDailyReportRequest.php` (line 12): `return true;`
  - `app/Http/Requests/Api/StoreMaterialRequest.php` (line 11): `return true;`
  - `app/Http/Requests/Api/StoreRAPHeaderRequest.php` (line 11): `return true;`
- **Impact:** Any authenticated user can create resources in any project, regardless of assignment
- **Fix approach:** Implement proper `authorize()` checks using policies or check project assignment via trait

### 2. Missing Ownership Validation in API Controllers
- **Issue:** API controllers don't verify user has access to resource before mutations
- **Files:**
  - `app/Http/Controllers/Api/RAPController.php`: No project ownership check
  - `app/Http/Controllers/Api/MaterialController.php` - no ownership check
  - `app/Http/Controllers/Api/DailyReportController.php` - minimal checks
- **Impact:** Users can modify/delete resources in projects they don't belong to
- **Fix approach:** Add ownership/access checks using `ProjectAuthorization` trait or policy gates before mutations

### 3. Incomplete API Validation
- **Issue:** `StoreProjectRequest` only validates minimal fields
- **Files:** `app/Http/Requests/Api/StoreProjectRequest.php` (lines 15-22)
- **Current rules:** `name`, `code`, `created_by`
- **Missing:** location, city, province, start_date, end_date, contract_value, status
- **Impact:** Incomplete project data can be created; may cause downstream issues
- **Fix approach:** Add all required fields per `projects` table migration

### 4. Session-Based Auth Without CSRF on API Routes
- **Issue:** API uses Sanctum but mix with session routes could have CSRF exposure
- **Files:** `routes/web.php` (session), `routes/api.php` (token)
- **Mitigation:** Sanctum token auth is separate from session CSRF; this is by design in Laravel
- **Recommendation:** Keep API-only endpoints under token auth, never session auth

### 5. Webhook Secret Validation
- **Issue:** Webhook delivery doesn't verify HMAC signature before processing
- **Files:** `app/Jobs/DeliverWebhookJob.php`
- **Impact:** Any request to webhook endpoint could trigger actions without verification
- **Fix approach:** Add signature verification in webhook job before processing payload

## Performance Bottlenecks

### 1. Missing Composite Indexes
- **Issue:** No explicit indexes on frequently queried column combinations
- **Missing indexes:**
  - `daily_reports.project_id` + `report_date` (composite index for dashboard queries)
  - `journal_entries.reference_id` + `reference_type` (for polymorphic lookups)
  - `project_user.user_id` (for assignment lookups)
  - `activity_logs.created_at` (for recent activity queries)
- **Impact:** Slow queries as data grows
- **Fix approach:** Add migration for missing indexes

### 2. Eager Loading Gaps
- **Issue:** Some queries load relationships implicitly (N+1 risk)
- **Files:** `app/Http/Controllers/Admin/ProjectController.php` (line 22-23)
  - Only loads `'creator'`, `'users'`, not other common relationships
- **Impact:** N+1 query problems on list pages with related data
- **Fix approach:** Add `$with` to models or explicit eager loading with query debugging

### 3. Dashboard Services Load All Data
- **Issue:** Dashboard services compute all metrics in single request
- **Files:** `app/Domain/Master/Services/DashboardService.php`
- **Impact:** Slow loads for projects with many daily reports
- **Fix approach:** Implement pagination, caching, or snapshot tables

### 4. No Query Result Caching
- **Issue:** Expensive queries run on every request
- **Impact:** Repeated computation for dashboard, portfolio views
- **Fix approach:** Implement cache with TTL for expensive queries; invalidate on data changes

## Known Bugs / Warnings

### 1. Approval Flow Assumption
- **Issue:** Assumes exactly one ApprovalFlow exists for 'daily_report' module
- **Files:** `app/Domain/Approval/Services/DailyReportApprovalService.php` (lines 25-33)
- **Why fragile:** Creating approval without configured flow throws unclear error
- **Safe modification:** Validate flow exists before allowing submit
- **Test coverage:** Needed for missing flow scenario

### 2. Journal Balance Validation Timing
- **Issue:** Balance check happens AFTER all lines created
- **Files:** `app/Domain/Finance/Services/AutoJournalFromDailyReportService.php` (lines 142-146)
- **Why fragile:** Failed balance throws error but journal entry already exists
- **Workaround in place:** Uses `DB::transaction()` for atomicity, rolls back on exception
- **Safe modification:** Validate totals before creating any lines; consider savepoints

### 3. COA Dependency for Auto-Journal
- **Issue:** Auto-journal requires specific COA codes to exist
- **Files:** `app/Domain/Finance/Services/AutoJournalFromDailyReportService.php` (lines 16-21, 298-309)
- **Required COAs:** 5101, 5102, 5103, 1202, 2191, 2102
- **Why fragile:** Without seeded COA, auto-journal always fails with unclear error
- **Workaround in place:** Clear error message: "Required COA is missing. Seed minimum COA first."
- **Documentation needed:** Document seed requirement

### 4. Null Returns Without Explanation
- **Issue:** Some controller methods return null without consistent pattern
- **Files:** Multiple places - return type inconsistencies
- **Impact:** Type errors in consuming code
- **Fix approach:** Return empty collections or proper JSON responses with consistent types

### 5. User Role Check Wrapper
- **Issue:** `User` model wraps Spatie's `hasRole` method
- **Files:** `app/Models/User.php` (lines 133-141)
- **Impact:** May hide trait behavior or cause unexpected results
- **Current state:** Wrapper explicitly calls `spatieHasRole()` - intentional for compatibility
- **Concern:** Could be simplified

## Fragile Areas

### 1. Import Services - No Transaction Rollback
- **Issue:** CSV imports process row by row without transaction
- **Files:** `app/Domain/Master/Services/ImportService.php`, `MaterialImportService.php`, `VendorImportService.php`, `ProjectImportService.php`
- **Why fragile:** Partial import can leave database in inconsistent state
- **Safe modification:** Wrap entire import in DB transaction
- **Test coverage:** Needed for failed row scenario

### 2. Stock Mutation - Race Conditions
- **Issue:** Stock check and update not atomic
- **Files:** `app/Domain/Inventory/Services/ApplyDailyReportMaterialUsageToStockService.php` (lines 25-44)
- **Why fragile:** Concurrent requests could overdraw stock
- **Mitigation in place:** Uses `lockForUpdate()` - prevents read-committed issues
- **Concern:** Under very high load, could still have contention

### 3. Livewire Component State
- **Issue:** ProjectSetupWizard maintains complex state
- **Files:** `app/Livewire/ProjectSetupWizard.php`
- **Why fragile:** Multi-step form state could diverge from database
- **Test coverage:** Needed for mid-step navigation, timeout scenarios

## Scaling Limits

### 1. Default Session Driver
- **Current:** Database sessions (configurable to Redis)
- **Limit:** Database sessions have limited concurrent write capacity
- **Scaling path:** Switch to Redis for high-traffic scenarios

### 2. Queue Driver
- **Current:** Database queue (default)
- **Limit:** Single worker bottleneck
- **Scaling path:** Switch to Redis/SQS for async job processing

### 3. Webhook Delivery
- **Current:** Jobs dispatched synchronously or to database queue
- **Limit:** Failed deliveries retry but no exponential backoff configured
- **Scaling path:** Add exponential backoff for production

### 4. No API Rate Limiting (Per-User)
- **Current:** Global throttle (60 per minute for v1)
- **Limit:** No per-endpoint or per-user granularity
- **Scaling path:** Implement custom rate limiters in `config/cache.php`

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

### 3. No Tests for Authorization Policies
- **Files:** `app/Policies/ProjectPolicy.php`, `app/Traits/ProjectAuthorization.php`
- **What's not tested:** All role + permission + project assignment combinations
- **Risk:** Unauthorized access
- **Priority:** HIGH

### 4. No Tests for Import Services
- **Files:** `app/Domain/Master/Services/*ImportService.php`
- **What's not tested:** Validation failures, duplicate detection, partial imports
- **Risk:** Data integrity issues
- **Priority:** MEDIUM

## Missing Critical Features

### 1. No API Resource Versioning Strategy
- **Problem:** Endpoints use `/api/v1/...` but no content negotiation
- **Current:** URL-based only (`/v1/`, `/v2/`)
- **Blocks:** Backward-incompatible changes in same version
- **Recommendation:** Add Accept header versioning for v2

### 2. No Audit Trail Beyond Activity Log
- **Problem:** Activity log exists but not comprehensive per-entity
- **Files:** `app/Services/ActivityLogService.php`, `app/Observers/AuditObserver.php`
- **Coverage:** Only models in `$modelsToObserve` list
- **Blocks:** Compliance requirements, full change history
- **Recommendation:** Add temporal tables for critical entities

### 3. No Data Validation Before Export
- **Problem:** PDF/Excel exports skip validation layer
- **Files:** `app/Domain/Finance/Services/Export/JournalEntryExportService.php`
- **Blocks:** Exporting invalid data without detection
- **Recommendation:** Add service layer validation before export

### 4. No Concurrency Limits on Critical Operations
- **Problem:** No distributed locks on concurrent operations
- **Affected:** Daily report submission, auto-journal, stock application
- **Current mitigation:** Row-level locking with `lockForUpdate()`
- **Recommendation:** Add app-level locks for distributed deployments

---

*Concerns audit: 19 April 2026*