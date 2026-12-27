<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashierShiftController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\ShowroomController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::get('/locale/{locale}', [AuthController::class, 'switchLocale'])
    ->whereIn('locale', ['en', 'km'])
    ->name('locale.switch');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');

    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register.store');

    Route::get('/register/admin', [AuthController::class, 'showAdminRegisterForm'])->name('register.admin');
    Route::post('/register/admin', [AuthController::class, 'registerAdmin'])
        ->middleware('throttle:5,1')
        ->name('register.admin.store');

    Route::get('/two-factor-challenge', [AuthController::class, 'showTwoFactorChallenge'])
        ->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [AuthController::class, 'verifyTwoFactor'])
        ->middleware('throttle:two-factor')
        ->name('two-factor.verify');
    Route::post('/two-factor-challenge/resend', [AuthController::class, 'resendTwoFactorCode'])
        ->middleware('throttle:5,1')
        ->name('two-factor.resend');
    Route::post('/two-factor-challenge/cancel', [AuthController::class, 'cancelTwoFactor'])
        ->name('two-factor.cancel');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendPasswordResetLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showPasswordResetForm'])
        ->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::get('/', fn () => auth()->check()
    ? redirect()->route('showroom.index')
    : redirect()->route('login')
)->name('landing');

Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'two_factor'])->group(function (): void {
    Route::middleware('role:cashier')->prefix('cashier/shifts')->name('cashier.shifts.')->group(function (): void {
        Route::get('/', [CashierShiftController::class, 'index'])->name('index');
        Route::post('/', [CashierShiftController::class, 'store'])->name('store');
        Route::post('/{shift}/close', [CashierShiftController::class, 'close'])->name('close');
    });

    Route::middleware('role:admin,cashier')->group(function (): void {
        Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
        Route::put('/account', [AccountController::class, 'update'])->name('account.update');
        Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password.update');

        Route::get('/showroom', [ShowroomController::class, 'index'])->name('showroom.index');
        Route::get('/showroom/products/{id}', [ShowroomController::class, 'show'])
            ->whereNumber('id')
            ->name('showroom.show');
        Route::get('/showroom/inventory', [ShowroomController::class, 'inventory'])->name('showroom.inventory');

        Route::get('/showroom/stock-movements/export', [StockMovementController::class, 'export'])
            ->name('stock-movements.export');
        Route::get('/showroom/stock-movements', [StockMovementController::class, 'index'])
            ->name('stock-movements.index');
        Route::get('/showroom/reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/showroom/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/showroom/reports/sales/export', [ReportController::class, 'exportSales'])->name('reports.sales.export');
        Route::get('/showroom/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');

        Route::get('/sales', [SalesController::class, 'index'])->name('sales.index');
        Route::get('/sales/create', [SalesController::class, 'create'])->name('sales.create');
        Route::post('/sales', [SalesController::class, 'store'])->name('sales.store');
        Route::get('/sales/{order}', [SalesController::class, 'show'])->name('sales.show');
        Route::post('/sales/{order}/payments', [SalesController::class, 'storePayment'])->name('sales.payments.store');
        Route::get('/sales/{order}/returns/create', [SalesController::class, 'createReturn'])->name('sales.returns.create');
        Route::post('/sales/{order}/returns', [SalesController::class, 'storeReturn'])->name('sales.returns.store');

        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/export', [CustomerController::class, 'export'])->name('customers.export');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/customers/{customer}/history', [CustomerController::class, 'history'])->name('customers.history');
        Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    });

    Route::middleware('role:admin')->group(function (): void {
        Route::get('/notifications/poll', [NotificationController::class, 'poll'])->name('notifications.poll');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

        Route::get('/staff', [AuthController::class, 'staffIndex'])->name('staff.index');
        Route::post('/staff', [AuthController::class, 'staffStore'])
            ->middleware('throttle:10,1')
            ->name('staff.store');
        Route::post('/staff/two-factor/setup', [AuthController::class, 'setupTotp'])
            ->name('staff.two-factor.setup');
        Route::post('/staff/two-factor/confirm', [AuthController::class, 'confirmTotp'])
            ->middleware('throttle:10,1')
            ->name('staff.two-factor.confirm');
        Route::post('/staff/two-factor/recovery-codes', [AuthController::class, 'regenerateRecoveryCodes'])
            ->name('staff.two-factor.recovery-codes');
        Route::delete('/staff/two-factor', [AuthController::class, 'disableTotp'])
            ->name('staff.two-factor.disable');

        Route::get('/showroom/create', [ShowroomController::class, 'create'])->name('showroom.create');
        Route::post('/showroom', [ShowroomController::class, 'store'])->name('showroom.store');
        Route::get('/showroom/{id}/edit', [ShowroomController::class, 'edit'])->whereNumber('id')->name('showroom.edit');
        Route::put('/showroom/{id}', [ShowroomController::class, 'update'])->whereNumber('id')->name('showroom.update');
        Route::delete('/showroom/{id}', [ShowroomController::class, 'destroy'])->whereNumber('id')->name('showroom.destroy');

        Route::get('/showroom/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/showroom/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/showroom/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/showroom/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/showroom/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');

        Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
    });
});
