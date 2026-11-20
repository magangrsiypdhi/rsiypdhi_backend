<?php

use App\Http\Controllers\AuthController;
use App\Http\Responses\SuccessResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => SuccessResponse::make(
        data: $request->user()->load('roles'),
        message: 'User retrieved successfully.',
    ));

    Route::post('/logout', [AuthController::class, 'logout']);
});
