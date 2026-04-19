# Codebase Structure

**Analysis Date:** 19 April 2026

## Directory Layout

```
sbp-api/
├── app/
│   ├── Actions/              # (empty - for Laravel Stash pattern)
│   ├── Console/             # Console commands
│   ├── Domain/               # Domain-driven bounded contexts
│   │   ├── Approval/        # Approval workflow domain
│   │   ├── DailyReport/    # Daily reporting domain
│   │   ├── Finance/       # Financial journal domain
│   │   ├── Inventory/     # Inventory/stock domain
│   │   ├── Master/       # Core master data domain
│   │   └── RAP/          # Project budget (Rencana Anggaran Proyek)
│   ├── Events/              # Laravel event classes
│   ├── Http/
│   │   ├── Controllers/    # Request handlers
│   │   ├── Middleware/    # HTTP middleware
│   │   └── Requests/     # Form request classes
│   ├── Jobs/                # Laravel queue jobs
│   ├── Listeners/            # Event listeners
│   ├── Livewire/           # Full-stack Blade components
│   ├── Mail/               # Email classes
│   ├── Models/            # Base models and cross-domain models
│   ├── Observers/          # Eloquent observers
│   ├── Policies/          # Laravel policies
│   ├── Providers/         # Service providers
│   ├── Services/          # Cross-domain services
│   └── Traits/            # Shared traits
├── bootstrap/              # Application bootstrap
├── config/                # Configuration files
├── database/
│   ├── factories/         # Model factories
│   ├── migrations/       # Database migrations
│   └── seeders/         # Database seeders
├── public/                # Public assets
├── resources/
│   ├── css/              # Tailwind CSS
│   ├── js/               # Vite JavaScript
│   └── views/            # Blade templates
├── routes/
│   ├── api.php           # API routes (Sanctum)
│   ├── console.php       # Console routes
│   └── web.php          # Web routes (session auth)
├── storage/              # Logs, cache, etc.
├── tests/
│   ├── Feature/          # Feature tests
│   ├── Unit/            # Unit tests
│   └── TestCase.php     # Base test case
├── vendor/               # Composer dependencies
├── composer.json         # PHP dependencies
├── package.json         # Node dependencies
├── phpunit.xml         # PHPUnit configuration
└── vite.config.js       # Vite configuration
```

## Directory Purposes

### app/Domain/
**Purpose:** Domain-driven organization with bounded contexts.

Each domain folder contains:
- `Models/` - Domain entities
- `Services/` - Domain-specific services

```
app/Domain/Approval/       # Approval workflow management
app/Domain/DailyReport/    # Daily progress reporting
app/Domain/Finance/       # Journal entries and accounting
app/Domain/Inventory/     # Stock and mutations
app/Domain/Master/       # Projects, materials, equipment, teams
app/Domain/RAP/          # Project budget (RAP/Rencana Anggaran Proyek)
```

### app/Models/
**Purpose:** Base model and cross-domain models.

```
app/Models/
├── BaseModel.php                    # Abstract base with UUID ID
├── User.php                        # User entity with Spatie roles
├── Team.php                       # Team entity
├── ProjectSetupDraft.php          # Project setup wizard draft
├── Concerns/
│   └── UsesUuidPrimaryKey.php      # UUID primary key trait
└── Sanctum/                       # Personal access tokens
```

### app/Http/Controllers/
**Purpose:** Request handling separated by context.

```
app/Http/Controllers/
├── Admin/                         # Web/Blade controllers (14 files)
│   ├── AlertController.php
│   ├── AuditLogController.php
│   ├── ImportController.php
│   ├── MaterialController.php
│   ├── PermissionMatrixController.php
│   ├── ProjectController.php
│   ├── ProjectDashboardController.php
│   ├── ProjectDashboardPageController.php
│   ├── TeamController.php
│   ├── TeamMemberController.php
│   ├── UserController.php
│   ├── VendorController.php
│   ├── WebhookController.php
│   └── WeeklyPortfolioReportController.php
├── Api/                          # REST API controllers (20 files)
│   ├── AuthController.php
│   ├── AuditLogController.php
│   ├── DailyReportController.php
│   ├── DeprecationController.php
│   ├── EquipmentCategoryController.php
│   ├── EquipmentController.php
│   ├── ExportController.php
│   ├── ImportController.php
│   ├── JournalController.php
│   ├── LaborTypeController.php
│   ├── MaterialCategoryController.php
│   ├── MaterialController.php
│   ├── ProjectController.php
│   ├── ProjectDashboardController.php
│   ├── RAPController.php
│   ├── VersionController.php
│   ├── VendorController.php
│   ├── WebhookController.php
│   ├── WebhookDeliveryController.php
│   └── WebhookTestController.php
├── Auth/
│   └── LoginController.php
└── Controller.php               # Base controller
```

### app/Services/
**Purpose:** Cross-domain business services (not tied to specific domain).

