<?php

use App\Http\Controllers\BulkReceiptController;
use App\Http\Controllers\CapitalInjectionController;
use App\Http\Controllers\DailySaleController;
use App\Http\Controllers\DailySessionController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\GoogleDriveAuthController;
use App\Http\Controllers\NbkOrderController;
use App\Http\Controllers\NbkProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReceiptExtractionController;
use App\Http\Controllers\PerformanceReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware(['auth', 'password.change'])->group(function () {
    // Profile (all roles)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Settings (all roles; reset-data is superuser-only, enforced in controller)
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/locale', [SettingsController::class, 'updateLocale'])->name('settings.locale');
    Route::post('/settings/pin', [SettingsController::class, 'updatePin'])->name('settings.pin');
    Route::post('/settings/shop', [SettingsController::class, 'updateShop'])->name('settings.shop');
    Route::post('/settings/reset-data', [SettingsController::class, 'resetData'])->name('settings.reset-data');

    // Daily takings: one running total per trading day (all roles)
    Route::get('/dashboard', [DailySaleController::class, 'home'])->name('dashboard');
    Route::get('/duit-masuk/{date}', [DailySaleController::class, 'edit'])->name('daily-sales.edit');
    Route::put('/duit-masuk/{date}', [DailySaleController::class, 'update'])->name('daily-sales.update');
    Route::get('/duit-masuk/{date}/laporan', [DailySaleController::class, 'slip'])->name('daily-sales.slip');
    Route::post('/duit-masuk/{date}/cuti', [DailySaleController::class, 'holiday'])->name('daily-sales.holiday');

    // Reports, purchases, accounts (owner + manager)
    Route::middleware('operations')->group(function () {
        Route::get('/laporan', [DailySaleController::class, 'report'])->name('daily-sales.report');

        // Archive of the retired POS (read-only, apart from superuser corrections)
        Route::get('/daily-session-reports', [DailySessionController::class, 'reportsIndex'])->name('daily-session.reports.index');
        Route::get('/daily-session/{dailySession}/report', [DailySessionController::class, 'report'])->name('daily-session.report');
        Route::get('/daily-session/{dailySession}/edit', [DailySessionController::class, 'edit'])->name('daily-session.edit');
        Route::patch('/daily-session/{dailySession}', [DailySessionController::class, 'update'])->name('daily-session.update');

        // Receipt photo -> auto-extract date/amount/supplier (Belian & Perbelanjaan)
        Route::post('/receipts/extract', [ReceiptExtractionController::class, 'extract'])->name('receipts.extract');
        Route::get('/receipts/bulk', [BulkReceiptController::class, 'create'])->name('receipts.bulk.create');
        Route::post('/receipts/bulk', [BulkReceiptController::class, 'store'])->name('receipts.bulk.store');

        // Purchases / beli barang basah (bahan mentah sahaja)
        Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::patch('/purchases/{purchase}', [PurchaseController::class, 'update'])->name('purchases.update');
        Route::patch('/purchases/{purchase}/void', [PurchaseController::class, 'void'])->name('purchases.void');

        // Expenses / perbelanjaan (sewa, utiliti, gaji, renovasi, lain-lain)
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::get('/expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::patch('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
        Route::patch('/expenses/{expense}/void', [ExpenseController::class, 'void'])->name('expenses.void');
        Route::get('/expenses/gaji', [ExpenseController::class, 'gaji'])->name('expenses.gaji');
        Route::post('/expenses/gaji', [ExpenseController::class, 'storeGaji'])->name('expenses.gaji.store');

        // Finance
        Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
        Route::get('/finance/sales', [FinanceController::class, 'sales'])->name('finance.sales');
        Route::get('/finance/sales/export', [FinanceController::class, 'exportSales'])->name('finance.sales.export');
        Route::get('/finance/cashbook', [FinanceController::class, 'cashbook'])->name('finance.cashbook');
        Route::get('/finance/cashbook/export', [FinanceController::class, 'exportCashbook'])->name('finance.cashbook.export');
        Route::get('/finance/laporan', [PerformanceReportController::class, 'show'])->name('reports.performance');

        // NBK vendor order calculator + memo
        Route::get('/nbk', [NbkOrderController::class, 'landing'])->name('nbk.index');

        Route::get('/nbk/products', [NbkProductController::class, 'index'])->name('nbk.products.index');
        Route::post('/nbk/products', [NbkProductController::class, 'store'])->name('nbk.products.store');
        Route::post('/nbk/products/activate-all', [NbkProductController::class, 'activateAll'])->name('nbk.products.activate-all');
        Route::patch('/nbk/products/{nbkProduct}', [NbkProductController::class, 'update'])->name('nbk.products.update');
        Route::delete('/nbk/products/{nbkProduct}', [NbkProductController::class, 'destroy'])->name('nbk.products.destroy');

        Route::post('/nbk/invoices/extract', [NbkOrderController::class, 'extractInvoice'])->name('nbk.invoices.extract');

        Route::get('/nbk/orders', [NbkOrderController::class, 'index'])->name('nbk.orders.index');
        Route::get('/nbk/orders/create', [NbkOrderController::class, 'create'])->name('nbk.orders.create');
        Route::post('/nbk/orders', [NbkOrderController::class, 'store'])->name('nbk.orders.store');
        Route::get('/nbk/orders/{nbkOrder}', [NbkOrderController::class, 'show'])->name('nbk.orders.show');
        Route::get('/nbk/orders/{nbkOrder}/edit', [NbkOrderController::class, 'edit'])->name('nbk.orders.edit');
        Route::patch('/nbk/orders/{nbkOrder}', [NbkOrderController::class, 'update'])->name('nbk.orders.update');
        Route::delete('/nbk/orders/{nbkOrder}', [NbkOrderController::class, 'destroy'])->name('nbk.orders.destroy');
        Route::patch('/nbk/orders/{nbkOrder}/paid', [NbkOrderController::class, 'markPaid'])->name('nbk.orders.paid');
    });

    // Staff accounts + capital injections (owner/superuser only)
    Route::middleware('owner')->group(function () {
        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::patch('/staff/{staffMember}/toggle', [StaffController::class, 'toggle'])->name('staff.toggle');
        Route::patch('/staff/{staffMember}/pin', [StaffController::class, 'updatePin'])->name('staff.pin.update');
        Route::delete('/staff/{staffMember}', [StaffController::class, 'destroy'])->name('staff.destroy');

        Route::post('/capital-injections', [CapitalInjectionController::class, 'store'])->name('capital-injections.store');
        Route::patch('/capital-injections/{capitalInjection}', [CapitalInjectionController::class, 'update'])->name('capital-injections.update');
        Route::patch('/capital-injections/{capitalInjection}/receipt', [CapitalInjectionController::class, 'updateReceipt'])->name('capital-injections.receipt.update');
        Route::delete('/capital-injections/{capitalInjection}', [CapitalInjectionController::class, 'destroy'])->name('capital-injections.destroy');

        // One-time Google Drive OAuth authorisation for the nightly receipt backup
        Route::get('/google-drive/authorize', [GoogleDriveAuthController::class, 'authorize'])->name('google-drive.authorize');
        Route::get('/google-drive/callback', [GoogleDriveAuthController::class, 'callback'])->name('google-drive.callback');
    });
});

require __DIR__.'/auth.php';
