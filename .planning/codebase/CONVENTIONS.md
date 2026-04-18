# Conventions

**Analysis Date:** 2026-04-17

## Coding Standards

**PHP Version:** 8.3

**Laravel Version:** 13.x

**Code Style:** Laravel Pint (PSR-12 compliant)

**Tools:**
- php-cs-fixer: Not configured (Pint used for formatting)
- Pint: Configured in `composer.json` as dev dependency

## Naming Conventions

### File Naming

| Component | Pattern | Example |
|-----------|--------|---------|
| Models | PascalCase, singular | `User.php`, `Project.php` |
| Controllers | PascalCase, ends with Controller | `UserController.php` |
| Services | PascalCase, ends with Service | `DashboardService.php` |
| Requests | PascalCase, ends with Request | `CreateProjectRequest.php` |
| Migrations | `YYYY_MM_DD_HHMMSS_<name>.php` | `2026_04_17_123400_create_projects_table.php` |
| Livewire | PascalCase | `ProjectSetupWizard.php` |
| Blade | snake_case | `project_dashboard.blade.php` |

### Class Naming

| Type | Convention | Example |
|------|-----------|---------|
| Domain Models | `App\Domain\[Domain]\Models\[Entity]` | `App\Domain\Master\Models\Project` |
| Services | `App\Domain\[Domain]\Services\[Name]Service` | `App\Domain\Master\Services\DashboardService` |
| Controllers | `App\Http\Controllers\[Module]\[Name]Controller` | `App\Http\Controllers\Api\DailyReportController` |
| Policies | `[Entity]Policy` | `ProjectPolicy` |

### Variable Naming

| Scope | Convention | Example |
|------|-----------|---------|
| Models/Properties | snake_case | `$projectId`, `$isActive` |
| Relationships | snake_case | `$this->hasMany()` |
| Local Variables | snake_case | `$dailyReport`, `$journalEntries` |

### Database Schema

| Element | Convention | Example |
|---------|-----------|---------|
| Tables | snake_case, plural | `projects`, `journal_entries` |
| Columns | snake_case | `project_id`, `created_at` |
| Primary Keys | `id` (UUID) | `id` |
| Foreign Keys | `singular_id` | `project_id` |
| Indexes | `idx_<table>_<columns>` | `idx_projects_user_id` |

## Architecture Patterns

### Domain-Driven Design

**Structure:**
```
app/Domain/
  [BoundedContext]/
    Models/
    Services/
    Resources/
    Requests/
    Enums/
```

### Service Pattern

**Pattern:** Transactional service methods

```php
class DashboardService
{
    public function execute(array $data): array
    {
        return DB::transaction(function () use ($data) {
            // business logic
            return $result;
        });
    }
}
```

### Model Pattern

**Base Model:** All domain models extend `App\Models\BaseModel`

```php
class Project extends BaseModel
{
    use UsesUuidPrimaryKey;
    // domain implementation
}
```

### Authorization Pattern

**Permission-Based:** Spatie permissions

```php
// In controller
$user->can('projects.view');

// Policy-based
$this->authorize('view', $project);
```

## Code Organization

### Controllers

**Location:** `app/Http/Controllers/[Module]/`

**Organization:** Grouped by feature (Api/, Admin/, Auth/)

### Services

**Location:** `app/Domain/[Domain]/Services/`

**Organization:** Per domain, single class per file

### Models

**Location:** `app/Domain/[Domain]/Models/`

**Organization:** Per bounded context

### Resources

**Location:** `app/Domain/[Domain]/Resources/`

**Organization:** API transformation per entity

## Indentation & Formatting

**Indentation:** 4 spaces (enforced by Pint)

**Line Length:** 120 characters (Pint default)

**Blank Lines:** Single blank line between logical blocks

## Commenting

**Philosophy:** Self-documenting code preferred

**When to Comment:**
- Complex business logic
- Non-obvious workarounds
- TODO/FIXME items

**When NOT to Comment:**
- Obvious method purpose
- Self-explanatory code

## Error Handling

**Strategy:** Exceptions with meaningful messages

```php
throw new \InvalidArgumentException('Project ID is required');
```

**Validation:** Form Request classes

```php
public function rules(): array
{
    return [
        'name' => ['required', 'string', 'max:255'],
    ];
}
```

## Security

**No Secrets in Code:** Use `.env` for sensitive data

**Input Sanitization:** Laravel validation

**Authorization:** Policy-based + permission checks

## Database Transactions

**Pattern:** Always wrap writes in transactions

```php
DB::transaction(function () use ($data) {
    // all database writes here
});
```

**Balance Validation:** Journal entries must balance (debit === credit)

---

*Conventions analysis: 2026-04-17*