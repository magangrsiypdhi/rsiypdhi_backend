<?php

use App\Http\Controllers\Inertia\InertiaAuthController;
use App\Http\Controllers\Inertia\InertiaPasienController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('index'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [InertiaAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [InertiaAuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [InertiaAuthController::class, 'logout'])->name('logout');
    Route::get('/ganti_password', [InertiaAuthController::class, 'showChangePassword']);
    Route::post('/ganti_password', [InertiaAuthController::class, 'changePassword']);

    Route::prefix('dashboard')->group(function () {
        Route::get('/', fn () => Inertia::render('dashboard/index'));

        Route::prefix('pasien')->group(function () {
            Route::get('/', fn () => redirect('/dashboard/pasien/list'));
            Route::get('/list', [InertiaPasienController::class, 'list']);

            Route::prefix('{pasien_id}')->group(function () {
                Route::get('/', function (Request $request, string $pasien_id) {
                    $query = $request->getQueryString();
                    $target = "/dashboard/pasien/{$pasien_id}/rekam_medis";

                    return redirect($query ? "{$target}?{$query}" : $target);
                });
                Route::get('/rekam_medis', [InertiaPasienController::class, 'rekamMedis']);
                Route::get('/assesment_awal', [InertiaPasienController::class, 'assesmentAwal']);
                Route::get('/entry_pemeriksaan', [InertiaPasienController::class, 'entryPemeriksaan']);
                Route::get('/surat', [InertiaPasienController::class, 'surat']);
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
