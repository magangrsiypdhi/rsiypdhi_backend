<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
 * Exposes the current CSRF token in the response body.
 *
 * The frontend and backend run on different sites (e.g. *.up.railway.app),
 * so JavaScript on the frontend cannot read the backend's XSRF-TOKEN cookie.
 * The SPA fetches this endpoint instead and sends the token back through the
 * X-CSRF-TOKEN header.
 */
Route::get('/webservice/csrf-token', function () {
    return response()->json(['token' => csrf_token()]);
});
