<?php

use App\Http\Controllers\Api\V1\Webhook\SslCommerzWebhookController;
use App\Http\Controllers\Api\V1\Webhook\StripeWebhookController;
use Illuminate\Support\Facades\Route;

// Signature-verified webhooks — no auth guard.
Route::post('/stripe', StripeWebhookController::class)->name('webhooks.stripe');

// SSLCommerz IPN is validated via its Order Validation API, not a signature.
Route::post('/sslcommerz/ipn', [SslCommerzWebhookController::class, 'ipn'])
    ->name('webhooks.sslcommerz.ipn');
Route::match(['get', 'post'], '/sslcommerz/success', [SslCommerzWebhookController::class, 'success'])
    ->name('webhooks.sslcommerz.success');
Route::match(['get', 'post'], '/sslcommerz/fail', [SslCommerzWebhookController::class, 'fail'])
    ->name('webhooks.sslcommerz.fail');
Route::match(['get', 'post'], '/sslcommerz/cancel', [SslCommerzWebhookController::class, 'cancel'])
    ->name('webhooks.sslcommerz.cancel');
