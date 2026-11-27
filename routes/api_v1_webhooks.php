<?php

use App\Http\Controllers\Api\V1\Webhook\StripeWebhookController;
use Illuminate\Support\Facades\Route;

// Signature-verified webhooks — no auth guard.
Route::post('/stripe', StripeWebhookController::class)->name('webhooks.stripe');
