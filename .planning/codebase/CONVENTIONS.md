# Coding Conventions

**Analysis Date:** 2026-04-19

## Languages & Versions

**Primary:**
- PHP 8.3 - Laravel backend API and web server
- JavaScript (ES6+) - Frontend interactivity via Vite
- Blade Templates - Server-side rendering for admin UI

**Laravel:** 13.x (latest framework version)

## Code Style

**Formatter:** Laravel Pint 1.27 (PSR-12 compliant)
- Configured in `composer.json` as dev dependency
- No separate config file - uses Laravel defaults

**Indentation:** 4 spaces (enforced by Pint)

**Line Length:** 120 characters (Pint default)

## Naming Conventions

### File Naming

| Component | Pattern | Example |
|-----------|--------|---------|
| Models | PascalCase, singular | `User.php`, `Project.php` |
| Controllers | PascalCase, ends with Controller | `UserController.php` |
| Services | PascalCase, ends with Service | `DashboardService.php` |
| Requests | PascalCase, ends with Request | `CreateProjectRequest.php` |
| Migrations | `YYYY_MM_DD_HHMMSS_<name>.php` | `2026_04_11_000003_create_projects_table.php` |
| Livewire | PascalCase | `ProjectSetupWizard.php` |
| Blade | snake_case | `project_dashboard.blade.php` |
| Traits | PascalCase | `ProjectAuthorization.php` |

### Class Naming

| Type | Convention | Example |
|------|-----------|---------|
| Domain Models | `App\Domain\[Domain]\Models\[Entity]` | `App\Domain\Master\Models\Project` |
| Services | `App\Domain\[Domain]\Services\[Name]Service` | `App\Domain\Master\Services\DashboardService` |
| Controllers | `App\Http\Controllers\[Module]\[Name]Controller` | `App\Http\Controllers\Api\ProjectController` |
| Policies | `[Entity]Policy` | `ProjectPolicy` |
| Livewire | `App\Livewire\[Name]` | `App\Livewire\ProjectSetupWizard` |
| Traits | `App\Traits\[Name]` | `App\Traits\ProjectAuthorization` |

### Variable Naming

| Scope | Convention | Example |
|------|-----------|---------|
| Models/Properties | snake_case | `$projectId`, `$isActive` |
| Relationships | snake_case | `$this->hasMany()` |
| Local Variables | snake_case | `$dailyReport`, `$journalEntries` |
| Method Names | camelCase | `getProjectById()`, `calculateTotal()` |

## Database Schema Conventions

| Element | Convention | Example |
|---------|-----------|---------|
| Tables | snake_case, plural | `projects`, `journal_entries` |
| Columns | snake_case | `project_id`, `created_at` |
| Primary Keys | `id` (UUID) | `id` |
| Foreign Keys | `singular_id` | `project_id`, `user_id` |
| Indexes | `idx_<table>_<columns>` | `idx_projects_user_id` |
| Unique Constraints | Descriptive | `journal_entries_reference_source_unique` |

### UUID Implementation

**Pattern:** All models use `UsesUuidPrimaryKey` trait

```php
// app/Models/BaseModel.php
abstract class BaseModel extends Model
{
    use HasFactory;
    use UsesUuidPrimaryKey;
}
```

**Trait Location:** `app/Models/Concerns/UsesUuidPrimaryKey.php`

## Architecture Patterns

### Domain-Driven Design

**Structure:**
```
app/Domain/
  [BoundedContext]/
    Models/
    Services/
```
Bounded contexts: Approval, DailyReport, Finance, Inventory, Master, RAP

### Service Pattern

**Location:** `app/Domain/[Domain]/Services/`

**Characteristics:**
- Single responsibility classes
- No automatic database transactions (callers handle transactions)
- Return arrays or domain objects

```php
// app/Domain/Master/Services/DashboardService.php
class DashboardService
{
    public function getProjectDashboard(string $projectId): array
    {
        // business logic
        return $result;
    }
}
```

### Model Pattern

**Location:** `app/Domain/[Domain]/Models/`

