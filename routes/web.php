<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\BusinessSettingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InventoryAdjustmentController;
use App\Http\Controllers\InventoryItemController;
use App\Http\Controllers\InventoryPurchaseController;
use App\Http\Controllers\InventoryUsageController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\ServicePriceController;
use App\Http\Controllers\ServicePriceRequestController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SyncStatusController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleTypeController;
use App\Http\Controllers\WasherController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
    Route::get('/two-factor-challenge', [TwoFactorController::class, 'showChallenge'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [TwoFactorController::class, 'verifyChallenge'])->name('two-factor.verify');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:profile-password')
        ->name('profile.password.update');
    Route::get('/security/two-factor', [TwoFactorController::class, 'settings'])->name('two-factor.settings');
    Route::post('/security/two-factor/enable', [TwoFactorController::class, 'enable'])->name('two-factor.enable');
    Route::post('/security/two-factor/disable', [TwoFactorController::class, 'disable'])->name('two-factor.disable');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // POS & Transactions
    Route::get('/pos', [TransactionController::class, 'pos'])->name('pos.index');
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::get('/transactions/{transaction}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
    Route::put('/transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::get('/transactions/{transaction}/receipt', [TransactionController::class, 'receipt'])->name('transactions.receipt');
    Route::patch('/transactions/{transaction}/status', [TransactionController::class, 'updateStatus'])->name('transactions.status');
    Route::patch('/transactions/{transaction}/pay', [TransactionController::class, 'markPaid'])->name('transactions.pay');
    Route::post('/transactions/{transaction}/addons', [TransactionController::class, 'addAddon'])->name('transactions.addons.store');
    Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

    // Services & Price Approval
    Route::resource('services', ServiceController::class)->except(['show']);
    Route::resource('service-prices', ServicePriceController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('/price-requests', [ServicePriceRequestController::class, 'index'])->name('price-requests.index');
    Route::post('/price-requests/{priceRequest}/approve', [ServicePriceRequestController::class, 'approve'])->name('price-requests.approve');
    Route::post('/price-requests/{priceRequest}/reject', [ServicePriceRequestController::class, 'reject'])->name('price-requests.reject');

    // Master Data
    Route::resource('vehicle-types', VehicleTypeController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('expense-categories', ExpenseCategoryController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('customers', CustomerController::class)->only(['index', 'store', 'destroy']);
    Route::resource('washers', WasherController::class)->only(['index', 'store', 'destroy']);

    // Inventory & Suppliers
    Route::resource('inventory-items', InventoryItemController::class)->except(['show']);
    Route::get('/inventory-items/{inventoryItem}/history', [InventoryItemController::class, 'history'])->name('inventory-items.history');
    Route::resource('inventory-purchases', InventoryPurchaseController::class)->only(['index', 'store']);
    Route::resource('inventory-usages', InventoryUsageController::class)->only(['index', 'store']);
    Route::resource('inventory-adjustments', InventoryAdjustmentController::class)->only(['index', 'store']);
    Route::get('/stock-movements', [StockMovementController::class, 'index'])->name('stock-movements.index');
    Route::post('/stock-movements', [StockMovementController::class, 'store'])->name('stock-movements.store');
    Route::resource('suppliers', SupplierController::class)->only(['index', 'store', 'destroy']);

    // Expenses & Reports
    Route::resource('expenses', ExpenseController::class)->except(['show', 'create']);
    Route::get('/expenses/{expense}/receipt', [ExpenseController::class, 'receipt'])->name('expenses.receipt');
    Route::get('/sales', [SalesController::class, 'index'])->name('sales.index');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export-excel', [ReportController::class, 'exportExcel'])->name('reports.export-excel');
    Route::get('/reports/export-pdf', [ReportController::class, 'exportPdf'])->name('reports.export-pdf');

    // Staff, Audit Logs & Google Sheets Sync
    Route::resource('users', UserController::class)->except(['show']);
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    Route::get('/sync-status', [SyncStatusController::class, 'index'])->name('sync-status.index');
    Route::get('/sync-status/latest', [SyncStatusController::class, 'latest'])->name('sync-status.latest');
    Route::post('/sync-status/sync-now', [SyncStatusController::class, 'syncNow'])
        ->middleware('throttle:6,1')
        ->name('sync-status.sync-now');
    Route::post('/sync-status/rebuild', [SyncStatusController::class, 'rebuild'])
        ->middleware('throttle:6,1')
        ->name('sync-status.rebuild');
    Route::post('/sync-status/retry/{uuid}', [SyncStatusController::class, 'retryFailed'])
        ->whereUuid('uuid')
        ->name('sync-status.retry');

    Route::get('/settings/business', [BusinessSettingController::class, 'edit'])->name('business-settings.edit');
    Route::put('/settings/business', [BusinessSettingController::class, 'update'])->name('business-settings.update');
    Route::delete('/settings/business/logo', [BusinessSettingController::class, 'destroyLogo'])->name('business-settings.logo.destroy');

    if (app()->isLocal()) {
        Route::view('/design-system', 'design-system')->name('design-system');
    }
});
