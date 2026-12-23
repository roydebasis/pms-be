<?php

use App\Http\Controllers\Api\V1\AuditEventController;
use App\Http\Controllers\Api\V1\Auth\ForgotPasswordController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Auth\ResetPasswordController;
use App\Http\Controllers\Api\V1\AvatarController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DocumentCategoryController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\ExpenseController;
use App\Http\Controllers\Api\V1\GuarantorController;
use App\Http\Controllers\Api\V1\LeaseController;
use App\Http\Controllers\Api\V1\LeaseRentRevisionController;
use App\Http\Controllers\Api\V1\MaintenanceRequestController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\NotificationPreferenceController;
use App\Http\Controllers\Api\V1\OccupantController;
use App\Http\Controllers\Api\V1\Organization\ActivateOrganizationController;
use App\Http\Controllers\Api\V1\OrganizationController;
use App\Http\Controllers\Api\V1\OrganizationRenterController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PaymentProofController;
use App\Http\Controllers\Api\V1\PaymentRefundController;
use App\Http\Controllers\Api\V1\PersonalAccessTokenController;
use App\Http\Controllers\Api\V1\PropertyController;
use App\Http\Controllers\Api\V1\PropertyDocumentController;
use App\Http\Controllers\Api\V1\RentChargeController;
use App\Http\Controllers\Api\V1\RenterInvitationController;
use App\Http\Controllers\Api\V1\RentIncrementProposalController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SslCommerzController;
use App\Http\Controllers\Api\V1\TenantDocumentController;
use App\Http\Controllers\Api\V1\UnitController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\UserRoleController;
use Illuminate\Support\Facades\Route;

/**
 * Authentication Routes
 */
Route::prefix('auth')->group(function () {
    Route::post('/register', RegisterController::class);
    Route::post('login', LoginController::class);
    Route::post('/forgot-password', ForgotPasswordController::class);
    Route::post('/reset-password', ResetPasswordController::class);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', LogoutController::class);
        Route::get('/me', MeController::class)->name('auth.me');
    });
});
Route::get('/expenses/{expense}/receipt/serve', [ExpenseController::class, 'serveReceipt'])
    ->name('expenses.receipt.serve');
Route::get('/payment-proofs/{proof}/serve', [PaymentProofController::class, 'serve'])
    ->name('payments.proof.serve');
Route::get('/tenant-documents/{document}/serve', [TenantDocumentController::class, 'serve'])
    ->name('staff.tenant-documents.serve');
Route::get('/property-documents/{document}/serve', [PropertyDocumentController::class, 'serve'])
    ->name('staff.property-documents.serve');
Route::get('/occupant-identity-documents/{occupant}/serve', [OccupantController::class, 'serveIdentityDocument'])
    ->name('staff.occupant-identity-documents.serve');
Route::get('/occupant-documents/{occupant}/serve', [OccupantController::class, 'serveDocument'])
    ->name('staff.occupant-documents.serve');
Route::get('/lease-documents/{document}/serve', [DocumentController::class, 'serve'])
    ->name('staff.lease-documents.serve');
Route::get('/user-avatars/{user}/serve', [AvatarController::class, 'serveUserAvatar'])
    ->name('staff.user-avatars.serve');
Route::get('/organization-logos/{organization}/serve', [AvatarController::class, 'serveOrganizationLogo'])
    ->name('staff.organization-logos.serve');

/**
 * Protected routes
 */