```
app/Services/
├── ActivityLogService.php          # Activity logging
├── AlertDetectionService.php         # Alert/notification detection
├── ProjectActionPlanService.php   # Action plan generation
├── ProjectBenchmarkService.php   # Performance benchmarking
├── ProjectPredictiveRiskService.php  # Risk prediction
├── ProjectPriorityService.php    # Priority calculation
├── ProjectRecommendationService.php # Recommendations
├── ProjectRiskScoringService.php # Risk scoring
└── WebhookDispatcherService.php  # Webhook dispatch
```

### app/Livewire/
**Purpose:** Interactive Blade components.

```
app/Livewire/
├── Admin/
│   ├── ImportPreview.php
│   ├── NotificationBell.php
│   └── ProjectSetupWizard.php
└── (Admin subfolder contains UI components)
```

### app/Traits/
**Purpose:** Shared behavior across models.

```
app/Traits/
└── ProjectAuthorization.php    # Project-scoped authorization
```

### app/Policies/
**Purpose:** Laravel authorization policies.

```
app/Policies/
└── ProjectPolicy.php           # Project authorization policy
```

### app/Observers/
**Purpose:** Model lifecycle observers (empty or minimal).

### app/Events/
**Purpose:** Laravel events for decoupled logic.

### app/Listeners/
**Purpose:** Event listeners.

### app/Jobs/
**Purpose:** Queue jobs.

### app/Mail/
**Purpose:** Email classes.

### app/Console/
**Purpose:** Console commands (kernel, etc.).

### app/Providers/
**Purpose:** Service providers for dependency injection.

## Key File Locations

### Entry Points
- `routes/api.php` - API endpoints (Sanctum token auth)
- `routes/web.php` - Web routes (session auth)
- `routes/console.php` - Console/scheduled tasks

### Configuration
- `config/database.php` - Database configuration
- `config/app.php` - Application config
- `config/permission.php` - Spatie permissions config

### Core Models
- `app/Models/BaseModel.php` - Base model with UUID
- `app/Models/User.php` - User with roles
- `app/Domain/Master/Models/Project.php` - Project entity

### Domain Services
- `app/Domain/Finance/Services/AutoJournalFromDailyReportService.php` - Auto-generate journals
- `app/Domain/Master/Services/DashboardService.php` - Dashboard data
- `app/Services/ProjectRiskScoringService.php` - Risk scoring

## Naming Conventions

### Files
| Component | Pattern | Example |
|-----------|--------|---------|
| Domain Models | PascalCase, singular | `Project.php`, `JournalEntry.php` |
| Domain Services | PascalCase, ends with Service | `DashboardService.php`, `ImportService.php` |
| Controllers | PascalCase, ends with Controller | `ProjectController.php` |
| Livewire | PascalCase | `ProjectSetupWizard.php` |
| Blade Views | snake_case.blade.php | `project_dashboard.blade.php` |
| Migrations | `YYYY_MM_DD_HHMMSS_<name>.php` | `2026_04_17_123400_create_projects_table.php` |

### Directories
| Type | Pattern | Example |
|------|---------|---------|
| Domain Contexts | PascalCase | `Finance/`, `DailyReport/` |
| Services/Models subfolders | PascalCase | `Services/`, `Models/` |
| HTTP Controllers | PascalCase | `Admin/`, `Api/` |

### Database
| Element | Pattern | Example |
|---------|---------|---------|
| Tables | snake_case, plural | `projects`, `journal_entries` |
| Columns | snake_case | `project_id`, `created_at` |
| Primary Keys | `id` (UUID) | `id` |
| Foreign Keys | `singular_id` | `project_id` |

## Where to Add New Code

### New Feature (Domain-Driven)
1. **Domain Logic:** `app/Domain/[Context]/`
   - New model: `app/Domain/[Context]/Models/[Name].php`
   - New service: `app/Domain/[Context]/Services/[Name]Service.php`

2. **HTTP Handler:** `app/Http/Controllers/[Context]/[Name]Controller.php`

3. **Route:**
   - API: `routes/api.php`
   - Web: `routes/web.php`

4. **View:** `resources/views/[context]/[name].blade.php`

5. **Test:** `tests/Feature/[Context]/` or `tests/Unit/`

### New Component/Module
- Core module: `app/Domain/Master/`
- Finance module: `app/Domain/Finance/`
- Reporting module: `app/Domain/DailyReport/`

### Utilities
- Cross-domain service: `app/Services/[Name]Service.php`
- Shared trait: `app/Traits/[Name].php`
- Helper functions: `app/Helpers/` (if needed)

### New Permission/Permission Check
1. Add permission to seeder: `database/seeders/PermissionSeeder.php`
2. Use in route: `->middleware('permission:name.create')`
3. Use in controller: `$this->authorize('name', $model)`

### Adding New API Endpoint
1. Create controller: `app/Http/Controllers/Api/[Name]Controller.php`
2. Add route: `routes/api.php`
3. Add to appropriate version group: `Route::prefix('v1')`

---

*Structure analysis: 19 April 2026*