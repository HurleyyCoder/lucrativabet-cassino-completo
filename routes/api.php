<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider.
|
*/

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/wallet/pix/create', [App\Http\Controllers\Api\Wallet\PixController::class, 'create']);
    Route::post('/wallet/withdraw/pix', [App\Http\Controllers\Api\Wallet\WithdrawController::class, 'request']);
});

// Webhook endpoint (no auth)
Route::post('/wallet/pix/webhook', [App\Http\Controllers\Api\Wallet\PixController::class, 'webhook']);