Route::middleware(['auth:sanctum', 'resolve.organization', 'check.plan'])->group(function () {
    Route::post('/organizations/{organization}/activate', ActivateOrganizationController::class);
    Route::post('/organizations', [OrganizationController::class, 'store']);
    Route::put('/organizations/{organization}', [OrganizationController::class, 'update']);
    Route::apiResource('organizations.renters', OrganizationRenterController::class);
    Route::get('/document-categories', DocumentCategoryController::class);
    Route::post('/users/{targetUser}/avatar', [AvatarController::class, 'storeUserAvatar']);
    Route::get('/users/{targetUser}/avatar', [AvatarController::class, 'userAvatar']);
    Route::post('/organizations/{organization}/logo', [AvatarController::class, 'storeOrganizationLogo']);
    Route::get('/organizations/{organization}/logo', [AvatarController::class, 'organizationLogo']);
    Route::get('/audit-events', [AuditEventController::class, 'index']);
    Route::get('/organizations/{organization}/renters/{renter}/documents', [TenantDocumentController::class, 'index']);
    Route::post('/organizations/{organization}/renters/{renter}/documents', [TenantDocumentController::class, 'store']);
    Route::get('/organizations/{organization}/renters/{renter}/documents/{document}/download', [TenantDocumentController::class, 'download']);
    Route::apiResource('properties', PropertyController::class);
    Route::get('/properties/{property}/documents', [PropertyDocumentController::class, 'index']);
    Route::post('/properties/{property}/documents', [PropertyDocumentController::class, 'store']);
    Route::get('/properties/{property}/documents/{document}/download', [PropertyDocumentController::class, 'download']);
    Route::get('/units/vacant', [UnitController::class, 'vacant']);
    Route::apiResource('properties.units', UnitController::class)->shallow();
    Route::apiResource('leases', LeaseController::class);
    Route::post('/leases/{lease}/terminate', [LeaseController::class, 'terminate']);
    Route::get('/leases/{lease}/rent-revisions', [LeaseRentRevisionController::class, 'index']);

    Route::get('/leases/{lease}/documents', [DocumentController::class, 'index']);
    Route::post('/leases/{lease}/documents', [DocumentController::class, 'store']);
    Route::get('/leases/{lease}/document-checklist', [DocumentController::class, 'checklist']);
    Route::get('/leases/{lease}/documents/{document}/download', [DocumentController::class, 'download']);

    Route::get('/leases/{lease}/occupants', [OccupantController::class, 'index']);
    Route::post('/leases/{lease}/occupants', [OccupantController::class, 'store']);
    Route::get('/leases/{lease}/occupants/{occupant}/document', [OccupantController::class, 'document']);
    Route::post('/leases/{lease}/occupants/{occupant}/document', [OccupantController::class, 'storeDocument']);
    Route::post('/leases/{lease}/occupants/{occupant}/identity-document', [OccupantController::class, 'storeIdentityDocument']);
    Route::get('/leases/{lease}/occupants/{occupant}/identity-document', [OccupantController::class, 'identityDocument']);
    Route::get('/leases/{lease}/occupants/{occupant}', [OccupantController::class, 'show']);
    Route::put('/leases/{lease}/occupants/{occupant}', [OccupantController::class, 'update']);
    Route::patch('/leases/{lease}/occupants/{occupant}', [OccupantController::class, 'update']);
    Route::delete('/leases/{lease}/occupants/{occupant}', [OccupantController::class, 'destroy']);

    Route::get('/leases/{lease}/guarantors', [GuarantorController::class, 'index']);
    Route::post('/leases/{lease}/guarantors', [GuarantorController::class, 'store']);
    Route::get('/leases/{lease}/guarantors/{guarantor}', [GuarantorController::class, 'show']);
    Route::put('/leases/{lease}/guarantors/{guarantor}', [GuarantorController::class, 'update']);
    Route::patch('/leases/{lease}/guarantors/{guarantor}', [GuarantorController::class, 'update']);
    Route::delete('/leases/{lease}/guarantors/{guarantor}', [GuarantorController::class, 'destroy']);

    Route::get('/dashboard/summary', DashboardController::class);
    Route::get('/reports/monthly-income', [ReportController::class, 'monthlyIncome']);
    Route::get('/reports/property-income', [ReportController::class, 'propertyIncome']);
    Route::get('/reports/income-vs-expense', [ReportController::class, 'incomeVsExpense']);
    Route::get('/reports/export', [ReportController::class, 'export']);

    Route::apiResource('expenses', ExpenseController::class);
    Route::post('/expenses/{expense}/receipt', [ExpenseController::class, 'uploadReceipt']);
    Route::get('/expenses/{expense}/receipt', [ExpenseController::class, 'receipt']);

    Route::apiResource('maintenance-requests', MaintenanceRequestController::class);
    Route::get('/maintenance-requests/{maintenanceRequest}/comments', [MaintenanceRequestController::class, 'comments']);
    Route::post('/maintenance-requests/{maintenance_request}/comment', [MaintenanceRequestController::class, 'comment']);

    Route::post('/payments/intent', [PaymentController::class, 'createIntent']);
    Route::post('/payments', [PaymentController::class, 'store']);
    Route::get('/payments', [PaymentController::class, 'index']);
    Route::post('/payments/sslcommerz/session', [SslCommerzController::class, 'store']);
    Route::get('/payments/sslcommerz/sessions/{paymentSession}', [SslCommerzController::class, 'show']);
    Route::post('/payments/{payment}/refunds', [PaymentRefundController::class, 'store']);
    Route::get('/payments/{payment}/refunds', [PaymentRefundController::class, 'index']);
    Route::get('/payment-refunds/{paymentRefund}', [PaymentRefundController::class, 'show']);
    Route::get('/payment-methods', [PaymentProofController::class, 'methods']);
    Route::post('/payments/{payment}/proof', [PaymentProofController::class, 'store']);
    Route::get('/payments/{payment}/proof', [PaymentProofController::class, 'show']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read']);

    Route::get('/rent-charges', [RentChargeController::class, 'index']);
    Route::post('/rent-charges', [RentChargeController::class, 'store']);
    Route::post('/rent-charges/{rentCharge}/resend-invoice', [RentChargeController::class, 'resendInvoice']);

    Route::get('/rent-increment-proposals', [RentIncrementProposalController::class, 'index']);
    Route::post('/rent-increment-proposals', [RentIncrementProposalController::class, 'store']);
    Route::post('/rent-increment-proposals/{proposal}/approve', [RentIncrementProposalController::class, 'approve']);
    Route::post('/rent-increment-proposals/{proposal}/reject', [RentIncrementProposalController::class, 'reject']);

    //    Route::get('/dashboard/summary', [\App\Http\Controllers\Api\DashboardController::class, 'summary']);

    Route::get('/roles', [RoleController::class, 'index']);
    Route::get('/roles/available-permissions', [RoleController::class, 'availablePermissions']);
    Route::post('/roles', [RoleController::class, 'store']);
    Route::put('/roles/{role}', [RoleController::class, 'update']);
    Route::delete('/roles/{role}', [RoleController::class, 'destroy']);

    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::get('/users/{targetUser}', [UserController::class, 'show']);
    Route::put('/users/{targetUser}', [UserController::class, 'update']);
    Route::patch('/users/{targetUser}', [UserController::class, 'update']);
    Route::patch('/users/{targetUser}/status', [UserController::class, 'updateStatus']);
    Route::get('/users/{targetUser}/notification-preferences', [NotificationPreferenceController::class, 'show']);
    Route::put('/users/{targetUser}/notification-preferences', [NotificationPreferenceController::class, 'update']);
    Route::delete('/users/{targetUser}', [UserController::class, 'destroy']);
    Route::post('/users/{targetUser}/role', [UserRoleController::class, 'assign']);

    Route::get('/personal-access-tokens', [PersonalAccessTokenController::class, 'index']);
    Route::post('/personal-access-tokens', [PersonalAccessTokenController::class, 'store']);
    Route::delete('/personal-access-tokens/{personalAccessToken}', [PersonalAccessTokenController::class, 'destroy']);

    Route::get('/renter-invitations', [RenterInvitationController::class, 'index']);
    Route::post('/renter-invitations', [RenterInvitationController::class, 'store']);
    Route::post('/renter-invitations/{renterInvitation}/resend', [RenterInvitationController::class, 'resend']);
    Route::post('/renter-invitations/{renterInvitation}/cancel', [RenterInvitationController::class, 'cancel']);
});
