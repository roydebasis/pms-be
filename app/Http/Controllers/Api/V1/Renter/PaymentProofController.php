<?php

namespace App\Http\Controllers\Api\V1\Renter;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentProof;
use App\Models\RenterAuditLog;
use App\Models\Tenant;
use App\Shared\ApiResponse;
use App\Shared\Authorization\RenterLeaseAccess;
use App\Shared\Uploads\PrivateUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentProofController extends Controller
{
    public function __construct(private PrivateUpload $uploads) {}

    public function methods(): JsonResponse
    {
        $methods = collect((array) config('billing.payment_methods'))
            ->map(fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
                'gateway' => config('billing.gateway_map.'.$value),
            ])
            ->values()
            ->all();

        return ApiResponse::success($methods);
    }

    public function store(Request $request, Payment $payment): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        $this->assertPayerAccess($tenant, $payment);

        $data = $request->validate([
            'file' => $this->uploads->rules(
                (string) config('billing.payment_proof.mimes', 'pdf,jpg,jpeg,png'),
                (int) config('billing.payment_proof.max_kilobytes', 10240),
            ),
        ]);

        $file = $data['file'];
        $path = $this->uploads->store($file, 'payment-proofs/'.$payment->organization_id);

        $proof = PaymentProof::create([
            'organization_id' => $payment->organization_id,
            'payment_id' => $payment->id,
            'lease_id' => $payment->lease_id,
            'uploaded_by_tenant_id' => $tenant->id,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize(),
        ]);

        $this->audit($proof, $tenant->id, 'payment_proof.uploaded');

        return ApiResponse::success($proof->toApiArray(), 'Payment proof uploaded.', 201);
    }

    public function show(Request $request, Payment $payment): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        $this->assertPayerAccess($tenant, $payment);

        $proof = $payment->proofs()->latest()->firstOrFail();
        $this->audit($proof, $tenant->id, 'payment_proof.linked');

        $ttl = now()->addMinutes((int) config('billing.payment_proof.signed_url_ttl_minutes', 10));

        return ApiResponse::success([
            ...$proof->toApiArray(),
            'url' => URL::temporarySignedRoute('renter.payments.proof.serve', $ttl, [
                'proof' => $proof->id,
                'tenant_id' => $tenant->id,
            ]),
        ]);
    }

    public function serve(Request $request, PaymentProof $proof): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        $tenant = Tenant::withoutGlobalScopes()->find($request->query('tenant_id'));
        abort_unless($tenant !== null, 404);

        $payment = $proof->payment;
        abort_unless($payment !== null, 404);
        $this->assertPayerAccess($tenant, $payment);

        abort_unless($this->uploads->exists($proof->path), 404);

        return $this->uploads->download($proof->path, $proof->original_name);
    }

    private function assertPayerAccess(Tenant $tenant, Payment $payment): void
    {
        $lease = $payment->lease;
        abort_unless($lease !== null, 404);
        abort_unless((int) $payment->paid_by_tenant_id === (int) $tenant->id, 404);
        abort_unless(RenterLeaseAccess::can($tenant, $lease), 404);
    }

    private function audit(PaymentProof $proof, int $tenantId, string $eventType): void
    {
        RenterAuditLog::create([
            'event_type' => $eventType,
            'actor_type' => 'tenant',
            'actor_id' => $tenantId,
            'tenant_id' => $tenantId,
            'organization_id' => $proof->organization_id,
            'meta' => ['proof_id' => $proof->id, 'payment_id' => $proof->payment_id],
            'created_at' => now(),
        ]);
    }
}
