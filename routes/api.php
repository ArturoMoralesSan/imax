<?php

use App\Http\Controllers\Public\MercadoPagoWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('mercadopago/webhook', MercadoPagoWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('mercadopago.webhook');
