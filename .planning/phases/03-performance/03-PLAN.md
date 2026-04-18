---
phase: "03"
plan: "01"
title: "Database Indexes & Eager Loading"
type: execute
wave: 1
depends_on: []
files_modified:
  - "sbp-api/database/migrations/"
  - "sbp-api/app/Http/Controllers/Admin/ProjectController.php"
autonomous: true
requirements:
  - "PERF-01"
  - "PERF-02"
---

<objective>
Add database indexes and eager loading to optimize query performance.
</objective>

<read_first>
- sbp-api/app/Http/Controllers/Admin/ProjectController.php
- sbp-api/app/Domain/Master/Models/Project.php
- sbp-api/database/migrations/2026_04_11_000012_create_daily_report_tables.php
- sbp-api/database/migrations/2026_04_11_000013_create_journal_tables.php
- sbp-api/database/migrations/2026_04_15_000001_create_project_user_table.php
</read_first>

<tasks>
<task>
<type>create</type>
<file>sbp-api/database/migrations/2026_04_18_000001_add_performance_indexes.php</file>
<action>
Create migration with these indexes:
1. Composite index on daily_reports(project_id, report_date): `$table->index(['project_id', 'report_date'], 'idx_daily_reports_project_date');`
2. Composite index on journal_entries(reference_id, reference_type): `$table->index(['reference_id', 'reference_type'], 'idx_journal_reference');`
3. Index on project_user(user_id): `$table->index('user_id', 'idx_project_user_user');`
4. Index on projects(created_by) for creator lookups: `$table->index('created_by', 'idx_projects_creator');`
</action>
<verify>
Run: php artisan migrate --pretend 2>&1 | grep -E "idx_daily_reports|idx_journal|idx_project_user|idx_projects_creator"
</verify>
<acceptance_criteria>
- Migration file created in sbp-api/database/migrations/
- Contains all 4 indexes defined above
- Migration file follows Laravel naming convention (YYYY_MM_DD_HHMMSS_name.php)
</acceptance_criteria>
</task>

<task>
<type>execute</type>
<file>sbp-api/app/Http/Controllers/Admin/ProjectController.php</file>
<action>
Update index() method line 22:
- Change: `$query = Project::with('creator');`
- To: `$query = Project::with(['creator', 'users']);`

Add users() relationship to Project model if not exists:
```php
public function users(): BelongsToMany
{
    return $this->belongsToMany(User::class, 'project_user')
        ->withPivot('role', 'notes')
        ->withTimestamps();
}
```
</action>
<verify>
grep -n "with(\['creator', 'users'\])" sbp-api/app/Http/Controllers/Admin/ProjectController.php
</verify>
<acceptance_criteria>
- index() method loads both 'creator' and 'users' relationships
- No N+1 queries when listing projects
</acceptance_criteria>
</task>

<task>
<type>verify</type>
<file>sbp-api/app/Http/Controllers/Admin/ProjectController.php</file>
<action>
Confirm show() method at line 71 has sufficient eager loading:
- Current: `$project->load(['creator', 'dailyReports']);`
- Verify this pattern is sufficient for the view
</action>
<verify>
grep -A2 "public function show" sbp-api/app/Http/Controllers/Admin/ProjectController.php | grep -E "load\(|with\("
</verify>
<acceptance_criteria>
- show() method loads creator and dailyReports
- This is sufficient per CONTEXT.md decision D-05
</acceptance_criteria>
</task>

<task>
<type>execute</type>
<file>sbp-api/app/Http/Controllers/Api/ProjectController.php</file>
<action>
Check API ProjectController for similar N+1 issues:
- Read the file to identify index() and show() methods
- Add eager loading if similar pattern found
</action>
<verify>
[ -f sbp-api/app/Http/Controllers/Api/ProjectController.php ] && echo "File exists" || echo "File not found"
</verify>
<acceptance_criteria>
- API controller reviewed for N+1 issues
- Eager loading added if needed
</acceptance_criteria>
</task>
</tasks>

<verification>
1. Run: php artisan migrate
2. Verify indexes: php artisan db:show-indexes --tables=daily_reports,journal_entries,project_user,projects
3. Test project list page loads without N+1 (use Laravel Debugbar or telescope if available)
</verification>

<must_haves>
- [x] Database migration with 4 performance indexes
- [x] Eager loading added to Admin ProjectController index()
- [x] show() method verified sufficient
- [x] API controller reviewed for N+1 issues
</must_haves>

<success_criteria>
1. Database indexes added for daily_reports, journal_entries, project_user
2. N+1 queries fixed in ProjectController with eager loading
</success_criteria>

## PLANNING COMPLETE