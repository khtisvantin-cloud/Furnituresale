<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CashierShiftController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderPaymentController;
use App\Http\Controllers\Api\OrderReturnController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\StockMovementController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

// Public endpoints (Health & Auth)
Route::get('/health', fn (): JsonResponse => response()->json([
    'success' => true,
    'message' => 'Furniture System API is running',
    'timestamp' => now()->toIso8601String(),
]));

Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1');
Route::post('/login/two-factor', [AuthController::class, 'verifyTwoFactor'])->middleware('throttle:10,1');
Route::post('/login/two-factor/resend', [AuthController::class, 'resendTwoFactor'])->middleware('throttle:5,1');

// Authenticated endpoints (Web, Postman, Android via Sanctum Bearer Token)
Route::middleware(['auth:sanctum'])->group(function (): void {
    // Auth profile & logout
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/me', [AuthController::class, 'updateProfile']);
    Route::put('/me/password', [AuthController::class, 'updatePassword']);
    Route::post('/logout', [AuthController::class, 'destroy']);

    // Dashboard summary
    Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

    // Products & Categories (Read access for Admin & Cashier)
    Route::get('/products', [ProductController::class, 'index'])
        ->middleware('abilities:products:read');
    Route::get('/products/{product}', [ProductController::class, 'show'])
        ->middleware('abilities:products:read');
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{category}', [CategoryController::class, 'show']);

    // Customers (Admin & Cashier)
    Route::get('/customers', [CustomerController::class, 'index']);
    Route::get('/customers/{customer}', [CustomerController::class, 'show']);
    Route::post('/customers', [CustomerController::class, 'store']);
    Route::put('/customers/{customer}', [CustomerController::class, 'update']);

    // Core Sales, Payments & Returns (Admin & Cashier)
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::post('/orders/{order}/payments', [OrderController::class, 'addPayment']);
    Route::post('/orders/{order}/returns', [OrderController::class, 'createReturn']);

    Route::get('/order-payments', [OrderPaymentController::class, 'index']);
    Route::post('/order-payments', [OrderPaymentController::class, 'store']);

    Route::get('/order-returns', [OrderReturnController::class, 'index']);
    Route::get('/order-returns/{orderReturn}', [OrderReturnController::class, 'show']);
    Route::post('/order-returns', [OrderReturnController::class, 'store']);

    // Cashier Shifts (Admin & Cashier)
    Route::get('/cashier-shifts', [CashierShiftController::class, 'index']);
    Route::get('/cashier-shifts/current', [CashierShiftController::class, 'current']);
    Route::post('/cashier-shifts/open', [CashierShiftController::class, 'open']);
    Route::post('/cashier-shifts/{shift}/close', [CashierShiftController::class, 'close']);
    Route::middleware('auth:sanctum')->group(function () {
    Route::post('/shifts/open', [CashierController::class, 'openShift']);
});

    // Admin-only Management (Inventory, Purchasing, Stock Adjustments, Staff)
    Route::middleware(['abilities:products:write', 'role:admin'])->group(function (): void {
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{product}', [ProductController::class, 'update']);
        Route::delete('/products/{product}', [ProductController::class, 'destroy']);

        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy']);

        Route::get('/suppliers', [SupplierController::class, 'index']);
        Route::get('/suppliers/{supplier}', [SupplierController::class, 'show']);
        Route::post('/suppliers', [SupplierController::class, 'store']);
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update']);
        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy']);

        Route::get('/purchases', [PurchaseController::class, 'index']);
        Route::get('/purchases/{purchase}', [PurchaseController::class, 'show']);
        Route::post('/purchases', [PurchaseController::class, 'store']);

        Route::get('/stock-movements', [StockMovementController::class, 'index']);
        Route::post('/stock-movements/adjust', [StockMovementController::class, 'adjust']);

        Route::get('/users', [UserController::class, 'index']);
        Route::get('/users/{user}', [UserController::class, 'show']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);
    });
});
