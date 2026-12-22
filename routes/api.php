<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BannerPasienController;
use App\Http\Controllers\DashboardLayoutController;
use App\Http\Controllers\PasienController;
use App\Http\Controllers\PengkajianKeperawatanController;
use App\Http\Controllers\RisikoJatuhGiziController;
use App\Http\Controllers\AsesmenKeperawatanController;
use App\Http\Controllers\AsesmenPsikososialController;
use App\Http\Controllers\PengkajianSpiritualController;
use App\Http\Controllers\AsesmenLanjutanController;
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
        Route::get('/riwayat-kunjungan', [PasienController::class, 'getRiwayatKunjunganPasien']);

        Route::prefix('/{pasienId}')->group(function () {
            Route::get('/banner', [BannerPasienController::class, 'show']);
            Route::get('/pengkajian-keperawatan', [PengkajianKeperawatanController::class, 'show']);
            Route::post('/pengkajian-keperawatan', [PengkajianKeperawatanController::class, 'store']);
            Route::get('/risiko-jatuh-gizi', [RisikoJatuhGiziController::class, 'show']);
            Route::get('/asesmen-keperawatan', [AsesmenKeperawatanController::class, 'show']);
            Route::post('/asesmen-keperawatan/simpan-semua', [AsesmenKeperawatanController::class, 'saveAll']);
            Route::get('/asesmen-psikososial', [AsesmenPsikososialController::class, 'show']);
            Route::get('/pengkajian-spiritual', [PengkajianSpiritualController::class, 'show']);
            Route::get('/asesmen-lanjutan', [AsesmenLanjutanController::class, 'show']);
            Route::post('/asesmen-lanjutan', [AsesmenLanjutanController::class, 'store']);
            Route::post('/pengkajian-spiritual', [PengkajianSpiritualController::class, 'store']);
            Route::post('/asesmen-psikososial', [AsesmenPsikososialController::class, 'store']);
            Route::post('/asesmen-keperawatan/tindakan-mandiri', [AsesmenKeperawatanController::class, 'saveTindakanMandiri']);
            Route::post('/asesmen-keperawatan/diagnosa', [AsesmenKeperawatanController::class, 'storeDiagnosa']);
            Route::delete('/asesmen-keperawatan/diagnosa/{seqNo}', [AsesmenKeperawatanController::class, 'deleteDiagnosa']);
            Route::get('/master-diagnosa-keperawatan', [AsesmenKeperawatanController::class, 'masterDiagnosa']);
        });

        Route::prefix('/{trx_id}')->group(function () {
            Route::get('/detail-kunjungan', [PasienController::class, 'getDetailRiwayatKunjunganPasien']);
            Route::get('/lab-radiologi', [PasienController::class, 'getLabRadiologi']);
        });
    });
});