<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentProof;
use App\Models\RenterAuditLog;
use App\Models\User;
use App\Shared\ApiResponse;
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
        $this->authorize('view', $payment);
        abort_unless($request->user('sanctum')->hasPermissionTo('payments.create', 'web'), 403);

        $data = $request->validate($this->rules());
        $file = $data['file'];
        $path = $this->uploads->store($file, 'payment-proofs/'.$payment->organization_id);

        $proof = PaymentProof::create([
            'organization_id' => $payment->organization_id,
            'payment_id' => $payment->id,
            'lease_id' => $payment->lease_id,
            'uploaded_by_user_id' => $request->user('sanctum')->id,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize(),
        ]);

        $this->audit($proof, 'user', $request->user('sanctum')->id, 'payment_proof.uploaded');

        return ApiResponse::success($proof->toApiArray(), 'Payment proof uploaded.', 201);
    }

    public function show(Request $request, Payment $payment): JsonResponse
    {
        $this->authorize('view', $payment);
        abort_unless($request->user('sanctum')->hasPermissionTo('payments.view', 'web'), 403);

        $proof = $payment->proofs()->latest()->firstOrFail();
        $this->audit($proof, 'user', $request->user('sanctum')->id, 'payment_proof.linked');

        $ttl = now()->addMinutes((int) config('billing.payment_proof.signed_url_ttl_minutes', 10));

        return ApiResponse::success([
            ...$proof->toApiArray(),
            'url' => URL::temporarySignedRoute('payments.proof.serve', $ttl, [
                'proof' => $proof->id,
                'user_id' => $request->user('sanctum')->id,
            ]),
        ]);
    }

    public function serve(Request $request, PaymentProof $proof): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        $user = User::withoutGlobalScopes()->find($request->query('user_id'));
        abort_unless($user !== null, 404);
        abort_unless(
            $user->memberships()->active()->where('organization_id', $proof->organization_id)->exists()
                && $user->hasPermissionTo('payments.view', 'web'),
            404,
        );

        abort_unless($this->uploads->exists($proof->path), 404);

        return $this->uploads->download($proof->path, $proof->original_name);
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function rules(): array
    {
        return ['file' => $this->uploads->rules(
            (string) config('billing.payment_proof.mimes', 'pdf,jpg,jpeg,png'),
            (int) config('billing.payment_proof.max_kilobytes', 10240),
        )];
    }

    private function audit(PaymentProof $proof, string $actorType, int $actorId, string $eventType): void
    {
        RenterAuditLog::create([
            'event_type' => $eventType,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'organization_id' => $proof->organization_id,
            'meta' => ['proof_id' => $proof->id, 'payment_id' => $proof->payment_id],
            'created_at' => now(),
        ]);
    }
}
