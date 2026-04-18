---
phase: 6
plan: 01
type: execute
wave: 1
depends_on: []
files_modified:
  - sbp-api/database/migrations/2026_04_18_000000_extend_activity_logs_for_audit.php
  - sbp-api/app/Domain/Master/Models/ActivityLog.php
  - sbp-api/app/Services/ActivityLogService.php
  - sbp-api/app/Observers/AuditObserver.php
  - sbp-api/app/Providers/AppServiceProvider.php
requirements_addressed: [AUDIT-01, AUDIT-02, AUDIT-03, AUDIT-04]
---

<objective>
Extend ActivityLog infrastructure with old/new values and create AuditObserver for automatic logging
</objective>

<read_first>
- sbp-api/app/Domain/Master/Models/ActivityLog.php (existing model to extend)
- sbp-api/app/Services/ActivityLogService.php (existing service to extend)
- sbp-api/app/Domain/Master/Models/Project.php (example model to observe)
- sbp-api/app/Providers/AppServiceProvider.php (where to register observer)
</read_first>

<action>
1. Create migration `2026_04_18_000000_extend_activity_logs_for_audit.php`:
   - Add column: `old_values` (json, nullable)
   - Add column: `new_values` (json, nullable)  
   - Add column: `ip_address` (string, nullable, max 45)
   - Add column: `user_agent` (text, nullable)

2. Update ActivityLog model (`sbp-api/app/Domain/Master/Models/ActivityLog.php`):
   - Add to fillable: old_values, new_values, ip_address, user_agent
   - Add casts: old_values => 'array', new_values => 'array'

3. Extend ActivityLogService (`sbp-api/app/Services/ActivityLogService.php`):
   - Add method: `logWithOldNew(string $action, string $module, ?string $referenceId, ?array $oldValues, ?array $newValues, ?string $description)`
   - The method should accept old_values and new_values as arrays, JSON encode for storage

4. Create AuditObserver (`sbp-api/app/Observers/AuditObserver.php`):
   - Implement `retrieved()`: skip (not needed for audit)
   - Implement `created($model)`: log create with new_values
   - Implement `updated($model)`: log update with old_values (getOriginal()) and new_values (getChanges())
   - Implement `deleted($model)`: log delete with old_values
   - Use `$model->getMorphClass()` for module/entity type
   - Capture IP from request()->ip() and user-agent from request()->userAgent()

5. Update AppServiceProvider (`sbp-api/app/Providers/AppServiceProvider.php`):
   - Import: use App\Observers\AuditObserver;
   - In `boot()` method, register observer:
     - Project::observe(AuditObserver::class);
     - DailyReport::observe(AuditObserver::class);
     - JournalEntry::observe(AuditObserver::class);
     - Vendor::observe(AuditObserver::class);
     - Material::observe(AuditObserver::class);
     - RAPHeader::observe(AuditObserver::class);
</action>

<acceptance_criteria>
- Migration runs without errors: `php artisan migrate`
- ActivityLog model has old_values, new_values, ip_address, user_agent in fillable array
- ActivityLogService has logWithOldNew method that accepts array old/new values
- AuditObserver created at sbp-api/app/Observers/AuditObserver.php
- AppServiceProvider registers AuditObserver for 6 models
- Test: Create a project via API, verify activity_log has old_values=null, new_values contains created fields
- Test: Update a project, verify activity_log has old_values and new_values populated
- Test: Delete a project, verify activity_log has old_values populated, action='delete'
</acceptance_criteria>

---
---
phase: 6
plan: 02
type: execute
wave: 2
depends_on: [01]
files_modified:
  - sbp-api/routes/api.php
  - sbp-api/app/Http/Controllers/Api/AuditLogController.php
  - sbp-api/app/Http/Resources/AuditLogResource.php
  - sbp-api/app/Models/User.php
requirements_addressed: [AUDIT-05, AUDIT-06]
---

<objective>
Create API endpoints for retrieving audit history
</objective>

<read_first>
- sbp-api/routes/api.php (existing route patterns)
- sbp-api/app/Http/Controllers/Api/ProjectController.php (example API controller)
- sbp-api/app/Http/Resources/AuditLogResource.php (create new resource)
- sbp-api/app/Domain/Master/Models/ActivityLog.php (model to query)
</read_first>

