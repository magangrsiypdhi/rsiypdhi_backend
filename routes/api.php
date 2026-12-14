<?php

use App\Http\Controllers\Api\RiwayatKunjunganController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardLayoutController;
use App\Http\Controllers\PasienController;
use Illuminate\Support\Facades\Route;

/** AUTH */
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'ensureUserMiddleware'])->group(function () {
        Route::get('/current-user', [AuthController::class, 'getCurrentUser']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/ganti-password', [AuthController::class, 'changeOwnPassword']);
    });
});

/** DASHBOARD */
Route::prefix('dashboard')->group(function () {
    Route::prefix('/layout')->group(function () {
        Route::middleware(['auth:sanctum', 'ensureUserMiddleware'])->group(function () {
            Route::get('/menu-items', [DashboardLayoutController::class, 'getMenuListItems']);
        });
    });
});

/** RAWAT JALAN */
Route::prefix('rawat-jalan')->group(function () {
    Route::prefix('/pasien')->group(function () {
        Route::get('/list', [PasienController::class, 'getPasienList']);

        // Riwayat Kunjungan & Rekam Medis Pasien
        Route::prefix('/{pasienId}/riwayat-kunjungan')->group(function () {
            Route::get('/', [RiwayatKunjunganController::class, 'index']);
            Route::get('/{trxId}/resume-inap', [RiwayatKunjunganController::class, 'resumeInap'])
                ->where('trxId', '[A-Za-z0-9\-_]+');
            Route::get('/{trxId}', [RiwayatKunjunganController::class, 'show'])
                ->where('trxId', '[A-Za-z0-9\-_]+');
        });
    });
});



Route::prefix('pasien/{pasienId}/riwayat-kunjungan')->group(function () {
    Route::get('/', [RiwayatKunjunganController::class, 'index']);
    Route::get('/{trxId}', [RiwayatKunjunganController::class, 'show']);
    Route::get('/{trxId}/resume-inap', [RiwayatKunjunganController::class, 'resumeInap']);
});