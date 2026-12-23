<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreOccupantRequest;
use App\Http\Requests\Api\V1\UpdateOccupantRequest;
use App\Http\Resources\Api\V1\OccupantDocumentResource;
use App\Http\Resources\Api\V1\OccupantResource;
use App\Models\Lease;
use App\Models\LeaseOccupant;
use App\Models\RenterAuditLog;
use App\Models\User;
use App\Shared\ApiResponse;
use App\Shared\Uploads\PrivateUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OccupantController extends Controller
{
    public function __construct(private PrivateUpload $uploads) {}

    public function index(Lease $lease): JsonResponse
    {
        $this->authorize('view', $lease);

        $occupants = $lease->occupants()
            ->orderBy('id')
            ->paginate(20)
            ->through(fn (LeaseOccupant $occupant): OccupantResource => new OccupantResource($occupant));

        return ApiResponse::paginated($occupants);
    }

    public function store(StoreOccupantRequest $request, Lease $lease): JsonResponse
    {
        $this->authorize('update', $lease);

        $occupant = $lease->occupants()->create([
            ...$request->validated(),
            'organization_id' => $lease->organization_id,
        ]);

        return ApiResponse::success(new OccupantResource($occupant), 'Occupant added.', 201);
    }

    public function show(Lease $lease, LeaseOccupant $occupant): JsonResponse
    {
        $this->authorize('view', $lease);
        $this->assertWithinLease($lease, $occupant);

        return ApiResponse::success(new OccupantResource($occupant));
    }

    public function update(UpdateOccupantRequest $request, Lease $lease, LeaseOccupant $occupant): JsonResponse
    {
        $this->authorize('update', $lease);
        $this->assertWithinLease($lease, $occupant);

        $occupant->update($request->validated());

        return ApiResponse::success(new OccupantResource($occupant->fresh()), 'Occupant updated.');
    }

    public function destroy(Lease $lease, LeaseOccupant $occupant): JsonResponse
    {
        $this->authorize('update', $lease);
        $this->assertWithinLease($lease, $occupant);

        $occupant->delete();

        return ApiResponse::success([], 'Occupant removed.');
    }

    public function document(Lease $lease, LeaseOccupant $occupant): JsonResponse
    {
        $this->authorize('view', $lease);
        $this->assertWithinLease($lease, $occupant);

        RenterAuditLog::create([
            'event_type' => 'occupant.document_viewed',
            'actor_type' => 'user',
            'actor_id' => auth()->id(),
            'organization_id' => $occupant->organization_id,
            'lease_id' => $lease->id,
            'meta' => ['occupant_id' => $occupant->id],
            'created_at' => now(),
        ]);

        $data = [
            'occupant_id' => $occupant->id,
            'document_type' => $occupant->identity_document_type,
            'document_number' => $occupant->identity_document_number,
            'document' => $occupant->documentMetadata(),
        ];

        if ($occupant->hasDocument() && $this->uploads->exists($occupant->document_path)) {
            $data['document_url'] = $this->signedDocumentUrl($occupant, (int) auth()->id());
        }

        return ApiResponse::success($data);
    }

    public function storeDocument(Request $request, Lease $lease, LeaseOccupant $occupant): JsonResponse
    {
        $this->authorize('update', $lease);
        $this->assertWithinLease($lease, $occupant);

        $data = $request->validate([
            'file' => [
                'required', 'file',
                'mimes:'.config('renter.occupant_documents.mimes', 'pdf,jpg,jpeg,png'),
                'max:'.config('renter.occupant_documents.max_kilobytes', 10240),
            ],
        ]);

        $file = $data['file'];
        $previousPath = $occupant->document_path;
        $path = $this->uploads->store($file, 'occupant-documents/'.$lease->organization_id);

        $actorId = (int) $request->user('sanctum')->id;

        DB::transaction(function () use ($occupant, $file, $path, $actorId): void {
            $occupant->update([
                'document_path' => $path,
                'document_original_name' => $file->getClientOriginalName(),
                'document_mime' => $file->getClientMimeType(),
                'document_size' => $file->getSize(),
                'document_uploaded_at' => now(),
            ]);

            $this->auditOccupantDocument($occupant, 'occupant.document_uploaded', $actorId);
        });

        $this->uploads->deletePrevious($previousPath, $path);

        $fresh = $occupant->fresh();
        abort_unless($fresh !== null, 404);

        return ApiResponse::success(
            new OccupantDocumentResource($fresh, $this->signedDocumentUrl($fresh, $actorId)),
            'Document uploaded.',
            201,
        );
    }

    public function serveDocument(Request $request, LeaseOccupant $occupant): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        $userId = $request->query('user_id');
        abort_unless(is_numeric($userId), 404);

        $user = User::query()->find((int) $userId);
        abort_unless($user !== null, 404);
        abort_unless(
            $user->memberships()->active()->where('organization_id', $occupant->organization_id)->exists()
                && $user->hasPermissionTo('leases.view', 'web'),
            404,
        );
        abort_unless($occupant->hasDocument() && $this->uploads->exists($occupant->document_path), 404);

        $this->auditOccupantDocument($occupant, 'occupant.document_viewed', (int) $user->id);

        return $this->uploads->download(
            $occupant->document_path,
            $occupant->document_original_name ?? 'occupant-document',
        );
    }

    public function storeIdentityDocument(Request $request, Lease $lease, LeaseOccupant $occupant): JsonResponse
    {
        $this->authorize('update', $lease);
        $this->assertWithinLease($lease, $occupant);

        $data = $request->validate([
            'file' => [
                'required', 'file',
                'mimes:'.config('renter.occupant_documents.mimes', 'pdf,jpg,jpeg,png'),
                'max:'.config('renter.occupant_documents.max_kilobytes', 10240),
            ],
        ]);

        $file = $data['file'];
        $previousPath = $occupant->identity_document_path;
        $path = $this->uploads->store($file, 'occupant-documents/'.$lease->organization_id);

        DB::transaction(function () use ($occupant, $file, $path): void {
            $occupant->update([
                'identity_document_path' => $path,
                'identity_document_original_name' => $file->getClientOriginalName(),
                'identity_document_mime' => $file->getClientMimeType(),
                'identity_document_size' => $file->getSize(),
                'identity_document_uploaded_at' => now(),
            ]);

            $this->auditIdentityDocument($occupant, 'occupant.identity_document_uploaded');
        });

        $this->uploads->deletePrevious($previousPath, $path);

        return ApiResponse::success(
            new OccupantResource($occupant->fresh()),
            'Identity document uploaded.',
            201,
        );
    }

    public function identityDocument(Lease $lease, LeaseOccupant $occupant): JsonResponse
    {
        $this->authorize('view', $lease);
        $this->assertWithinLease($lease, $occupant);
        abort_unless($occupant->hasIdentityDocument() && $this->uploads->exists($occupant->identity_document_path), 404);

        $ttl = now()->addMinutes((int) config('renter.documents.signed_url_ttl_minutes', 10));

        return ApiResponse::success([
            'url' => URL::temporarySignedRoute('staff.occupant-identity-documents.serve', $ttl, [
                'occupant' => $occupant->id,
                'user_id' => auth()->id(),
            ]),
        ]);
    }

    public function serveIdentityDocument(Request $request, LeaseOccupant $occupant): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        $user = User::query()->find($request->query('user_id'));
        abort_unless($user !== null, 404);
        abort_unless(
            $user->memberships()->active()->where('organization_id', $occupant->organization_id)->exists()
                && $user->hasPermissionTo('leases.view', 'web'),
            404,
        );
        abort_unless($occupant->hasIdentityDocument() && $this->uploads->exists($occupant->identity_document_path), 404);

        $this->auditIdentityDocument($occupant, 'occupant.identity_document_viewed', (int) $user->id);

        return $this->uploads->download(
            $occupant->identity_document_path,
            $occupant->identity_document_original_name ?? 'identity-document',
        );
    }

    private function auditIdentityDocument(LeaseOccupant $occupant, string $eventType, ?int $actorId = null): void
    {
        RenterAuditLog::create([
            'event_type' => $eventType,
            'actor_type' => 'user',
            'actor_id' => $actorId ?? auth()->id(),
            'organization_id' => $occupant->organization_id,
            'lease_id' => $occupant->lease_id,
            'meta' => ['occupant_id' => $occupant->id, 'lease_id' => $occupant->lease_id],
            'created_at' => now(),
        ]);
    }

    private function auditOccupantDocument(LeaseOccupant $occupant, string $eventType, ?int $actorId = null): void
    {
        RenterAuditLog::create([
            'event_type' => $eventType,
            'actor_type' => 'user',
            'actor_id' => $actorId ?? auth()->id(),
            'organization_id' => $occupant->organization_id,
            'lease_id' => $occupant->lease_id,
            'meta' => ['occupant_id' => $occupant->id, 'lease_id' => $occupant->lease_id],
            'created_at' => now(),
        ]);
    }

    private function signedDocumentUrl(LeaseOccupant $occupant, int $userId): string
    {
        return URL::temporarySignedRoute(
            'staff.occupant-documents.serve',
            now()->addMinutes((int) config('renter.documents.signed_url_ttl_minutes', 10)),
            ['occupant' => $occupant->id, 'user_id' => $userId],
        );
    }

    private function assertWithinLease(Lease $lease, LeaseOccupant $occupant): void
    {
        abort_unless(
            (int) $occupant->lease_id === $lease->id
                && (int) $occupant->organization_id === (int) $lease->organization_id,
            404,
        );
    }
}