<action>
1. Create AuditLogController (`sbp-api/app/Http/Controllers/Api/AuditLogController.php`):
   - Method `index()`: 
     - Accept query params: entity_type, entity_id, user_id, start_date, end_date, per_page (default 20)
     - Use ActivityLog::query()->whereNotNull('reference_id')
     - Apply filters based on params
     - Order by created_at descending
     - Return paginated AuditLogResource collection
   - Method `show(ActivityLog $auditLog)`:
     - Return single AuditLogResource with full old/new values

2. Create AuditLogResource (`sbp-api/app/Http/Resources/AuditLogResource.php`):
   - Include: id, user_id, user_name (via relationship), action, module, reference_id
   - Include: old_values (array or null), new_values (array or null)
   - Include: ip_address, user_agent, created_at
   - Format dates as 'd F Y H:i:s' (Indonesian format)

3. Add routes to `sbp-api/routes/api.php`:
   ```php
   Route::middleware('auth:sanctum')->group(function () {
       Route::get('/audit-logs', [AuditLogController::class, 'index']);
       Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show']);
       Route::get('/projects/{project}/audit-log', [AuditLogController::class, 'projectHistory']);
   });
   ```

4. Add `projectHistory()` method to AuditLogController:
   - Accept Project $project
   - Filter by module='Project' AND reference_id=$project->id
   - Same filtering as index but scoped to project
</action>

<acceptance_criteria>
- GET /api/audit-logs returns paginated list with filters working
- GET /api/audit-logs?entity_type=Project filters correctly
- GET /api/audit-logs?start_date=2026-01-01&end_date=2026-12-31 filters by date range
- GET /api/audit-logs/{id} returns full old_values and new_values
- GET /api/projects/{id}/audit-log returns audit history for that project
- API returns proper JSON structure with AuditLogResource
- Test: Create audit log, call GET /api/audit-logs, verify it appears in results
</acceptance_criteria>

---
---
phase: 6
plan: 03
type: execute
wave: 2
depends_on: [01]
files_modified:
  - sbp-api/routes/web.php
  - sbp-api/app/Http/Controllers/Admin/AuditLogController.php
  - sbp-api/resources/views/admin/audit-logs/index.blade.php
  - sbp-api/resources/views/admin/audit-logs/show.blade.php
  - sbp-api/app/Livewire/Admin/AuditLogViewer.php
requirements_addressed: [AUDIT-07, AUDIT-08]
---

<objective>
Create admin UI for viewing audit logs with filters and detail view
</objective>

<read_first>
- sbp-api/routes/web.php (existing admin routes)
- sbp-api/app/Http/Controllers/Admin/ProjectController.php (example admin controller)
- sbp-api/resources/views/admin/ (existing blade templates)
- sbp-api/app/Livewire/ProjectSetupWizard.php (example Livewire component)
</read_first>

<action>
1. Create Admin AuditLogController (`sp-api/app/Http/Controllers/Admin/AuditLogController.php`):
   - Method `index()`: 
     - Accept query params for filtering
     - Load paginated ActivityLog with user relationship
     - Return view with data
   - Method `show(ActivityLog $auditLog)`:
     - Return view with audit log detail

2. Add routes to `sbp-api/routes/web.php`:
   ```php
   Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
       Route::get('/audit-logs', [Admin\AuditLogController::class, 'index'])->name('audit-logs.index');
       Route::get('/audit-logs/{auditLog}', [Admin\AuditLogController::class, 'show'])->name('audit-logs.show');
   });
   ```

3. Create blade view `sbp-api/resources/views/admin/audit-logs/index.blade.php`:
   - Page title: "Log Aktivitas"
   - Filter form: entity_type dropdown, user dropdown, date range inputs
   - Table with columns: Tanggal, Pengguna, Modul, Aksi, Deskripsi
   - Pagination at bottom
   - Each row links to show detail

4. Create blade view `sbp-api/resources/views/admin/audit-logs/show.blade.php`:
   - Show all audit log fields
   - Display old_values in formatted JSON (use <pre>)
   - Display new_values in formatted JSON
   - Show ip_address, user_agent, created_at
   - Back link to index

5. Ensure Indonesian date format (dd mmmm yyyy) for all dates:
   - Use Carbon::locale('id')->translatedFormat('d F Y H:i')
</action>

<acceptance_criteria>
- GET /admin/audit-logs returns the audit log viewer page
- Filter by entity_type works on admin page
- Filter by date range works on admin page
- Click on row goes to detail page showing old/new values
- Date format is Indonesian: "18 April 2026"
- Admin UI is accessible only to admin role
- Test: Navigate to /admin/audit-logs, verify table displays audit logs
</acceptance_criteria>

---