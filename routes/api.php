<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardLayoutController;
use App\Http\Controllers\EntryPemeriksaanController;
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
Route::prefix('rawat-jalan')->group(function (){
    Route::prefix('/pasien')->group(function () {
        Route::get('/list', [PasienController::class, 'getPasienList']);

        // PASIEN
        Route::prefix('{pasien_id}')->group(function () {
            
            // REKAM MEDIS
            Route::prefix('rekam-medis')->group(function () {
                Route::get('/riwayat-kunjungan', [PasienController::class, 'getRiwayatKunjunganPasien']);
                Route::get('/detail-kunjungan', [PasienController::class, 'getDetailRiwayatKunjunganPasien']);
                Route::get('/lab-radiologi', [PasienController::class, 'getLabRadiologi']);
            });
            
            // ENTRY PEMERIKSAAN
            Route::prefix('/entry-pemeriksaan')->group(function () {
                Route::get('/anamnesa', [EntryPemeriksaanController::class, 'getAnamnesa']);
                Route::post('/anamnesa', [EntryPemeriksaanController::class, 'saveAnamnesa']);

                Route::get('/vital-sign', [EntryPemeriksaanController::class, 'getVitalSign']);
                Route::post('/vital-sign', [EntryPemeriksaanController::class, 'saveVitalSign']);
            });
        });
    });
});
