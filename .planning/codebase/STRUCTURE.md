# Codebase Structure

**Analysis Date:** 2026-04-17

## Directory Layout

```
sbp-api/
├── app/
│   ├── Actions/
│   ├── Console/
│   ├── Domain/
│   │   ├── Approval/
│   │   ├── DailyReport/
│   │   ├── Finance/
│   │   ├── Inventory/
│   │   ├── Master/
│   │   └── RAP/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   ├── Requests/
│   │   └── Resources/
│   ├── Livewire/
│   ├── Mail/
│   ├── Models/
│   ├── Policies/
│   ├── Providers/
│   ├── Services/
│   └── Traits/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── public/
├── resources/
├── routes/
├── storage/
├── tests/
└── vendor/
```

## Directory Purposes

**app/Domain:**
- Purpose: Domain-driven business logic organized by bounded context
- Contains: Models and Services per domain
- Key files:
  - `app/Domain/Approval/Models/Approval.php`
  - `app/Domain/Finance/Models/JournalEntry.php`
  - `app/Domain/Master/Models/Project.php`
  - `app/Domain/RAP/Models/RAPHeader.php`
  - `app/Domain/DailyReport/Models/DailyReport.php`

**app/Http/Controllers:**
- Purpose: Request handling organized by interface (API/Admin/Auth)
- Contains:
  - `Api/` - REST API controllers
  - `Admin/` - Web dashboard controllers
  - `Auth/` - Login/logout controllers
- Key files:
  - `app/Http/Controllers/Api/DailyReportController.php`
  - `app/Http/Controllers/Admin/ProjectDashboardController.php`

**app/Services:**
- Purpose: Cross-cutting business services and analytics
- Contains: Alert detection, risk scoring, benchmarking, recommendations
- Key files:
  - `app/Services/AlertDetectionService.php`
  - `app/Services/ProjectRiskScoringService.php`

**app/Models:**
- Purpose: Core models and shared model concerns
- Contains: BaseModel, User, Concerns, Sanctum
- Key files:
  - `app/Models/BaseModel.php` - Abstract base with UUID
  - `app/Models/User.php` - Auth and authorization
  - `app/Models/Concerns/UsesUuidPrimaryKey.php`

**app/Traits:**
- Purpose: Reusable behavior
- Contains: `ProjectAuthorization.php` - Project-level auth logic

**app/Policies:**
- Purpose: Authorization policies
- Contains: `ProjectPolicy.php` - Project access control

**database/migrations:**
- Purpose: Schema definitions
- Contains: User roles, projects, materials, equipment, RAP, daily reports, journal entries, approvals, stocks

**routes:**
- `routes/api.php` - REST API routes with Sanctum auth
- `routes/web.php` - Web dashboard routes with session auth
- `routes/console.php` - Artisan commands

## Key File Locations

**Entry Points:**
- `bootstrap/app.php` - Laravel 11 application bootstrap with middleware configuration
- `public/index.php` - Web entry
- `artisan` - CLI entry

**Configuration:**
- `config/app.php` - Application config (timezone: UTC, locale: en)
- `config/database.php` - Database connections
- `config/auth.php` - Authentication guards
- `config/permission.php` - Spatie permissions config

**Core Logic:**
- Domain models: `app/Domain/*/Models/`
- Domain services: `app/Domain/*/Services/`
- Application services: `app/Services/`

**Testing:**
- `tests/` - Unit and feature tests

## Naming Conventions

**Files:**
- PascalCase: `DailyReportController.php`, `ProjectAuthorization.php`
- Model tables: Snake case plural (`projects`, `daily_reports`)

**Directories:**
- PascalCase for domains: `app/Domain/Finance/`
- camelCase for subdirectories: `app/Http/Controllers/Api/`

**Classes:**
- Controller: `{Entity}Controller.php`
- Model: `{Entity}.php`
- Service: `{Purpose}Service.php`
- Request: `Store{Entity}Request.php`
- Policy: `{Entity}Policy.php`

## Where to Add New Code

**New Domain Module:**
- Create `app/Domain/{Module}/Models/` and `app/Domain/{Module}/Services/`
- Add migrations to `database/migrations/`

**New API Endpoint:**
- Add routes to `routes/api.php`
- Create controller in `app/Http/Controllers/Api/`
- Create Request validation in `app/Http/Requests/Api/`
- Add Resource transformation in `app/Http/Resources/`

**New Web Dashboard Page:**
- Add routes to `routes/web.php`
- Create controller in `app/Http/Controllers/Admin/`
- Create Blade view in `resources/views/`

**New Business Logic Service:**
- Domain logic: `app/Domain/{Module}/Services/`
- Cross-domain logic: `app/Services/`

**New Permission:**
- Add to `database/seeders/PermissionSeeder.php`
- Use in middleware or policy

## Special Directories

**app/Livewire:**
- Purpose: Livewire components for reactive UI
- Contains: `ProjectSetupWizard.php`
- Generated: No
- Committed: Yes

**database/seeders:**
- Purpose: Initial data population
- Key files: `PermissionSeeder.php`, `RoleSeeder.php`, `AdminUserSeeder.php`, `MinimumFinanceCoaSeeder.php`

**storage:**
- Purpose: Logs, caches, compiled views
- Generated: Yes
- Committed: No (in .gitignore)

---

*Structure analysis: 2026-04-17*