**Base Model:** `App\Models\BaseModel`
- Uses `UsesUuidPrimaryKey` trait for UUID generation
- Uses Laravel `HasFactory` trait

```php
// app/Domain/Master\Models/Project.php
class Project extends BaseModel
{
    use HasFactory;
    protected $table = 'projects';
    
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
```

### Authorization Pattern

**Permissions:** Spatie Laravel Permission 7.3

```php
// In controller or service
$user->can('projects.view');
$user->can('projects.create');
```

**Project-Level Authorization:** Custom `ProjectAuthorization` trait

```php
// app/Traits/ProjectAuthorization.php
trait ProjectAuthorization
{
    public function canAccessProject(Project $project): bool
    {
        // implementation
    }
}
```

## Code Organization

### Directory Layout

```
app/
├── Actions/          # Laravel Actions
├── Console/         # Artisan commands
├── Domain/          # Bounded context models and services
│   ├── Master/      # Core entities (Project, User, Team)
│   ├── Finance/    # Journal, RAP
│   ├── DailyReport/
│   ├── Approval/
│   ├── Inventory/
│   └── RAP/
├── Events/
├── Http/
│   └── Controllers/
│       ├── Admin/  # Admin UI controllers
│       ├── Api/    # API controllers
│       └── Auth/  # Auth controllers
├── Jobs/
├── Listeners/
├── Livewire/       # Livewire components
│   ├── Admin/
│   └── *.php
├── Mail/
├── Models/          # Base models and cross-domain models
│   ├── Concerns/   # Traits
│   ├── Sanctum/
│   └── *.php (BaseModel, User, etc.)
├── Observers/
├── Policies/
├── Providers/
├── Services/        # Cross-domain services
└── Traits/        # Project-level traits
```

### Controllers Location

**API:** `app/Http/Controllers/Api/`

**Admin:** `app/Http/Controllers/Admin/`

**Auth:** `app/Http/Controllers/Auth/`

### Services Location

**Per Domain:** `app/Domain/[Domain]/Services/`

**Cross-Domain:** `app/Services/` (ActivityLog, Alert, RiskScoring, Benchmarking, PredictiveAnalytics)

### Models Location

**Domain Models:** `app/Domain/[Domain]/Models/`

**Cross-Domain Models:** `app/Models/` (User, BaseModel, ProjectSetupDraft, Team)

## Indentation & Formatting

**Indentation:** 4 spaces

**Line Length:** 120 characters

**Blank Lines:** Single blank line between logical blocks

**Use Statements:** Organized alphabetically within groups

## Commenting

**Philosophy:** Self-documenting code preferred

**When to Comment:**
- Complex business logic
- Non-obvious workarounds or calculations
- TODO/FIXME items (use descriptive messages)
- Public API methods (brief description)

**When NOT to Comment:**
- Obvious method purpose
- Self-explanatory code
- Property definitions

**Example:**
```php
/**
 * Get project dashboard metrics including cost, progress, and alerts.
 *
 * @return array<string, mixed>
 */
public function getProjectDashboard(string $projectId): array
```

## Error Handling

**Strategy:** Throw exceptions with meaningful messages

```php
throw new \InvalidArgumentException('Project ID is required for dashboard');
throw new \RuntimeException('Failed to balance journal entries');
```

**Validation:** Form Request classes

```php
// app/Http/Requests/Api/StoreProjectRequest.php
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

**Authorization:** Policy-based + Spatie permission checks

**Passwords:** Hashed using Laravel's `Hash` facade

## Database Transactions

**Pattern:** Wrap all financial writes in transactions

```php
DB::transaction(function () use ($data) {
    // all database writes here
});
```

**Journal Balance Validation:** Debits must equal credits

```php
if ($totalDebit !== $totalCredit) {
    throw new \RuntimeException('Journal does not balance');
}
```

## Livewire Components

**Location:** `app/Livewire/`

**Naming:** PascalCase, extending `Livewire\Component`

```php
class ProjectSetupWizard extends Component
{
    public int $currentStep = 1;
    public array $stepStatus = [1 => 'active', 2 => 'pending', 3 => 'pending'];
}
```

---

*Conventions analysis: 2026-04-19*