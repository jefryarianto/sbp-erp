# Architecture

**Analysis Date:** 19 April 2026

## Pattern Overview

**Overall:** Domain-Driven Design (DDD) with Service Layer Pattern

**Key Characteristics:**
- Bounded contexts organized in `app/Domain/` (Master, Finance, DailyReport, Approval, Inventory, RAP)
- Domain models extend `BaseModel` which uses UUID primary keys
- Service layer encapsulates business logic (transactions, calculations, orchestration)
- Spatie permissions for authorization with custom `ProjectAuthorization` trait for project-scoped access control
- All financial writes must be transactional with balance validation

## Layers

### Domain Layer
- **Purpose:** Business logic and entity definitions organized by bounded context
- **Location:** `app/Domain/[Context]/`
- **Contains:** Models, Services for each domain (Approval, DailyReport, Finance, Inventory, Master, RAP)
- **Depends on:** `app/Models/BaseModel`
- **Used by:** Controllers, Services, Livewire components

```
app/Domain/
├── Approval/
│   ├── Models/
│   │   ├── Approval.php
│   │   ├── ApprovalFlow.php
│   │   └── ApprovalHistory.php
│   └── Services/
├── DailyReport/
│   ├── Models/
│   │   ├── DailyReport.php
│   │   ├── DailyReportEquipment.php
│   │   ├── DailyReportLabor.php
│   │   ├── DailyReportMaterialUsage.php
│   │   └── DailyReportWorkItem.php
│   └── Services/
├── Finance/
│   ├── Models/
│   │   ├── JournalEntry.php
│   │   └── JournalLine.php
│   └── Services/
│       ├── AutoJournalFromDailyReportService.php
│       └── Export/
├── Inventory/
│   ├── Models/
│   │   ├── Stock.php
│   │   └── StockMutation.php
│   └── Services/
├── Master/
│   ├── Models/
│   │   ├── ActivityLog.php
│   │   ├── Alert.php
│   │   ├── Coa.php
│   │   ├── Equipment.php
│   │   ├── EquipmentCategory.php
│   │   ├── LaborType.php
│   │   ├── Material.php
│   │   ├── MaterialCategory.php
│   │   ├── Notification.php
│   │   ├── PortfolioSnapshot.php
│   │   ├── Project.php
│   │   ├── ProjectRiskSnapshot.php
│   │   ├── Quarry.php
│   │   ├── Role.php
│   │   ├── Team.php
│   │   ├── UserRole.php
│   │   ├── Vendor.php
│   │   ├── Webhook.php
│   │   └── WebhookDeliveryLog.php
│   └── Services/
│       ├── DashboardService.php
│       ├── DashboardRapItemService.php
│       ├── ExecutiveSummaryService.php
│       ├── ImportService.php
│       ├── MaterialImportService.php
│       ├── NotificationService.php
│       ├── PortfolioDashboardService.php
│       ├── PortfolioSnapshotService.php
│       ├── PortfolioSummaryService.php
│       ├── PortfolioTrendService.php
│       ├── ProjectImportService.php
│       ├── ProjectProgressCurveService.php
│       ├── ProjectRiskSnapshotService.php
│       ├── ProjectRiskTrendService.php
│       ├── VendorImportService.php
│       └── Export/
└── RAP/
    ├── Models/
    │   ├── RAPEquipment.php
    │   ├── RAPHeader.php
    │   ├── RAPItem.php
    │   ├── RAPLaborRate.php
    │   ├── RAPMaterial.php
    │   └── RAPOverhead.php
    └── Services/
```

### Model Layer
- **Purpose:** Base model with UUID primary keys and cross-domain models
- **Location:** `app/Models/`
- **Contains:** `BaseModel.php`, `User.php`, `ProjectSetupDraft.php`, `Team.php`, `Concerns/`, `Sanctum/`
- **Depends on:** Laravel Eloquent
- **Used by:** Domain services, Controllers

**BaseModel Structure:**
```php
// app/Models/BaseModel.php
abstract class BaseModel extends Model
{
    use HasFactory;
    use UsesUuidPrimaryKey;
}
```

**UsesUuidPrimaryKey Trait:**
```php
// app/Models/Concerns/UsesUuidPrimaryKey.php
trait UsesUuidPrimaryKey
{
    use HasUuids; // Laravel's native UUID trait
}
```

### Service Layer (Cross-Domain)
- **Purpose:** Shared business logic across domains
- **Location:** `app/Services/`
- **Contains:** Activity logging, alert detection, project risk scoring, benchmarking, predictive analytics
- **Depends on:** Domain models
- **Used by:** Controllers, Livewire, other services

```
app/Services/
├── ActivityLogService.php
├── AlertDetectionService.php
├── ProjectActionPlanService.php
├── ProjectBenchmarkService.php
├── ProjectPredictiveRiskService.php
├── ProjectPriorityService.php
├── ProjectRecommendationService.php
├── ProjectRiskScoringService.php
└── WebhookDispatcherService.php
```

### HTTP Layer
- **Purpose:** Request handling and response formatting
- **Location:** `app/Http/Controllers/`
- **Contains:** Controllers divided into Admin, Api, Auth folders
- **Depends on:** Domain layer
- **Used by:** Routes

```
app/Http/Controllers/
├── Admin/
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
│   ├── WeeklyPortfolioReportController.php
│   └── ... (14 controllers)
├── Api/
│   ├── AuthController.php
│   ├── DailyReportController.php
│   ├── ExportController.php
│   ├── ImportController.php
│   ├── JournalController.php
│   ├── ProjectController.php
│   ├── ProjectDashboardController.php
│   ├── RAPController.php
│   ├── WebhookController.php
│   └── ... (20 controllers)
├── Auth/
│   └── LoginController.php
└── Controller.php (base)
```

