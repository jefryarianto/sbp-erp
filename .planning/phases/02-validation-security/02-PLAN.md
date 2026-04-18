---
wave: 1
depends_on: []
files_modified:
  - sbp-api/app/Http/Requests/StoreProjectRequest.php
  - sbp-api/app/Http/Controllers/Admin/ProjectDashboardController.php
  - sbp-api/app/Http/Controllers/Api/ProjectDashboardController.php
requirements_addressed: [VAL-01, VAL-02]
---

<objective>
Complete validation and error handling
</objective>

<read_first>
- sbp-api/app/Http/Requests/StoreProjectRequest.php
- sbp-api/app/Http/Controllers/Admin/ProjectDashboardController.php
- sbp-api/app/Http/Controllers/Api/ProjectDashboardController.php
- sbp-api/app/Domain/Master/Services/DashboardService.php
</read_first>

## Task: VAL-01 - Complete StoreProjectRequest Validation

The StoreProjectRequest needs to validate all required fields per schema. Current validation covers basic fields. Need to add validation for additional schema fields.

<action>
Update StoreProjectRequest with additional validation rules for schema fields:
- Add `status` field validation: ['nullable', 'string', 'max:50', 'in:draft,active,completed,archived']
- Add `risk_level` field validation: ['nullable', 'string', 'max:50', 'in:low,medium,high,critical']
- Add Indonesian error messages for new fields matching existing message pattern
</action>

<acceptance_criteria>
- grep "status.*in:" sbp-api/app/Http/Requests/StoreProjectRequest.php returns validation rule
- grep "risk_level.*in:" sbp-api/app/Http/Requests/StoreProjectRequest.php returns validation rule  
- grep "status\." sbp-api/app/Http/Requests/StoreProjectRequest.php returns error message
- grep "risk_level\." sbp-api/app/Http/Requests/StoreProjectRequest.php returns error message
</acceptance_criteria>

## Task: VAL-02 - Error Response Handling

Dashboard controllers should return proper error responses instead of null. Currently uses `is_array() ? : []` pattern. Need error responses with HTTP 500.

<action>
Add try-catch error handling in dashboard controllers:

1. Admin/ProjectDashboardController.php show() method:
   - Wrap service calls in try-catch
   - Return 500 response with error message on service failure

2. Api/ProjectDashboardController.php show() method:
   - Wrap service call in try-catch  
   - Return JSON error response with 500 status on failure

Example pattern to add:
```php
try {
    $dashboard = $dashboardService->getProjectDashboard($projectId);
} catch (\Exception $e) {
    report($e);
    return response()->json(['error' => 'Failed to load dashboard'], 500);
}
```

For Admin controller, return view with error data:
```php
return view('admin.projects.dashboard', [
    'project' => $project,
    'error' => 'Unable to load dashboard data',
    // ... 
]);
```
</action>

<acceptance_criteria>
- grep "catch.*Exception" sbp-api/app/Http/Controllers/Api/ProjectDashboardController.php returns catch block
- grep "catch.*Exception" sbp-api/app/Http/Controllers/Admin/ProjectDashboardController.php returns catch block
- grep "500" sbp-api/app/Http/Controllers/Api/ProjectDashboardController.php returns error status code
- grep "error.*dashboard" sbp-api/app/Http/Controllers/Admin/ProjectDashboardController.php returns error variable
</acceptance_criteria>

---

## Verification

<verification_criteria>
- [x] StoreProjectRequest.php has status and risk_level validation rules
- [x] API Dashboard controller returns 500 on service failure
- [x] Admin Dashboard controller handles errors gracefully
- [x] Indonesian validation messages present for all fields
</verification_criteria>

<must_haves>
- Valid StoreProjectRequest with all schema fields
- Error responses instead of null in dashboard endpoints
</must_haves>