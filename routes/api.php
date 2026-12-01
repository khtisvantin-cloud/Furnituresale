<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1');

Route::middleware(['auth:sanctum'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy']);

    Route::get('/products', [ProductController::class, 'index'])
        ->middleware('abilities:products:read');

    Route::middleware(['abilities:products:write', 'role:admin'])->group(function (): void {
        Route::post('/products', [ProductController::class, 'store']);
        Route::delete('/products/{product}', [ProductController::class, 'destroy']);
    });
});
