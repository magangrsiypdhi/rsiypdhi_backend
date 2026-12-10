<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardLayoutController;
use App\Http\Controllers\PasienController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'currentUserMiddleware'])->group(function () {
        Route::get('/current-user', [AuthController::class, 'getCurrentUser']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/ganti-password', [AuthController::class, 'changeOwnPassword']);
    });
});

Route::prefix('dashboard')->group(function () {
    Route::prefix('/layout')->group(function () {
        Route::middleware(['auth:sanctum', 'currentUserMiddleware'])->group(function () {
            Route::get('/menu-items', [DashboardLayoutController::class, 'getMenuListItems']);
        });
    });
});

Route::prefix('rawat-jalan')->group(function (){
    Route::prefix('/pasien')->group(function () {
        Route::get('/list', [PasienController::class, 'getPasienList']);
    });
});
