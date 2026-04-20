<?php

use App\Http\Controllers\Api\AccountPayableController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DailyReportController;
use App\Http\Controllers\Api\DeprecationController;
use App\Http\Controllers\Api\EquipmentCategoryController;
use App\Http\Controllers\Api\EquipmentController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\GoodsReceiptController;
use App\Http\Controllers\Api\ImportController;
use App\Http\Controllers\Api\JournalController;
use App\Http\Controllers\Api\LaborTypeController;
use App\Http\Controllers\Api\MaterialCategoryController;
use App\Http\Controllers\Api\MaterialController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\ProjectDashboardController;
use App\Http\Controllers\Api\PurchaseInvoiceController;
use App\Http\Controllers\Api\PurchaseOrderController;
use App\Http\Controllers\Api\PurchaseRequisitionController;
use App\Http\Controllers\Api\RAPController;
use App\Http\Controllers\Api\VersionController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\Api\WebhookDeliveryController;
use App\Http\Controllers\Api\WebhookTestController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Versioning Routes
|--------------------------------------------------------------------------
|
| SBP ERP API v1 (current) and v2 (future) endpoints.
| Version is detected from URL prefix via ResolveApiVersion middleware.
|
*/

Route::middleware(['api.version', 'api.deprecation'])->group(function (): void {
    // API v1 - Current stable version (deprecated)
    Route::prefix('v1')->middleware('throttle:api_v1')->group(function (): void {
        // Auth - public access
        Route::post('/auth/login', [AuthController::class, 'store']);

        // Public read-only endpoints (no auth required)
        Route::get('/materials', [MaterialController::class, 'index']);
        Route::get('/material-categories', [MaterialCategoryController::class, 'index']);
        Route::get('/equipment', [EquipmentController::class, 'index']);
        Route::get('/equipment-categories', [EquipmentCategoryController::class, 'index']);
        Route::get('/labor-types', [LaborTypeController::class, 'index']);
        Route::get('/rap/{rapHeader}', [RAPController::class, 'show']);
        Route::get('/projects/{project}/daily-reports', [DailyReportController::class, 'index']);
        Route::get('/dashboard/portfolio', [ProjectDashboardController::class, 'portfolio']);
        Route::get('/projects/{project}/dashboard', [ProjectDashboardController::class, 'show']);
        Route::get('/projects/{project}/dashboard/rap-items', [ProjectDashboardController::class, 'rapItems']);
        Route::get('/projects/{project}/dashboard/progress-curve', [ProjectDashboardController::class, 'progressCurve']);
        Route::get('/projects/{project}/risk-trend', [ProjectDashboardController::class, 'riskTrend']);
        Route::get('/journals', [JournalController::class, 'index']);
        Route::get('/journals/{journalEntry}', [JournalController::class, 'show']);

        // Export endpoints
        Route::get('/exports/{entity}', [ExportController::class, 'export']);

        // Authenticated endpoints
        Route::middleware('auth:sanctum')->group(function (): void {
            // User info
            Route::get('/user', function (Request $request) {
                return $request->user();
            });

            // Audit log endpoints
            Route::get('/audit-logs', [AuditLogController::class, 'index']);
            Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show']);
            Route::get('/projects/{project}/audit-log', [AuditLogController::class, 'projectHistory']);

            // Material management
            Route::post('/materials', [MaterialController::class, 'store']);
            Route::post('/material-categories', [MaterialCategoryController::class, 'store']);

            // Equipment management
            Route::post('/equipment', [EquipmentController::class, 'store']);
            Route::post('/equipment-categories', [EquipmentCategoryController::class, 'store']);

            // Labor types
            Route::post('/labor-types', [LaborTypeController::class, 'store']);

            // RAP management
            Route::post('/rap', [RAPController::class, 'store']);
            Route::post('/rap/{rapHeader}/items', [RAPController::class, 'storeItem']);
            Route::post('/rap/{rapHeader}/calculate', [RAPController::class, 'calculate']);

            // Project management
            Route::post('/projects', [ProjectController::class, 'store']);

            // Procurement requisitions
            Route::get('/projects/{project}/purchase-requisitions', [PurchaseRequisitionController::class, 'index']);
            Route::post('/projects/{project}/purchase-requisitions', [PurchaseRequisitionController::class, 'store']);
            Route::get('/projects/{project}/purchase-requisitions/{purchaseRequisition}', [PurchaseRequisitionController::class, 'show']);
            Route::put('/projects/{project}/purchase-requisitions/{purchaseRequisition}', [PurchaseRequisitionController::class, 'update']);
            Route::post('/projects/{project}/purchase-requisitions/{purchaseRequisition}/submit', [PurchaseRequisitionController::class, 'submit']);
            Route::post('/projects/{project}/purchase-requisitions/{purchaseRequisition}/approve', [PurchaseRequisitionController::class, 'approve']);
            Route::post('/projects/{project}/purchase-requisitions/{purchaseRequisition}/reject', [PurchaseRequisitionController::class, 'reject']);
            Route::get('/projects/{project}/purchase-orders', [PurchaseOrderController::class, 'index']);
            Route::post('/projects/{project}/purchase-requisitions/{purchaseRequisition}/purchase-orders', [PurchaseOrderController::class, 'store']);
            Route::get('/projects/{project}/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show']);
            Route::post('/projects/{project}/purchase-orders/{purchaseOrder}/issue', [PurchaseOrderController::class, 'issue']);
            Route::post('/projects/{project}/purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel']);

            // Purchase invoices
            Route::get('/projects/{project}/purchase-invoices', [PurchaseInvoiceController::class, 'index']);

            // Account Payables
            Route::get('/account-payables', [AccountPayableController::class, 'index']);
            Route::get('/account-payables/{accountPayable}', [AccountPayableController::class, 'show']);
            Route::get('/account-payables/{accountPayable}/payments', [AccountPayableController::class, 'payments']);
            Route::post('/account-payables/{accountPayable}/payments', [AccountPayableController::class, 'storePayment']);
            Route::post('/account-payables/{accountPayable}/void', [AccountPayableController::class, 'void']);
            Route::post('/projects/{project}/purchase-invoices', [PurchaseInvoiceController::class, 'store']);
            Route::get('/projects/{project}/purchase-invoices/{purchaseInvoice}', [PurchaseInvoiceController::class, 'show']);
            Route::get('/projects/{project}/purchase-invoices/{purchaseInvoice}/matching-history', [PurchaseInvoiceController::class, 'matchingHistory']);
            Route::put('/projects/{project}/purchase-invoices/{purchaseInvoice}', [PurchaseInvoiceController::class, 'update']);
            Route::post('/projects/{project}/purchase-invoices/{purchaseInvoice}/approve-mismatch', [PurchaseInvoiceController::class, 'approveMismatch']);
            Route::post('/projects/{project}/purchase-invoices/{purchaseInvoice}/reject-mismatch', [PurchaseInvoiceController::class, 'rejectMismatch']);
            Route::post('/projects/{project}/purchase-invoices/{purchaseInvoice}/post', [PurchaseInvoiceController::class, 'post']);

            // Goods receipts
            Route::get('/projects/{project}/goods-receipts', [GoodsReceiptController::class, 'index']);
            Route::post('/projects/{project}/purchase-orders/{purchaseOrder}/goods-receipts', [GoodsReceiptController::class, 'store']);
            Route::get('/projects/{project}/goods-receipts/{goodsReceipt}', [GoodsReceiptController::class, 'show']);
            Route::put('/projects/{project}/goods-receipts/{goodsReceipt}', [GoodsReceiptController::class, 'update']);
            Route::post('/projects/{project}/goods-receipts/{goodsReceipt}/receive', [GoodsReceiptController::class, 'receive']);
            Route::post('/projects/{project}/goods-receipts/{goodsReceipt}/cancel', [GoodsReceiptController::class, 'cancel']);

            // Daily reports
            Route::post('/projects/{project}/daily-reports', [DailyReportController::class, 'store']);
            Route::post('/projects/{project}/daily-reports/{dailyReport}/work-items', [DailyReportController::class, 'storeWorkItem']);
            Route::post('/projects/{project}/daily-reports/{dailyReport}/equipment', [DailyReportController::class, 'storeEquipment']);
            Route::post('/projects/{project}/daily-reports/{dailyReport}/labor', [DailyReportController::class, 'storeLabor']);
            Route::post('/projects/{project}/daily-reports/{dailyReport}/material-usage', [DailyReportController::class, 'storeMaterialUsage']);
            Route::post('/projects/{project}/daily-reports/{dailyReport}/apply-stock', [DailyReportController::class, 'applyStock']);
            Route::post('/projects/{project}/daily-reports/{dailyReport}/submit', [DailyReportController::class, 'submit']);
            Route::post('/projects/{project}/daily-reports/{dailyReport}/auto-journal', [DailyReportController::class, 'autoJournal']);
            Route::post('/projects/{project}/daily-reports/{dailyReport}/approve', [DailyReportController::class, 'approve']);
            Route::post('/projects/{project}/daily-reports/{dailyReport}/reject', [DailyReportController::class, 'reject']);

            // Deprecation info endpoint
            Route::get('/deprecations', [DeprecationController::class, 'index']);

            // Webhook management
            Route::apiResource('webhooks', WebhookController::class);
            Route::post('webhooks/{webhook}/toggle', [WebhookController::class, 'toggle']);

            // Webhook delivery logs
            Route::get('webhooks/{webhook}/deliveries', [WebhookDeliveryController::class, 'index']);
            Route::get('webhooks/deliveries/{deliveryLog}', [WebhookDeliveryController::class, 'show']);
            Route::post('webhooks/deliveries/{deliveryLog}/retry', [WebhookDeliveryController::class, 'retry']);

            // Webhook test endpoint
            Route::post('webhooks/{webhook}/test', [WebhookTestController::class, 'ping']);

            // Import endpoints (CSV upload with validation preview)
            Route::post('/import/{entity}', [ImportController::class, 'validate']);
            Route::post('/import/{entity}/commit', [ImportController::class, 'commit']);
        });
    });

    // API v2 - Next generation (future endpoints)
    Route::prefix('v2')->middleware('throttle:api_v2')->group(function (): void {
        // Reserved for future endpoints
        // TODO: Add v2-specific endpoints here

        // Version info endpoints (available in both v1 and v2)
        Route::get('/versions', [VersionController::class, 'index']);
        Route::get('/versions/changelog', [VersionController::class, 'changelog']);
    });

    /*
    |--------------------------------------------------------------------------
    | Legacy /api Compatibility Routes (without version prefix)
    |--------------------------------------------------------------------------
    |
    | Keep backward-compatible routes for existing clients/tests that still use
    | /api/* paths instead of /api/v1/*.
    |
    */
    Route::middleware('throttle:api_v1')->group(function (): void {
        // Public read-only endpoints
        Route::get('/materials', [MaterialController::class, 'index']);
        Route::get('/material-categories', [MaterialCategoryController::class, 'index']);
        Route::get('/equipment', [EquipmentController::class, 'index']);
        Route::get('/equipment-categories', [EquipmentCategoryController::class, 'index']);
        Route::get('/labor-types', [LaborTypeController::class, 'index']);
        Route::get('/rap/{rapHeader}', [RAPController::class, 'show']);
        Route::get('/projects/{project}/daily-reports', [DailyReportController::class, 'index']);
        Route::get('/dashboard/portfolio', [ProjectDashboardController::class, 'portfolio']);
        Route::get('/projects/{project}/dashboard', [ProjectDashboardController::class, 'show']);
        Route::get('/projects/{project}/dashboard/rap-items', [ProjectDashboardController::class, 'rapItems']);
        Route::get('/projects/{project}/dashboard/progress-curve', [ProjectDashboardController::class, 'progressCurve']);
        Route::get('/projects/{project}/risk-trend', [ProjectDashboardController::class, 'riskTrend']);
        Route::get('/journals', [JournalController::class, 'index']);
        Route::get('/journals/{journalEntry}', [JournalController::class, 'show']);
        Route::get('/exports/{entity}', [ExportController::class, 'export']);

        // Legacy write endpoints (kept for compatibility)
        Route::post('/materials', [MaterialController::class, 'store']);
        Route::post('/material-categories', [MaterialCategoryController::class, 'store']);
        Route::post('/equipment', [EquipmentController::class, 'store']);
        Route::post('/equipment-categories', [EquipmentCategoryController::class, 'store']);
        Route::post('/labor-types', [LaborTypeController::class, 'store']);
        Route::post('/rap', [RAPController::class, 'store']);
        Route::post('/rap/{rapHeader}/items', [RAPController::class, 'storeItem']);
        Route::post('/rap/{rapHeader}/calculate', [RAPController::class, 'calculate']);
        Route::post('/projects', [ProjectController::class, 'store']);
        Route::middleware('auth:sanctum')->group(function (): void {
            Route::get('/projects/{project}/purchase-requisitions', [PurchaseRequisitionController::class, 'index']);
            Route::post('/projects/{project}/purchase-requisitions', [PurchaseRequisitionController::class, 'store']);
            Route::get('/projects/{project}/purchase-requisitions/{purchaseRequisition}', [PurchaseRequisitionController::class, 'show']);
            Route::put('/projects/{project}/purchase-requisitions/{purchaseRequisition}', [PurchaseRequisitionController::class, 'update']);
            Route::post('/projects/{project}/purchase-requisitions/{purchaseRequisition}/submit', [PurchaseRequisitionController::class, 'submit']);
            Route::post('/projects/{project}/purchase-requisitions/{purchaseRequisition}/approve', [PurchaseRequisitionController::class, 'approve']);
            Route::post('/projects/{project}/purchase-requisitions/{purchaseRequisition}/reject', [PurchaseRequisitionController::class, 'reject']);
            Route::get('/projects/{project}/purchase-orders', [PurchaseOrderController::class, 'index']);
            Route::post('/projects/{project}/purchase-requisitions/{purchaseRequisition}/purchase-orders', [PurchaseOrderController::class, 'store']);
            Route::get('/projects/{project}/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show']);
            Route::post('/projects/{project}/purchase-orders/{purchaseOrder}/issue', [PurchaseOrderController::class, 'issue']);
            Route::post('/projects/{project}/purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel']);
            Route::get('/projects/{project}/purchase-invoices', [PurchaseInvoiceController::class, 'index']);
            Route::post('/projects/{project}/purchase-invoices', [PurchaseInvoiceController::class, 'store']);
            Route::get('/projects/{project}/purchase-invoices/{purchaseInvoice}', [PurchaseInvoiceController::class, 'show']);
            Route::get('/projects/{project}/purchase-invoices/{purchaseInvoice}/matching-history', [PurchaseInvoiceController::class, 'matchingHistory']);
            Route::put('/projects/{project}/purchase-invoices/{purchaseInvoice}', [PurchaseInvoiceController::class, 'update']);
            Route::post('/projects/{project}/purchase-invoices/{purchaseInvoice}/approve-mismatch', [PurchaseInvoiceController::class, 'approveMismatch']);
            Route::post('/projects/{project}/purchase-invoices/{purchaseInvoice}/reject-mismatch', [PurchaseInvoiceController::class, 'rejectMismatch']);
            Route::post('/projects/{project}/purchase-invoices/{purchaseInvoice}/post', [PurchaseInvoiceController::class, 'post']);

            // Account Payables legacy
            Route::get('/account-payables', [AccountPayableController::class, 'index']);
            Route::get('/account-payables/{accountPayable}', [AccountPayableController::class, 'show']);
            Route::get('/account-payables/{accountPayable}/payments', [AccountPayableController::class, 'payments']);
            Route::post('/account-payables/{accountPayable}/payments', [AccountPayableController::class, 'storePayment']);
            Route::post('/account-payables/{accountPayable}/void', [AccountPayableController::class, 'void']);

            // Goods receipts legacy
            Route::get('/projects/{project}/goods-receipts', [GoodsReceiptController::class, 'index']);
            Route::post('/projects/{project}/purchase-orders/{purchaseOrder}/goods-receipts', [GoodsReceiptController::class, 'store']);
            Route::get('/projects/{project}/goods-receipts/{goodsReceipt}', [GoodsReceiptController::class, 'show']);
            Route::put('/projects/{project}/goods-receipts/{goodsReceipt}', [GoodsReceiptController::class, 'update']);
            Route::post('/projects/{project}/goods-receipts/{goodsReceipt}/receive', [GoodsReceiptController::class, 'receive']);
            Route::post('/projects/{project}/goods-receipts/{goodsReceipt}/cancel', [GoodsReceiptController::class, 'cancel']);
        });
        Route::post('/projects/{project}/daily-reports', [DailyReportController::class, 'store']);
        Route::post('/projects/{project}/daily-reports/{dailyReport}/work-items', [DailyReportController::class, 'storeWorkItem']);
        Route::post('/projects/{project}/daily-reports/{dailyReport}/equipment', [DailyReportController::class, 'storeEquipment']);
        Route::post('/projects/{project}/daily-reports/{dailyReport}/labor', [DailyReportController::class, 'storeLabor']);
        Route::post('/projects/{project}/daily-reports/{dailyReport}/material-usage', [DailyReportController::class, 'storeMaterialUsage']);
        Route::post('/projects/{project}/daily-reports/{dailyReport}/apply-stock', [DailyReportController::class, 'applyStock']);
        Route::post('/projects/{project}/daily-reports/{dailyReport}/submit', [DailyReportController::class, 'submit']);
        Route::post('/projects/{project}/daily-reports/{dailyReport}/auto-journal', [DailyReportController::class, 'autoJournal']);
        Route::post('/projects/{project}/daily-reports/{dailyReport}/approve', [DailyReportController::class, 'approve']);
        Route::post('/projects/{project}/daily-reports/{dailyReport}/reject', [DailyReportController::class, 'reject']);
    });
});
