# AGENTS.md

- Follow the ERP blueprint in this repository as the primary source of truth.
- Prefer incremental, testable changes over large rewrites.
- Use UUID primary keys everywhere.
- Use Laravel 11 conventions.
- Keep core business rules in backend services/actions.
- Prefer Blade + Livewire for the first admin UI.
- All stock, journal, and approval writes must be transactional.
- Journal entries must always balance.
- Do not rename schema objects from the blueprint without explanation.
- Add tests for every non-trivial backend change.
- Here's the English translation of your sentence:
- All output language is Indonesian, and the date format uses dd mmmm yyyy, as well as 2 decimal places for numbers

<!-- GSD:project-start source:PROJECT.md -->
## Project

**SBP ERP**

SBP ERP is a construction project management ERP system built with Laravel 13 and Livewire. It provides comprehensive project tracking, financial journal management, daily reporting, RAP (Rencana Anggaran Proyek / Project Budget Plan), inventory tracking, and approval workflows for construction companies.

**Core Value:** Enable construction companies to manage projects end-to-end with integrated financial tracking, daily reporting, and budget management in a single system.

### Constraints

- **Stack**: Laravel 13 + Livewire + Blade — do not change without strong rationale
- **Database**: PostgreSQL required for production, UUID primary keys mandatory
- **Transactions**: All financial writes must be transactional with balance validation
- **Authorization**: Must use Spatie permissions + ProjectAuthorization trait
<!-- GSD:project-end -->

<!-- GSD:stack-start source:codebase/STACK.md -->
## Technology Stack

## Languages
- PHP 8.3 - Laravel backend API and web server
- JavaScript (ES6+) - Frontend interactivity via Vite
- Blade Templates - Server-side rendering for admin UI
## Runtime
- PHP 8.3+ (required by Laravel 13)
- Node.js 18+ (for Vite frontend build)
- Composer (PHP) - Lockfile: `composer.lock` present
- npm (JavaScript) - Lockfile: `package-lock.json` present
## Frameworks
- Laravel 11.x - Core PHP framework
- Laravel Sanctum 4.3 - API token authentication
- Livewire 4.x - Full-stack Blade components for admin UI
- Spatie Laravel Permission 7.3 - Role and permission management
- PHPUnit 12.x - Unit and feature testing
- Mockery 1.6 - Mocking library for tests
- FakerPHP 1.23 - Fake data generation
- Laravel Pint 1.27 - Code style fixer
- Laravel Pail 1.2.5 - Log tailing
- Vite 8.x - Frontend asset bundler
- Tailwind CSS 4.x - Utility-first CSS framework
- Laravel Vite Plugin 3.0 - Laravel integration for Vite
- Concurrently 9.x - Run multiple dev commands in parallel
## Key Dependencies
- barryvdh/laravel-dompdf 3.1 - PDF generation for reports
- dompdf/dompdf - Underlying PDF renderer
- doctrine/dbal 4.4 - Database abstraction layer for schema operations
- ramsey/uuid - UUID generation for primary keys
- nesbot/carbon - Date/time manipulation
- monolog/monolog - Logging framework
## Configuration
- Configuration via `.env` file
- Default environment: `local`
- Debug mode: enabled (APP_DEBUG=true)
- `config/database.php` - PostgreSQL (default), SQLite, MySQL, MariaDB, PostgreSQL, SQL Server support
- `config/cache.php` - Database cache driver (default), Redis, Memcached, DynamoDB options
- `config/queue.php` - Database queue (default), Redis, SQS, Beanstalkd options
- `config/filesystems.php` - Local storage (default), S3 cloud storage option
## Database
- PostgreSQL 14+ - Default production database
- Connection configured in `.env`:
- SQLite - Available for local dev (configured in `config/database.php`)
- Database cache driver (default)
- Redis support available
- Memcached support available
- Database queue driver (default)
- Redis support available for production
## Platform Requirements
- PHP 8.3+
- Node.js 18+
- PostgreSQL 14+ (or SQLite for minimal dev)
- Composer
- npm
- PHP 8.3+ with extensions: pdo, mbstring, xml, curl, json
- PostgreSQL 14+
- Redis (optional, for caching/queues)
- Web server: Nginx or Apache
<!-- GSD:stack-end -->

<!-- GSD:conventions-start source:CONVENTIONS.md -->
## Conventions

## Coding Standards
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
### Service Pattern
### Model Pattern
### Authorization Pattern
## Code Organization
### Controllers
### Services
### Models
### Resources
## Indentation & Formatting
## Commenting
- Complex business logic
- Non-obvious workarounds
- TODO/FIXME items
- Obvious method purpose
- Self-explanatory code
## Error Handling
## Security
## Database Transactions
<!-- GSD:conventions-end -->

