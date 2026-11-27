<?php

namespace App\Http\Controllers\Api\V1\Webhook;

use App\Actions\AllocatePaymentAction;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Lease;
use App\Models\Payment;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;
use Stripe\PaymentIntent;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, AllocatePaymentAction $action): JsonResponse
    {
        $payload = $request->getContent();
        $signature = (string) $request->header('Stripe-Signature', '');

        try {
            $event = Webhook::constructEvent($payload, $signature, (string) config('services.stripe.webhook_secret'));
        } catch (UnexpectedValueException|SignatureVerificationException) {
            return ApiResponse::error('Invalid webhook signature.', 'VALIDATION_ERROR', 400);
        }

        if (! in_array($event->type, ['payment_intent.succeeded', 'payment_intent.payment_failed'], true)) {
            return ApiResponse::success(['received' => true], 'Event ignored.');
        }

        /** @var PaymentIntent $intent */
        $intent = $event->data->object;
        $intentId = $intent->id;

        if (Payment::where('stripe_payment_intent_id', $intentId)->exists()) {
            return ApiResponse::success(['received' => true], 'Duplicate event ignored.');
        }

        $metadata = $intent->metadata ?? null;
        $leaseId = (int) ($metadata['lease_id'] ?? 0);
        $lease = Lease::withoutGlobalScopes()->find($leaseId);

        if ($lease === null) {
            return ApiResponse::error('Lease not found.', 'NOT_FOUND', 404);
        }

        $paidByTenantId = (int) ($metadata['paid_by_tenant_id'] ?? 0);
        $paidByUserId = (int) ($metadata['paid_by_user_id'] ?? 0);

        $action->execute([
            'organization_id' => $lease->organization_id,
            'lease_id' => $lease->id,
            'rent_charge_id' => ($metadata['rent_charge_id'] ?? '') !== '' ? (int) $metadata['rent_charge_id'] : null,
            'amount' => round(((float) ($intent->amount_received ?? $intent->amount)) / 100, 2),
            'currency' => strtoupper((string) $intent->currency),
            'method' => 'card',
            'status' => $event->type === 'payment_intent.succeeded'
                ? PaymentStatus::SUCCEEDED->value
                : PaymentStatus::FAILED->value,
            'stripe_payment_intent_id' => $intentId,
            'stripe_charge_id' => is_string($intent->latest_charge ?? null) ? $intent->latest_charge : null,
            'paid_by_tenant_id' => $paidByTenantId > 0 ? $paidByTenantId : null,
            'paid_by_user_id' => $paidByTenantId > 0 ? null : ($paidByUserId > 0 ? $paidByUserId : null),
            'meta' => ['event_type' => $event->type],
        ]);

        return ApiResponse::success(['received' => true], 'Event processed.');
    }
}