### Livewire Layer
- **Purpose:** Full-stack Blade components for interactive admin UI
- **Location:** `app/Livewire/`
- **Contains:** `ProjectSetupWizard.php`, `ImportPreview.php`, `NotificationBell.php`
- **Depends on:** HTTP layer, Domain layer
- **Used by:** Blade templates

### Traits Layer
- **Purpose:** Cross-cutting shared behavior
- **Location:** `app/Traits/`
- **Contains:** ProjectAuthorization trait for project-scoped access control

**ProjectAuthorization Trait:**
```php
// app/Traits/ProjectAuthorization.php
trait ProjectAuthorization
{
    public function isAssignedToProject(Project $project): bool;
    public function isProjectManagerOf(Project $project): bool;
    public function hasOperationalAccessTo(Project $project): bool;
    public function hasReadOnlyAccess(): bool;
    public function canManageUsers(): bool;
    public function canManageRoles(): bool;
    public function canManageSettings(): bool;
    public function canUpdateProject(Project $project): bool;
    public function canDeleteProject(Project $project): bool;
    public function getAccessibleProjects();
    public function getRoleDisplayName(): string;
}
```

### Policy Layer
- **Purpose:** Laravel authorization policies
- **Location:** `app/Policies/`
- **Contains:** `ProjectPolicy.php`
- **Used by:** Routes, Controllers

## Data Flow

**API Request Flow:**
```
routes/api.php
    → Api Controller (e.g., DailyReportController)
        → Domain Service (e.g., AutoJournalFromDailyReportService)
            → Domain Model (e.g., JournalEntry)
                → Database Transaction
```

**Web Request Flow:**
```
routes/web.php
    → Admin Controller (e.g., ProjectDashboardPageController)
        → Domain Service (e.g., DashboardService)
            → Domain Model (e.g., Project)
                → Blade View
```

**Livewire Component Flow:**
```
Blade View
    → Livewire Component (e.g., ProjectSetupWizard)
        → Domain Service / Model
            → Re-render Blade
```

## Transaction Handling

**Pattern:** All financial writes wrapped in `DB::transaction()`

**Example from AutoJournalFromDailyReportService:**
```php
public function execute(string $dailyReportId): JournalEntry
{
    return DB::transaction(function () use ($dailyReportId): JournalEntry {
        // Validate no duplicate auto-journal
        $this->ensureNoDuplicateAutoJournal($dailyReportId);
        
        // Calculate costs
        $equipmentCost = $this->calculateEquipmentCost($dailyReport);
        $laborCost = $this->calculateLaborCost($dailyReport);
        $materialCost = $this->calculateMaterialCost($dailyReport);
        
        // Create journal entry
        $journalEntry = JournalEntry::query()->create([...]);
        
        // Create journal lines with debit/credit balance
        // ... (balance validation happens automatically via model observers or service)
        
        return $journalEntry;
    });
}
```

**Journal Balance Validation:**
- Every journal must have balanced debits and credits
- Service layer is responsible for ensuring balance before commit
- Uses `bcadd()` and `bccomp()` for precise decimal comparison

## Authorization Approach

**Spatie Permissions Integration:**
- Uses `spatie/laravel-permission` package
- User model uses `HasRoles` trait from Spatie
- Roles: super_admin, admin, project_manager, project_member, viewer

**Permission-Based:**
- Permissions defined: `projects.view`, `projects.create`, `projects.update`, `projects.delete`, `dashboard.view`, `approvals.view`, etc.
- Middleware: `permission:name` applied in routes

**ProjectAuthorization Trait Methods:**
- `isAssignedToProject()` - User assigned to specific project
- `isProjectManagerOf()` - User is manager of specific project
- `hasOperationalAccessTo()` - Can update progress, costs
- `canUpdateProject()` - Combines permission + assignment check
- `canDeleteProject()` - Only super_admin and admin

**Role Hierarchy:**
```
super_admin > admin > project_manager > project_member > viewer
```

**Policy-Based Authorization:**
```php
// app/Policies/ProjectPolicy.php
public function view(User $user, Project $project): bool;
public function create(User $user): bool;
public function update(User $user, Project $project): bool;
public function delete(User $user, Project $project): bool;
```

## Entry Points

### API Routes
- **Location:** `routes/api.php`
- **Triggers:** External API clients using Sanctum token auth
- **Responsibilities:** RESTful CRUD operations, daily report management, journal creation, export
- **Middleware:** `api.version`, `api.deprecation`, `throttle:api_v1`

### Web Routes
- **Location:** `routes/web.php`
- **Triggers:** Browser requests, authentication via session
- **Responsibilities:** Dashboard, project management, reports, PDF exports
- **Middleware:** `auth`, `permission:...`

### Console Routes
- **Location:** `routes/console.php`
- **Triggers:** Artisan commands, scheduled tasks
- **Responsibilities:** Background jobs, maintenance

## Error Handling

- `ValidationException` for input validation errors
- Transaction rollbacks on failures (automatic via `DB::transaction`)
- JSON responses for API errors with consistent format
- Flash messages for web errors with old input preservation

## Cross-Cutting Concerns

- **Authentication:** Web = session + role middleware; API = Sanctum token-based
- **Authorization:** Spatie permissions (`projects.view`, `projects.create`, etc.) + ProjectPolicy + ProjectAuthorization trait
- **Logging:** ActivityLogService for tracking user actions
- **Webhook Dispatching:** WebhookDispatcherService for external notifications

---

*Architecture analysis: 19 April 2026*