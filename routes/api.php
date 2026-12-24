<?php

use Illuminate\Support\Facades\Route;
use Junandia\Larawaba\Http\Controllers\WebhookController;

// Kita bungkus dengan middleware 'api' agar otomatis bypass CSRF.
// Daftarkan URL ini di Meta App Dashboard: https://domain-anda/api/whatsapp/webhook
Route::prefix('api/whatsapp')
    ->middleware('api')
    ->group(function () {
        Route::get('webhook', [WebhookController::class, 'verify']);
        Route::post('webhook', [WebhookController::class, 'handle']);
    });
