<?php

use App\Http\Controllers\Inertia\InertiaAsesmenAwalController;
use App\Http\Controllers\Inertia\InertiaAuthController;
use App\Http\Controllers\Inertia\InertiaCopyRekamMedisController;
use App\Http\Controllers\Inertia\InertiaEntryPemeriksaanController;
use App\Http\Controllers\Inertia\InertiaPasienController;
use App\Http\Controllers\PasienController;
use App\Http\Middleware\EnsureMedisDateIsToday;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('index'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [InertiaAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [InertiaAuthController::class, 'login']);
});

Route::middleware(['auth', 'ensureWebUserMiddleware'])->group(function () {
    Route::post('/logout', [InertiaAuthController::class, 'logout'])->name('logout');
    Route::get('/ganti_password', [InertiaAuthController::class, 'showChangePassword']);
    Route::post('/ganti_password', [InertiaAuthController::class, 'changePassword']);

    Route::prefix('dashboard')->group(function () {
        Route::get('/', fn () => Inertia::render('dashboard/index'));

        Route::prefix('rawat_jalan')->group(function () {
            Route::prefix('pasien')->group(function () {
                Route::get('/', fn () => redirect('/dashboard/rawat_jalan/pasien/list'));
                Route::get('/list', [InertiaPasienController::class, 'list']);

                Route::prefix('{pasien_id}')->group(function () {
                    Route::get('/', function (Request $request, string $pasien_id) {
                        $query = $request->getQueryString();
                        $target = "/dashboard/rawat_jalan/pasien/{$pasien_id}/rekam_medis";

                        return redirect($query ? "{$target}?{$query}" : $target);
                    });

                    Route::get('/rekam_medis', [InertiaPasienController::class, 'rekamMedis']);
                    Route::prefix('/rekam_medis')
                        ->middleware(EnsureMedisDateIsToday::class)
                        ->group(function () {
                            Route::post('/copy-subjektif', [InertiaCopyRekamMedisController::class, 'copySubjektif']);
                            Route::post('/copy-objektif', [InertiaCopyRekamMedisController::class, 'copyObjektif']);
                            Route::post('/copy-diagnosa', [InertiaCopyRekamMedisController::class, 'copyDiagnosa']);
                            Route::post('/copy-procedure', [InertiaCopyRekamMedisController::class, 'copyProcedure']);
                        });
                    Route::get('/assesment_awal', [InertiaPasienController::class, 'assesmentAwal'])
                        ->middleware(EnsureMedisDateIsToday::class);
                    Route::prefix('/asesmen_awal')
                        ->middleware(EnsureMedisDateIsToday::class)
                        ->group(function () {
                            Route::post('/keperawatan', [InertiaAsesmenAwalController::class, 'saveAll']);
                            Route::post('/keperawatan/resiko_tinggi', [InertiaAsesmenAwalController::class, 'saveResikoTinggi']);
                            Route::post('/keperawatan/tindakan_mandiri', [InertiaAsesmenAwalController::class, 'saveTindakanMandiri']);
                            Route::post('/keperawatan/obat', [InertiaAsesmenAwalController::class, 'addRekonsiliasiObat']);
                            Route::post('/keperawatan/obat/delete', [InertiaAsesmenAwalController::class, 'deleteRekonsiliasiObat']);
                            Route::post('/keperawatan/diagnosa', [InertiaAsesmenAwalController::class, 'storeDiagnosa']);
                            Route::post('/keperawatan/diagnosa/delete', [InertiaAsesmenAwalController::class, 'deleteDiagnosa']);
                            Route::post('/pengkajian_keperawatan', [InertiaAsesmenAwalController::class, 'storePengkajianKeperawatan']);
                            Route::post('/laboratorium/copy-diagnosa', [InertiaAsesmenAwalController::class, 'copyLatestDiagnosaForLaboratorium']);
                        });

                    Route::prefix('/entry_pemeriksaan')
                        ->middleware(EnsureMedisDateIsToday::class)
                        ->group(function () {
                            Route::get('/', [InertiaPasienController::class, 'entryPemeriksaan']);
                            Route::post('/anamnesa', [InertiaEntryPemeriksaanController::class, 'saveAnamnesa']);
                            Route::post('/vital_sign', [InertiaEntryPemeriksaanController::class, 'saveVitalSign']);
                            Route::post('/permasalahan_medis', [InertiaEntryPemeriksaanController::class, 'saveMasalahMedis']);
                            Route::post('/permasalahan_medis/delete', [InertiaEntryPemeriksaanController::class, 'deleteMasalahMedis']);
                            Route::post('/diagnosa', [InertiaEntryPemeriksaanController::class, 'saveDiagnosa']);
                            Route::post('/diagnosa/kasus', [InertiaEntryPemeriksaanController::class, 'updateStatusKasus']);
                            Route::post('/diagnosa/delete', [InertiaEntryPemeriksaanController::class, 'deleteDiagnosa']);
                            Route::post('/prosedur', [InertiaEntryPemeriksaanController::class, 'saveProsedur']);
                            Route::post('/prosedur/delete', [InertiaEntryPemeriksaanController::class, 'deleteProsedur']);
                            Route::post('/resep', [InertiaEntryPemeriksaanController::class, 'saveResepItem']);
                            Route::post('/resep/delete', [InertiaEntryPemeriksaanController::class, 'deleteResepItem']);
                            Route::post('/resep/delete-all', [InertiaEntryPemeriksaanController::class, 'deleteAllResep']);
                            Route::post('/resep/copy', [InertiaEntryPemeriksaanController::class, 'copyResep']);
                            Route::post('/tindakan', [InertiaEntryPemeriksaanController::class, 'saveTindakan']);
                            Route::post('/tindakan/delete', [InertiaEntryPemeriksaanController::class, 'deleteTindakan']);
                            Route::post('/submit', [InertiaEntryPemeriksaanController::class, 'submitPemeriksaan']);
                        });
                    Route::get('/surat', [InertiaPasienController::class, 'surat']);
                });
            });
        });

        /*
         * Backward compatibility: the pasien pages moved under the
         * rawat_jalan prefix. Old links keep working via redirects.
         */
        Route::prefix('pasien')->group(function () {
            Route::get('/', fn () => redirect('/dashboard/rawat_jalan/pasien/list'));
            Route::get('/list', fn () => redirect('/dashboard/rawat_jalan/pasien/list'));

            Route::get('/{pasien_id}', function (Request $request, string $pasien_id) {
                $query = $request->getQueryString();
                $target = "/dashboard/rawat_jalan/pasien/{$pasien_id}/rekam_medis";

                return redirect($query ? "{$target}?{$query}" : $target);
            });

            Route::get('/{pasien_id}/{page}', function (string $pasien_id, string $page) {
                $allowed = ['rekam_medis', 'assesment_awal', 'entry_pemeriksaan', 'surat'];
                $page = in_array($page, $allowed, true) ? $page : 'rekam_medis';

                return redirect("/dashboard/rawat_jalan/pasien/{$pasien_id}/{$page}");
            });
        });
    });
});

/*
 * Exposes the current CSRF token in the response body.
 *
 * The frontend and backend run on different sites (e.g. *.up.railway.app),
 * so JavaScript on the frontend cannot read the backend's XSRF-TOKEN cookie.
 * The SPA fetches this endpoint instead and sends the token back through the
 * X-CSRF-TOKEN header.
 */
Route::get('/api/csrf-token', function () {
    return response()->json(['token' => csrf_token()]);
});