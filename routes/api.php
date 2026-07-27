<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Steel POS - Complete API Routes for all modules.
|
*/

// Health Check
Route::get('/health', fn () => response()->json([
    'success' => true,
    'message' => 'Steel POS API is running',
    'timestamp' => now()->toIso8601String(),
]));

// Auth Routes (Public)
Route::post('/auth/login', [\App\Http\Controllers\Api\AuthController::class, 'login']);
Route::post('/auth/register', [\App\Http\Controllers\Api\AuthController::class, 'register']);
Route::post('/auth/forgot-password', [\App\Http\Controllers\Api\AuthController::class, 'forgotPassword']);
Route::post('/auth/reset-password', [\App\Http\Controllers\Api\AuthController::class, 'resetPassword']);

// Sanctum CSRF Cookie
Route::get('/sanctum/csrf-cookie', fn () => response()->json(['status' => 'CSRF cookie set']));

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {

    // Auth - Profile & Password
    Route::get('/auth/profile', [\App\Http\Controllers\Api\AuthController::class, 'profile']);
    Route::put('/auth/profile', [\App\Http\Controllers\Api\AuthController::class, 'updateProfile']);
    Route::post('/auth/change-password', [\App\Http\Controllers\Api\AuthController::class, 'changePassword']);
    Route::post('/auth/logout', [\App\Http\Controllers\Api\AuthController::class, 'logout']);

    // Dashboard
    Route::get('/dashboard', [\App\Http\Controllers\Api\DashboardController::class, 'index']);

    // Categories
    Route::apiResource('categories', \App\Http\Controllers\Api\CategoryController::class);

    // Products
    Route::get('/products', [\App\Http\Controllers\Api\ProductController::class, 'index']);
    Route::post('/products', [\App\Http\Controllers\Api\ProductController::class, 'store']);
    Route::get('/products/low-stock', [\App\Http\Controllers\Api\ProductController::class, 'lowStock']);
    Route::get('/products/{product}', [\App\Http\Controllers\Api\ProductController::class, 'show']);
    Route::put('/products/{product}', [\App\Http\Controllers\Api\ProductController::class, 'update']);
    Route::delete('/products/{product}', [\App\Http\Controllers\Api\ProductController::class, 'destroy']);

    // POS
    Route::get('/pos/products', [\App\Http\Controllers\Api\PosController::class, 'products']);
    Route::post('/pos/sales', [\App\Http\Controllers\Api\PosController::class, 'createSale']);
    Route::post('/pos/hold', [\App\Http\Controllers\Api\PosController::class, 'holdInvoice']);
    Route::get('/pos/hold', [\App\Http\Controllers\Api\PosController::class, 'getHeldInvoices']);
    Route::get('/pos/held', [\App\Http\Controllers\Api\PosController::class, 'getHeldInvoices']);
    Route::post('/pos/resume/{heldInvoice}', [\App\Http\Controllers\Api\PosController::class, 'resumeInvoice']);
    Route::delete('/pos/held/{heldInvoice}', [\App\Http\Controllers\Api\PosController::class, 'cancelHeldInvoice']);

    // Sales
    Route::get('/sales', [\App\Http\Controllers\Api\SaleController::class, 'index']);
    Route::post('/sales', [\App\Http\Controllers\Api\SaleController::class, 'store']);
    Route::get('/sales/{sale}', [\App\Http\Controllers\Api\SaleController::class, 'show']);
    Route::put('/sales/{sale}', [\App\Http\Controllers\Api\SaleController::class, 'update']);
    Route::delete('/sales/{sale}', [\App\Http\Controllers\Api\SaleController::class, 'destroy']);
    Route::delete('/sales/bulk-delete', [\App\Http\Controllers\Api\SaleController::class, 'bulkDestroy']);
    Route::post('/sales/{sale}/return', [\App\Http\Controllers\Api\SaleController::class, 'returnSale']);
    Route::get('/sales/{sale}/reprint', [\App\Http\Controllers\Api\SaleController::class, 'reprintInvoice']);

    // Purchases
    Route::get('/purchases', [\App\Http\Controllers\Api\PurchaseController::class, 'index']);
    Route::post('/purchases', [\App\Http\Controllers\Api\PurchaseController::class, 'store']);
    Route::get('/purchases/{purchase}', [\App\Http\Controllers\Api\PurchaseController::class, 'show']);
    Route::put('/purchases/{purchase}', [\App\Http\Controllers\Api\PurchaseController::class, 'update']);
    Route::delete('/purchases/{purchase}', [\App\Http\Controllers\Api\PurchaseController::class, 'destroy']);
    Route::delete('/purchases/bulk-delete', [\App\Http\Controllers\Api\PurchaseController::class, 'bulkDestroy']);
    Route::post('/purchases/{purchase}/return', [\App\Http\Controllers\Api\PurchaseController::class, 'returnPurchase']);

    // Customers
    Route::get('/customers', [\App\Http\Controllers\Api\CustomerController::class, 'index']);
    Route::post('/customers', [\App\Http\Controllers\Api\CustomerController::class, 'store']);
    Route::get('/customers/due-report', [\App\Http\Controllers\Api\CustomerController::class, 'dueReport']);
    Route::get('/customers/{customer}', [\App\Http\Controllers\Api\CustomerController::class, 'show']);
    Route::put('/customers/{customer}', [\App\Http\Controllers\Api\CustomerController::class, 'update']);
    Route::delete('/customers/{customer}', [\App\Http\Controllers\Api\CustomerController::class, 'destroy']);
    Route::get('/customers/{customer}/ledger', [\App\Http\Controllers\Api\CustomerController::class, 'ledger']);
    Route::get('/customers/{customer}/statement', [\App\Http\Controllers\Api\CustomerController::class, 'statement']);

    // Suppliers
    Route::get('/suppliers', [\App\Http\Controllers\Api\SupplierController::class, 'index']);
    Route::post('/suppliers', [\App\Http\Controllers\Api\SupplierController::class, 'store']);
    Route::get('/suppliers/due-report', [\App\Http\Controllers\Api\SupplierController::class, 'dueReport']);
    Route::get('/suppliers/{supplier}', [\App\Http\Controllers\Api\SupplierController::class, 'show']);
    Route::put('/suppliers/{supplier}', [\App\Http\Controllers\Api\SupplierController::class, 'update']);
    Route::delete('/suppliers/{supplier}', [\App\Http\Controllers\Api\SupplierController::class, 'destroy']);
    Route::get('/suppliers/{supplier}/ledger', [\App\Http\Controllers\Api\SupplierController::class, 'ledger']);
    Route::get('/suppliers/{supplier}/statement', [\App\Http\Controllers\Api\SupplierController::class, 'statement']);

    // Payments
    Route::get('/payments', [\App\Http\Controllers\Api\PaymentController::class, 'index']);
    Route::post('/payments', [\App\Http\Controllers\Api\PaymentController::class, 'store']);
    Route::delete('/payments/{payment}', [\App\Http\Controllers\Api\PaymentController::class, 'destroy']);

    // Credit Ledger
    Route::get('/credit-ledger', [\App\Http\Controllers\Api\CreditLedgerController::class, 'index']);
    Route::get('/credit-ledger/summary', [\App\Http\Controllers\Api\CreditLedgerController::class, 'summary']);
    Route::get('/credit-ledger/customer/{customerId}', [\App\Http\Controllers\Api\CreditLedgerController::class, 'customerLedger']);
    Route::get('/credit-ledger/supplier/{supplierId}', [\App\Http\Controllers\Api\CreditLedgerController::class, 'supplierLedger']);

    // Returns
    Route::get('/returns', [\App\Http\Controllers\Api\ReturnController::class, 'index']);
    Route::post('/returns', [\App\Http\Controllers\Api\ReturnController::class, 'store']);
    Route::get('/returns/{id}', [\App\Http\Controllers\Api\ReturnController::class, 'show']);
    Route::delete('/returns/{id}', [\App\Http\Controllers\Api\ReturnController::class, 'destroy']);

    // Reports
    Route::get('/reports/sales', [\App\Http\Controllers\Api\ReportController::class, 'salesReport']);
    Route::get('/reports/purchases', [\App\Http\Controllers\Api\ReportController::class, 'purchaseReport']);
    Route::get('/reports/profit', [\App\Http\Controllers\Api\ReportController::class, 'profitReport']);
    Route::get('/reports/inventory', [\App\Http\Controllers\Api\ReportController::class, 'inventoryReport']);
    Route::get('/reports/stock', [\App\Http\Controllers\Api\ReportController::class, 'stockReport']);
    Route::get('/reports/customers', [\App\Http\Controllers\Api\ReportController::class, 'customerReport']);
    Route::get('/reports/suppliers', [\App\Http\Controllers\Api\ReportController::class, 'supplierReport']);
    Route::get('/reports/credit', [\App\Http\Controllers\Api\ReportController::class, 'creditReport']);
    Route::get('/reports/payments', [\App\Http\Controllers\Api\ReportController::class, 'paymentReport']);
    Route::get('/reports/product-wise', [\App\Http\Controllers\Api\ReportController::class, 'productWiseReport']);
    Route::get('/reports/category-wise', [\App\Http\Controllers\Api\ReportController::class, 'categoryWiseReport']);

    // Exports
    Route::get('/exports/sales', [\App\Http\Controllers\Api\ExportController::class, 'sales']);
    Route::get('/exports/purchases', [\App\Http\Controllers\Api\ExportController::class, 'purchases']);
    Route::get('/exports/customers', [\App\Http\Controllers\Api\ExportController::class, 'customers']);
    Route::get('/exports/suppliers', [\App\Http\Controllers\Api\ExportController::class, 'suppliers']);
    Route::get('/exports/inventory', [\App\Http\Controllers\Api\ExportController::class, 'inventory']);
    Route::get('/exports/profit', [\App\Http\Controllers\Api\ExportController::class, 'profit']);

    // Settings
    Route::get('/settings', [\App\Http\Controllers\Api\SettingController::class, 'index']);
    Route::put('/settings', [\App\Http\Controllers\Api\SettingController::class, 'update']);
    Route::get('/settings/{group}', [\App\Http\Controllers\Api\SettingController::class, 'getGroup']);

    // Backup
    Route::post('/backup/create', [\App\Http\Controllers\Api\BackupController::class, 'backup']);
    Route::post('/backup/restore', [\App\Http\Controllers\Api\BackupController::class, 'restore']);
    Route::get('/backup/list', [\App\Http\Controllers\Api\BackupController::class, 'listBackups']);
    Route::delete('/backup/{filename}', [\App\Http\Controllers\Api\BackupController::class, 'delete']);

    // Notifications (simple placeholder)
    Route::get('/notifications', fn () => response()->json([
        'success' => true,
        'data' => [],
    ]));
    Route::post('/notifications/{id}/read', fn () => response()->json(['success' => true]));
    Route::post('/notifications/read-all', fn () => response()->json(['success' => true]));
    Route::delete('/notifications/{id}', fn () => response()->json(['success' => true]));

    // Stock Adjustments
    Route::get('/stock-adjustments', [\App\Http\Controllers\Api\StockAdjustmentController::class, 'index']);
    Route::post('/stock-adjustments', [\App\Http\Controllers\Api\StockAdjustmentController::class, 'store']);

    // Expenses
    Route::get('/expenses', [\App\Http\Controllers\Api\ExpenseController::class, 'index']);
    Route::post('/expenses', [\App\Http\Controllers\Api\ExpenseController::class, 'store']);
    Route::get('/expenses/summary', [\App\Http\Controllers\Api\ExpenseController::class, 'summary']);
    Route::get('/expenses/categories', [\App\Http\Controllers\Api\ExpenseController::class, 'categories']);
    Route::get('/expenses/{expense}', [\App\Http\Controllers\Api\ExpenseController::class, 'show']);
    Route::put('/expenses/{expense}', [\App\Http\Controllers\Api\ExpenseController::class, 'update']);
    Route::delete('/expenses/{expense}', [\App\Http\Controllers\Api\ExpenseController::class, 'destroy']);

    // User Management (admin only)
    Route::get('/users', [\App\Http\Controllers\Api\UserController::class, 'index']);
    Route::post('/users', [\App\Http\Controllers\Api\UserController::class, 'store']);
    Route::get('/users/{user}', [\App\Http\Controllers\Api\UserController::class, 'show']);
    Route::put('/users/{user}', [\App\Http\Controllers\Api\UserController::class, 'update']);
    Route::delete('/users/{user}', [\App\Http\Controllers\Api\UserController::class, 'destroy']);
    Route::post('/users/{user}/reset-password', [\App\Http\Controllers\Api\UserController::class, 'resetPassword']);

    // Activity Logs
    Route::get('/activity-logs', [\App\Http\Controllers\Api\ActivityLogController::class, 'index']);
});
