<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardLayoutController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/current-user', [AuthController::class, 'currentUser']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/ganti-password', [AuthController::class, 'changeOwnPassword']);
    });
});

Route::prefix('dashboard')->group(function () {
    Route::prefix('/layout')->group(function () {
        Route::middleware(['auth:sanctum', 'role:admin,dokter,perawat'])->group(function () {
            Route::get('/menu-items', [DashboardLayoutController::class, 'menuListItems']);
        });
    });
});
