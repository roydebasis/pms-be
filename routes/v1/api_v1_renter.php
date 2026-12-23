<?php

use App\Http\Controllers\Api\V1\Renter\AuditEventController;
use App\Http\Controllers\Api\V1\Renter\AuthController;
use App\Http\Controllers\Api\V1\Renter\AvatarController;
use App\Http\Controllers\Api\V1\Renter\BillingController;
use App\Http\Controllers\Api\V1\Renter\DashboardController;
use App\Http\Controllers\Api\V1\Renter\DocumentController;
use App\Http\Controllers\Api\V1\Renter\InvitationController;
use App\Http\Controllers\Api\V1\Renter\LoginController;
use App\Http\Controllers\Api\V1\Renter\LogoutController;
use App\Http\Controllers\Api\V1\Renter\MaintenanceController;
use App\Http\Controllers\Api\V1\Renter\MeController;
use App\Http\Controllers\Api\V1\Renter\NotificationController;
use App\Http\Controllers\Api\V1\Renter\NotificationPreferenceController;
use App\Http\Controllers\Api\V1\Renter\PaymentProofController;
use App\Http\Controllers\Api\V1\Renter\ScopedDocumentController;
use App\Http\Controllers\Api\V1\Renter\SslCommerzController;
use Illuminate\Support\Facades\Route;

// Renter portal API — /api/v1/renter/*
Route::middleware('throttle:6,1')->group(function () {
    Route::post('/auth/login', LoginController::class);
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::get('/auth/verify/{tenant}', [AuthController::class, 'verify'])
        ->middleware('signed')
        ->name('renter.auth.verify');
});

Route::get('/documents/{document}/serve', [DocumentController::class, 'serve'])->name('renter.documents.serve');
Route::get('/payment-proofs/{proof}/serve', [PaymentProofController::class, 'serve'])
    ->name('renter.payments.proof.serve');
Route::get('/scoped-documents/{document}/serve', [ScopedDocumentController::class, 'serve'])
    ->name('renter.scoped-documents.serve');
Route::get('/avatars/{tenant}/serve', [AvatarController::class, 'serve'])->name('renter.avatars.serve');

Route::middleware('auth:tenant')->group(function () {
    Route::get('/auth/me', MeController::class)->name('renter.auth.me');
    Route::post('/auth/logout', LogoutController::class)->name('renter.auth.logout');
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::post('/avatar', [AvatarController::class, 'store']);
    Route::get('/avatar', [AvatarController::class, 'show']);
    Route::get('/audit-events', [AuditEventController::class, 'index']);
    Route::get('/leases', [DashboardController::class, 'leases']);
    Route::get('/payments', [BillingController::class, 'payments']);
    Route::post('/payments/sslcommerz/session', [SslCommerzController::class, 'store']);
    Route::get('/payment-methods', [PaymentProofController::class, 'methods']);
    Route::post('/payments/{payment}/proof', [PaymentProofController::class, 'store']);
    Route::get('/payments/{payment}/proof', [PaymentProofController::class, 'show']);
    Route::get('/leases/{lease}/ledger', [BillingController::class, 'ledger']);
    Route::get('/leases/{lease}/documents', [DocumentController::class, 'index']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read']);
    Route::get('/preferences', [NotificationPreferenceController::class, 'show']);
    Route::put('/preferences', [NotificationPreferenceController::class, 'update']);
    Route::get('/maintenance-requests', [MaintenanceController::class, 'index']);
    Route::post('/maintenance-requests', [MaintenanceController::class, 'store']);
    Route::get('/maintenance-requests/{maintenanceRequest}/comments', [MaintenanceController::class, 'comments']);
    Route::post('/maintenance-requests/{maintenance_request}/comment', [MaintenanceController::class, 'comment']);
    Route::get('/documents/{document}/download', [DocumentController::class, 'download']);
    Route::get('/documents/tenant', [ScopedDocumentController::class, 'tenantDocuments']);
    Route::get('/properties/{property}/documents', [ScopedDocumentController::class, 'propertyDocuments']);
    Route::get('/scoped-documents/{document}/download', [ScopedDocumentController::class, 'download']);
    Route::get('/invitations', [InvitationController::class, 'index']);
    Route::get('/invitations/{renterInvitation}', [InvitationController::class, 'show']);
    Route::post('/invitations/{renterInvitation}/accept', [InvitationController::class, 'accept']);
    Route::post('/invitations/{renterInvitation}/decline', [InvitationController::class, 'decline']);
});
