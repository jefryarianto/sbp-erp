# Architecture

**Analysis Date:** 2026-04-17

## Pattern Overview

**Overall:** Domain-Driven Design (DDD) with Laravel 11

**Key Characteristics:**
- Domain-driven organization with bounded contexts in `app/Domain/`
- Service layer pattern for business logic
- Transactional writes with database transactions
- UUID primary keys for all models
- Permission-based authorization using Spatie

## Layers

**Domain Layer:**
- Purpose: Business logic and entity definitions
- Location: `app/Domain/`
- Contains: Models, Services per domain (Approval, DailyReport, Finance, Inventory, Master, RAP)
- Depends on: `app/Models/BaseModel`
- Used by: Controllers, Services

**Models Layer:**
- Purpose: Base model with UUID primary keys and cross-domain models
- Location: `app/Models/`
- Contains: `BaseModel.php`, `User.php`, `ProjectSetupDraft.php`, `Concerns/`, `Sanctum/`
- Depends on: Laravel Eloquent
- Used by: Domain services, Controllers

**Services Layer:**
- Purpose: Cross-cutting business logic
- Location: `app/Services/`
- Contains: Activity logging, alert detection, project risk scoring, benchmarking, predictive analytics
- Depends on: Domain models
- Used by: Controllers, other services

**HTTP Layer:**
- Purpose: Request handling and response formatting
- Location: `app/Http/`
- Contains: Controllers (Admin/Api/Auth), Middleware, Requests, Resources
- Depends on: Domain layer
- Used by: Routes

**Presentation Layer:**
- Purpose: Blade templates and Livewire components
- Location: `resources/views/`, `app/Livewire/`
- Contains: `ProjectSetupWizard.php` (Livewire)
- Depends on: HTTP layer

## Data Flow

**API Request Flow:**

1. Request hits `routes/api.php` or `routes/web.php`
2. Middleware processes authentication (`auth:sanctum` or session auth) and permissions
3. Controller receives request, validates via Request classes
4. Controller calls Domain Services for business logic
5. Domain Services perform database operations within transactions
6. Services return models/data to Controller
7. Controller transforms via Resources (if API) and returns response

**Web Request Flow:**

1. Request hits `routes/web.php`
2. Session authentication and permission middleware
3. Controllers return Blade views or redirect

**Example: Daily Report Auto-Journal Flow:**
```
Api\DailyReportController::autoJournal()
  → AutoJournalFromDailyReportService::execute()
    → DB::transaction()
      → Load DailyReport with relations
      → Calculate equipment/labor/material costs
      → Create JournalEntry with balanced lines
      → Validate debit === credit
    → Return JournalEntry
```

## Key Abstractions

**BaseModel:**
- Purpose: Abstract model with UUID primary key
- Examples: `app/Domain/*/Models/*.php`
- Pattern: Extends Laravel Model, uses `UsesUuidPrimaryKey` trait

**Domain Services:**
- Purpose: Encapsulate complex business operations
- Examples: `app/Domain/Finance/Services/AutoJournalFromDailyReportService.php`, `app/Domain/Master/Services/DashboardService.php`
- Pattern: Single responsibility classes with transactional execute methods

**Traits:**
- Purpose: Shared behavior across models
- Examples: `app/Traits/ProjectAuthorization.php`, `app/Models/Concerns/UsesUuidPrimaryKey.php`
- Pattern: Laravel traits for authorization and ID generation

## Entry Points

**API Entry:**
- Location: `routes/api.php`
- Triggers: External API clients using Sanctum token auth
- Responsibilities: RESTful CRUD operations, daily report management, journal creation

**Web Entry:**
- Location: `routes/web.php`
- Triggers: Browser requests, authentication via session
- Responsibilities: Dashboard, project management, reports, PDF exports

**Console Entry:**
- Location: `routes/console.php`
- Triggers: Artisan commands, scheduled tasks
- Responsibilities: Background jobs, maintenance

**Authentication:**
- API: Laravel Sanctum (`auth:sanctum`)
- Web: Session-based with role middleware

## Error Handling

**Strategy:** Laravel exceptions with validation feedback

**Patterns:**
- `ValidationException` for input validation errors
- Transaction rollbacks on failures
- JSON responses for API errors
- Flash messages for web errors

## Cross-Cutting Concerns

**Logging:** Laravel logging facade (`Log::warning()` for fallbacks)

**Validation:** Form Request classes in `app/Http/Requests/Api/`

**Authentication:**
- Web: Session + role middleware (`EnsureUserRole`)
- API: Sanctum token-based

**Authorization:**
- Spatie permissions (`projects.view`, `projects.create`, etc.)
- Project-level authorization via `ProjectPolicy` and `ProjectAuthorization` trait
- Role hierarchy: super_admin > admin > project_manager > project_member > viewer

---

*Architecture analysis: 2026-04-17*