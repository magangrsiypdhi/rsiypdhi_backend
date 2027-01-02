<?php

use App\Http\Controllers\AsesmenAwalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BannerPasienController;
use App\Http\Controllers\CopyRekamMedisController;
use App\Http\Controllers\DashboardLayoutController;
use App\Http\Controllers\EntryPemeriksaanController;
use App\Http\Controllers\PasienController;
use App\Http\Middleware\EnsureMedisDateIsToday;
use Illuminate\Support\Facades\Route;

/** AUTH */
Route::prefix('auth')->group(function () {
    Route::get('/dokter', [AuthController::class, 'getDokter']);
    Route::get('/poli_dokter', [AuthController::class, 'getPoliDokter']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'ensureUserMiddleware'])->group(function () {
        Route::get('/current_user', [AuthController::class, 'getCurrentUser']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/ganti_password', [AuthController::class, 'changeOwnPassword']);
    });
});

/** DASHBOARD */
Route::prefix('dashboard')->group(function () {
    Route::prefix('/layout')->group(function () {
        Route::middleware(['auth:sanctum', 'ensureUserMiddleware'])->group(function () {
            Route::get('/menu_items', [DashboardLayoutController::class, 'getMenuListItems']);
        });
    });
});

/** RAWAT JALAN */
Route::prefix('rawat_jalan')->group(function () {
    Route::prefix('/pasien')->group(function () {
        Route::get('/list_dokter', [PasienController::class, 'getPasienListDokter']);
        Route::get('/list', [PasienController::class, 'getPasienList']);

        // PASIEN
        Route::prefix('{pasien_id}')->group(function () {

            // REKAM MEDIS
            Route::prefix('rekam_medis')->group(function () {
                Route::get('/riwayat_kunjungan', [PasienController::class, 'getRiwayatKunjunganPasien']);
                Route::get('/detail_kunjungan', [PasienController::class, 'getDetailRiwayatKunjunganPasien']);
                Route::get('/lab_radiologi', [PasienController::class, 'getLabRadiologi']);

                Route::middleware(['auth:sanctum', 'ensureUserMiddleware', EnsureMedisDateIsToday::class])
                    ->group(function () {
                        Route::post('/copy-diagnosa', [CopyRekamMedisController::class, 'copyDiagnosa']);
                        Route::post('/copy-procedure', [CopyRekamMedisController::class, 'copyProcedure']);
                        Route::post('/copy-subjektif', [CopyRekamMedisController::class, 'copySubjektif']);
                        Route::post('/copy-objektif', [CopyRekamMedisController::class, 'copyObjektif']);
                    });
            });

            // ENTRY PEMERIKSAAN
            Route::prefix('/entry_pemeriksaan')
                ->middleware(EnsureMedisDateIsToday::class)
                ->group(function () {

                    // ANAMNESA
                    Route::get('/anamnesa', [EntryPemeriksaanController::class, 'getAnamnesa']);
                    Route::post('/anamnesa', [EntryPemeriksaanController::class, 'saveAnamnesa']);
                    Route::post('/anamnesa/riwayat/delete', [EntryPemeriksaanController::class, 'deleteListRiwayatAnamnesa']);

                    // VITAL SIGN
                    Route::get('/vital_sign', [EntryPemeriksaanController::class, 'getVitalSign']);
                    Route::post('/vital_sign', [EntryPemeriksaanController::class, 'saveVitalSign']);
                    Route::post('/vital_sign/riwayat/delete', [EntryPemeriksaanController::class, 'deleteListRiwayatVitalSign']);

                    // PERMASALAHAN MEDIS & SASARAN
                    Route::get('/permasalahan_medis/search', [EntryPemeriksaanController::class, 'searchMasalahMedis']);
                    Route::get('/permasalahan_medis', [EntryPemeriksaanController::class, 'getMasalahMedis']);
                    Route::post('/permasalahan_medis', [EntryPemeriksaanController::class, 'saveMasalahMedis']);
                    Route::post('/permasalahan_medis/delete', [EntryPemeriksaanController::class, 'deleteMasalahMedis']);

                    // DIAGNOSA & KASUS
                    Route::get('/diagnosa', [EntryPemeriksaanController::class, 'getDiagnosa']);
                    Route::get('/diagnosa/master', [EntryPemeriksaanController::class, 'searchDiagnosaMaster']);
                    Route::post('/diagnosa', [EntryPemeriksaanController::class, 'saveDiagnosa']);
                    Route::post('/diagnosa/kasus', [EntryPemeriksaanController::class, 'updateStatusKasus']);
                    Route::post('/diagnosa/delete', [EntryPemeriksaanController::class, 'deleteDiagnosa']);

                    // PROSEDUR (ICD-9 CM)
                    Route::get('/prosedur', [EntryPemeriksaanController::class, 'getProsedur']);
                    Route::get('/prosedur/master', [EntryPemeriksaanController::class, 'searchProsedurMaster']);
                    Route::post('/prosedur', [EntryPemeriksaanController::class, 'saveProsedur']);
                    Route::post('/prosedur/delete', [EntryPemeriksaanController::class, 'deleteProsedur']);

                    // RESEP OBAT
                    Route::get('/resep', [EntryPemeriksaanController::class, 'getResep']);
                    Route::get('/resep/obat/master', [EntryPemeriksaanController::class, 'searchObatMaster']);
                    Route::post('/resep', [EntryPemeriksaanController::class, 'saveResepItem']);
                    Route::post('/resep/delete', [EntryPemeriksaanController::class, 'deleteResepItem']);
                    Route::post('/resep/delete-all', [EntryPemeriksaanController::class, 'deleteAllResep']);

                    // TINDAKAN BILLING
                    Route::get('/tindakan', [EntryPemeriksaanController::class, 'getTindakan']);
                    Route::get('/tindakan/master', [EntryPemeriksaanController::class, 'searchTindakanMaster']);
                    Route::post('/tindakan', [EntryPemeriksaanController::class, 'saveTindakan']);
                    Route::post('/tindakan/delete', [EntryPemeriksaanController::class, 'deleteTindakan']);

                    // HISTORI & SUBMIT PEMERIKSAAN
                    Route::get('/histori', [EntryPemeriksaanController::class, 'getHistoriKunjungan']);
                    Route::get('/histori/resep', [EntryPemeriksaanController::class, 'lihatResepHistori']);
                    Route::post('/submit', [EntryPemeriksaanController::class, 'submitPemeriksaan']);
                });

            // ASESMEN AWAL
            Route::prefix('/asesmen_awal')
                ->middleware(EnsureMedisDateIsToday::class)
                ->group(function () {
                    Route::get('/latest_medis', [AsesmenAwalController::class, 'latestMedisId']);
                    Route::post('/laboratorium/copy-diagnosa', [AsesmenAwalController::class, 'copyLatestDiagnosaForLaboratorium']);

                    // ASESMEN KEPERAWATAN
                    Route::get('/keperawatan', [AsesmenAwalController::class, 'showKeperawatan']);
                    Route::post('/keperawatan', [AsesmenAwalController::class, 'saveAll']);
                    Route::post('/keperawatan/resiko_tinggi', [AsesmenAwalController::class, 'saveResikoTinggi']);
                    Route::post('/keperawatan/tindakan_mandiri', [AsesmenAwalController::class, 'saveTindakanMandiri']);
                    Route::get('/keperawatan/obat/master', [AsesmenAwalController::class, 'searchMasterObat']);
                    Route::post('/keperawatan/obat', [AsesmenAwalController::class, 'addRekonsiliasiObat']);
                    Route::post('/keperawatan/obat/delete', [AsesmenAwalController::class, 'deleteRekonsiliasiObat']);
                    Route::get('/keperawatan/diagnosa/master', [AsesmenAwalController::class, 'searchMasterDiagnosa']);
                    Route::post('/keperawatan/diagnosa', [AsesmenAwalController::class, 'storeDiagnosa']);
                    Route::post('/keperawatan/diagnosa/delete', [AsesmenAwalController::class, 'deleteDiagnosa']);

                    // PENGKAJIAN KEPERAWATAN
                    Route::get('/pengkajian_keperawatan', [AsesmenAwalController::class, 'showPengkajianKeperawatan']);
                    Route::get('/pengkajian_keperawatan/latest', [AsesmenAwalController::class, 'latestPengkajianKeperawatan']);
                    Route::get('/pengkajian_keperawatan/history', [AsesmenAwalController::class, 'historyPengkajianKeperawatan']);
                    Route::post('/pengkajian_keperawatan', [AsesmenAwalController::class, 'storePengkajianKeperawatan']);

                    // RISIKO JATUH & SKRINING GIZI
                    Route::get('/risiko_jatuh_gizi', [AsesmenAwalController::class, 'showRisikoJatuhGizi']);
                    Route::post('/risiko_jatuh_gizi', [AsesmenAwalController::class, 'storeRisikoJatuhGizi']);

                    // ASESMEN PSIKOSOSIAL
                    Route::get('/psikososial', [AsesmenAwalController::class, 'showPsikososial']);

                    // PENGKAJIAN SPIRITUAL
                    Route::get('/spiritual', [AsesmenAwalController::class, 'showSpiritual']);
                    Route::post('/spiritual', [AsesmenAwalController::class, 'storeSpiritual']);

                    // ASESMEN LANJUTAN (PENCEGAHAN RISIKO JATUH)
                    Route::get('/lanjutan', [AsesmenAwalController::class, 'showLanjutan']);
                    Route::post('/lanjutan', [AsesmenAwalController::class, 'storeLanjutan']);
                });

            // BANNER PASIEN
            Route::get('/banner', [BannerPasienController::class, 'getBannerPasien']);
        });
    });
});