<!-- GSD:architecture-start source:ARCHITECTURE.md -->
## Architecture

## Pattern Overview
- Domain-driven organization with bounded contexts in `app/Domain/`
- Service layer pattern for business logic
- Transactional writes with database transactions
- UUID primary keys for all models
- Permission-based authorization using Spatie
## Layers
- Purpose: Business logic and entity definitions
- Location: `app/Domain/`
- Contains: Models, Services per domain (Approval, DailyReport, Finance, Inventory, Master, RAP)
- Depends on: `app/Models/BaseModel`
- Used by: Controllers, Services
- Purpose: Base model with UUID primary keys and cross-domain models
- Location: `app/Models/`
- Contains: `BaseModel.php`, `User.php`, `ProjectSetupDraft.php`, `Concerns/`, `Sanctum/`
- Depends on: Laravel Eloquent
- Used by: Domain services, Controllers
- Purpose: Cross-cutting business logic
- Location: `app/Services/`
- Contains: Activity logging, alert detection, project risk scoring, benchmarking, predictive analytics
- Depends on: Domain models
- Used by: Controllers, other services
- Purpose: Request handling and response formatting
- Location: `app/Http/`
- Contains: Controllers (Admin/Api/Auth), Middleware, Requests, Resources
- Depends on: Domain layer
- Used by: Routes
- Purpose: Blade templates and Livewire components
- Location: `resources/views/`, `app/Livewire/`
- Contains: `ProjectSetupWizard.php` (Livewire)
- Depends on: HTTP layer
## Data Flow
```
```
## Key Abstractions
- Purpose: Abstract model with UUID primary key
- Examples: `app/Domain/*/Models/*.php`
- Pattern: Extends Laravel Model, uses `UsesUuidPrimaryKey` trait
- Purpose: Encapsulate complex business operations
- Examples: `app/Domain/Finance/Services/AutoJournalFromDailyReportService.php`, `app/Domain/Master/Services/DashboardService.php`
- Pattern: Single responsibility classes with transactional execute methods
- Purpose: Shared behavior across models
- Examples: `app/Traits/ProjectAuthorization.php`, `app/Models/Concerns/UsesUuidPrimaryKey.php`
- Pattern: Laravel traits for authorization and ID generation
## Entry Points
- Location: `routes/api.php`
- Triggers: External API clients using Sanctum token auth
- Responsibilities: RESTful CRUD operations, daily report management, journal creation
- Location: `routes/web.php`
- Triggers: Browser requests, authentication via session
- Responsibilities: Dashboard, project management, reports, PDF exports
- Location: `routes/console.php`
- Triggers: Artisan commands, scheduled tasks
- Responsibilities: Background jobs, maintenance
- API: Laravel Sanctum (`auth:sanctum`)
- Web: Session-based with role middleware
## Error Handling
- `ValidationException` for input validation errors
- Transaction rollbacks on failures
- JSON responses for API errors
- Flash messages for web errors
## Cross-Cutting Concerns
- Web: Session + role middleware (`EnsureUserRole`)
- API: Sanctum token-based
- Spatie permissions (`projects.view`, `projects.create`, etc.)
- Project-level authorization via `ProjectPolicy` and `ProjectAuthorization` trait
- Role hierarchy: super_admin > admin > project_manager > project_member > viewer
<!-- GSD:architecture-end -->

<!-- GSD:skills-start source:skills/ -->
## Project Skills

No project skills found. Add skills to any of: `.claude/skills/`, `.agents/skills/`, `.cursor/skills/`, or `.github/skills/` with a `SKILL.md` index file.
<!-- GSD:skills-end -->

<!-- GSD:workflow-start source:GSD defaults -->
## GSD Workflow Enforcement

Before using Edit, Write, or other file-changing tools, start work through a GSD command so planning artifacts and execution context stay in sync.

Use these entry points:
- `/gsd-quick` for small fixes, doc updates, and ad-hoc tasks
- `/gsd-debug` for investigation and bug fixing
- `/gsd-execute-phase` for planned phase work

Do not make direct repo edits outside a GSD workflow unless the user explicitly asks to bypass it.
<!-- GSD:workflow-end -->

<!-- GSD:profile-start -->
## Developer Profile

> Profile not yet configured. Run `/gsd-profile-user` to generate your developer profile.
> This section is managed by `generate-claude-profile` -- do not edit manually.
<!-- GSD:profile-end -->
