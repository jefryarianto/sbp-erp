<?php

use App\Http\Controllers\Admin\AlertController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\MaterialController;
use App\Http\Controllers\Admin\PermissionMatrixController;
use App\Http\Controllers\Admin\ProcurementOrderController;
use App\Http\Controllers\Admin\ProcurementReceiptController;
use App\Http\Controllers\Admin\ProcurementRequisitionController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Admin\ProjectDashboardController;
use App\Http\Controllers\Admin\ProjectDashboardPageController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\TeamMemberController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VendorController;
use App\Http\Controllers\Admin\WebhookController;
use App\Http\Controllers\Admin\WeeklyPortfolioReportController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    // Cek permission sebelum redirect ke dashboard
    if (auth()->user()->can('dashboard.view')) {
        return redirect()->route('admin.dashboard');
    }

    // Fallback untuk user yang tidak punya akses dashboard
    if (auth()->user()->can('projects.view')) {
        return redirect()->route('admin.projects.index');
    }

    if (auth()->user()->can('approvals.view')) {
        return redirect()->route('admin.approvals.index');
    }

    // Default jika tidak ada permission satupun
    Auth::logout();

    return redirect()->route('login')->withErrors(['email' => 'User tidak memiliki akses apapun pada sistem. Silahkan hubungi Administrator.']);
})->name('welcome');

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware(['auth'])->group(function () {
    // Dashboard - requires dashboard.view permission
    Route::get('/admin/dashboard', [ProjectDashboardPageController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('admin.dashboard');

    Route::match(['get', 'post'], '/admin/dashboard/pdf', [ProjectDashboardPageController::class, 'exportPdf'])
        ->middleware('permission:reports.export')
        ->name('admin.dashboard.pdf');

    // Reports - requires reports.view permission
    Route::get('/admin/reports/weekly-portfolio', [WeeklyPortfolioReportController::class, 'index'])
        ->middleware('permission:reports.view')
        ->name('admin.reports.weekly-portfolio');

    Route::get('/admin/reports/weekly-portfolio/pdf', [WeeklyPortfolioReportController::class, 'exportPdf'])
        ->middleware('permission:reports.export')
        ->name('admin.reports.weekly-portfolio.pdf');

    // Projects - CRUD with authorization
    Route::middleware('permission:projects.view')->group(function () {
        Route::get('/admin/projects', [AdminProjectController::class, 'index'])
            ->name('admin.projects.index');
    });

    // Materials - CRUD with authorization
    Route::middleware('permission:materials.view')->group(function () {
        Route::get('/admin/materials', [MaterialController::class, 'index'])
            ->name('admin.materials.index');
    });

    // Vendors - CRUD with authorization
    Route::middleware('permission:vendors.view')->group(function () {
        Route::get('/admin/vendors', [VendorController::class, 'index'])
            ->name('admin.vendors.index');
    });

    Route::middleware('permission:projects.create')->group(function () {
        Route::get('/admin/projects/create', [AdminProjectController::class, 'create'])
            ->name('admin.projects.create');
        Route::post('/admin/projects', [AdminProjectController::class, 'store'])
            ->name('admin.projects.store');
    });

    Route::middleware('permission:projects.view')->group(function () {
        Route::get('/admin/projects/{project}', [AdminProjectController::class, 'show'])
            ->whereUuid('project')
            ->name('admin.projects.show');
    });

    Route::middleware('permission:projects.update')->group(function () {
        Route::get('/admin/projects/{project}/edit', [AdminProjectController::class, 'edit'])
            ->whereUuid('project')
            ->name('admin.projects.edit');
        Route::put('/admin/projects/{project}', [AdminProjectController::class, 'update'])
            ->whereUuid('project')
            ->name('admin.projects.update');
    });

    Route::middleware('permission:projects.delete')->group(function () {
        Route::delete('/admin/projects/{project}', [AdminProjectController::class, 'destroy'])
            ->whereUuid('project')
            ->name('admin.projects.destroy');
    });

    // Project Dashboard - requires projects.view permission
    Route::middleware('permission:projects.view')->group(function () {
        Route::get('/admin/projects/{project}/dashboard', [ProjectDashboardController::class, 'show'])
            ->whereUuid('project')
            ->name('admin.projects.dashboard');

        Route::match(['get', 'post'], '/admin/projects/{project}/dashboard/pdf', [ProjectDashboardController::class, 'exportPdf'])
            ->whereUuid('project')
            ->name('admin.projects.dashboard.pdf');
    });

    // Project Daily Reports - requires projects.view permission
    Route::middleware('permission:projects.view')->group(function () {
        Route::get('/admin/projects/{project}/daily-reports', [AdminProjectController::class, 'dailyReports'])
            ->whereUuid('project')
            ->name('admin.projects.daily-reports.index');
    });

    // Approvals - requires approvals.view permission
    Route::middleware('permission:approvals.view')->group(function () {
        Route::get('/admin/approvals', [AdminProjectController::class, 'approvals'])
            ->name('admin.approvals.index');
    });

    // Procurement Web Admin
    Route::middleware('permission:procurement.requisitions.view')->group(function () {
        Route::get('/admin/procurement/requisitions', [ProcurementRequisitionController::class, 'index'])
            ->name('admin.procurement.requisitions.index');
        Route::get('/admin/procurement/requisitions/{purchaseRequisition}', [ProcurementRequisitionController::class, 'show'])
            ->whereUuid('purchaseRequisition')
            ->name('admin.procurement.requisitions.show');
    });

    Route::middleware('permission:procurement.orders.view')->group(function () {
        Route::get('/admin/procurement/orders', [ProcurementOrderController::class, 'index'])
            ->name('admin.procurement.orders.index');
        Route::get('/admin/procurement/orders/{purchaseOrder}', [ProcurementOrderController::class, 'show'])
            ->whereUuid('purchaseOrder')
            ->name('admin.procurement.orders.show');
    });

    Route::middleware('permission:procurement.receipts.view')->group(function () {
        Route::get('/admin/procurement/receipts', [ProcurementReceiptController::class, 'index'])
            ->name('admin.procurement.receipts.index');
        Route::get('/admin/procurement/receipts/{goodsReceipt}', [ProcurementReceiptController::class, 'show'])
            ->whereUuid('goodsReceipt')
            ->name('admin.procurement.receipts.show');
    });

    // Alerts - requires alerts.view permission
    Route::middleware('permission:alerts.view')->group(function () {
        Route::post('/admin/alerts/{alert}/mark-read', [AlertController::class, 'markAsRead'])
            ->whereUuid('alert')
            ->name('admin.alerts.mark-read');
        Route::post('/admin/alerts/mark-all-read', [AlertController::class, 'markAllAsRead'])
            ->name('admin.alerts.mark-all-read');
        Route::get('/admin/alerts/unread-count', [AlertController::class, 'getUnreadCount'])
            ->name('admin.alerts.unread-count');
    });

    // Users - CRUD with authorization (requires admin role)
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/users', [UserController::class, 'index'])
            ->name('admin.users.index');
        Route::get('/admin/users/create', [UserController::class, 'create'])
            ->name('admin.users.create');
        Route::post('/admin/users', [UserController::class, 'store'])
            ->name('admin.users.store');
        Route::get('/admin/users/{user}', [UserController::class, 'show'])
            ->whereUuid('user')
            ->name('admin.users.show');
        Route::get('/admin/users/{user}/edit', [UserController::class, 'edit'])
            ->whereUuid('user')
            ->name('admin.users.edit');
        Route::put('/admin/users/{user}', [UserController::class, 'update'])
            ->whereUuid('user')
            ->name('admin.users.update');
        Route::delete('/admin/users/{user}', [UserController::class, 'destroy'])
            ->whereUuid('user')
            ->name('admin.users.destroy');
        Route::patch('/admin/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])
            ->whereUuid('user')
            ->name('admin.users.toggle-status');

        // Permission Matrix
        Route::get('/admin/permissions/matrix', [PermissionMatrixController::class, 'index'])
            ->name('admin.permissions.matrix');
        Route::post('/admin/permissions/update', [PermissionMatrixController::class, 'update'])
            ->name('admin.permissions.update');
        Route::get('/admin/permissions/export', [PermissionMatrixController::class, 'exportCsv'])
            ->name('admin.permissions.export');
    });

    // Teams - CRUD with authorization (requires admin role)
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/teams', [TeamController::class, 'index'])
            ->name('admin.teams.index');
        Route::get('/admin/teams/create', [TeamController::class, 'create'])
            ->name('admin.teams.create');
        Route::post('/admin/teams', [TeamController::class, 'store'])
            ->name('admin.teams.store');
        Route::get('/admin/teams/{team}', [TeamController::class, 'show'])
            ->whereUuid('team')
            ->name('admin.teams.show');
        Route::get('/admin/teams/{team}/edit', [TeamController::class, 'edit'])
            ->whereUuid('team')
            ->name('admin.teams.edit');
        Route::put('/admin/teams/{team}', [TeamController::class, 'update'])
            ->whereUuid('team')
            ->name('admin.teams.update');
        Route::delete('/admin/teams/{team}', [TeamController::class, 'destroy'])
            ->whereUuid('team')
            ->name('admin.teams.destroy');

        // Team members management
        Route::get('/admin/teams/{team}/members', [TeamMemberController::class, 'members'])
            ->whereUuid('team')
            ->name('admin.teams.members');
        Route::post('/admin/teams/{team}/members', [TeamMemberController::class, 'addMember'])
            ->whereUuid('team')
            ->name('admin.teams.members.add');
        Route::delete('/admin/teams/{team}/members/{user}', [TeamMemberController::class, 'removeMember'])
            ->whereUuid(['team', 'user'])
            ->name('admin.teams.members.remove');

        // Team dashboard
        Route::get('/admin/teams/{team}/dashboard', [TeamMemberController::class, 'dashboard'])
            ->whereUuid('team')
            ->name('admin.teams.dashboard');
    });

    // Audit Logs - requires admin role
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/audit-logs', [AuditLogController::class, 'index'])
            ->name('admin.audit-logs.index');
        Route::get('/admin/audit-logs/{auditLog}', [AuditLogController::class, 'show'])
            ->whereUuid('auditLog')
            ->name('admin.audit-logs.show');
    });

    // Webhooks - requires admin role
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/webhooks', [WebhookController::class, 'index'])
            ->name('admin.webhooks.index');
    });

    // Export routes - requires reports.export permission
    Route::middleware('permission:reports.export')->group(function () {
        Route::get('/api/exports/{entity}', [ExportController::class, 'export'])
            ->name('api.exports');
    });

    // Import routes - requires projects.view (or equivalent entity permission)
    Route::middleware('permission:projects.view')->group(function () {
        Route::get('/admin/import/{entity}/upload', [ImportController::class, 'upload'])
            ->name('admin.import.upload');
        Route::post('/admin/import/{entity}', [ImportController::class, 'process'])
            ->name('admin.import.process');
        Route::get('/admin/import/{entity}/preview/{session?}', [ImportController::class, 'preview'])
            ->name('admin.import.preview');
    });
});
