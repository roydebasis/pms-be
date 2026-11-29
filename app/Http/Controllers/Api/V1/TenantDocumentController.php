<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Organization;
use App\Models\OrganizationRenter;
use App\Models\RenterAuditLog;
use App\Models\User;
use App\Shared\ApiResponse;
use App\Shared\Uploads\PrivateUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantDocumentController extends Controller
{
    public function __construct(private PrivateUpload $uploads) {}

    public function index(Organization $organization, OrganizationRenter $renter): JsonResponse
    {
        $this->authorize('view', $renter);
        abort_unless((int) $renter->organization_id === $organization->id, 404);

        $documents = Document::query()
            ->where('organization_id', $organization->id)
            ->where('organization_renter_id', $renter->id)
            ->where('category', 'tenant')
            ->latest()
            ->paginate(20)
            ->through(fn (Document $document): array => $document->toApiArray());

        return ApiResponse::paginated($documents);
    }

    public function store(Request $request, Organization $organization, OrganizationRenter $renter): JsonResponse
    {
        $this->authorize('update', $renter);
        abort_unless((int) $renter->organization_id === $organization->id, 404);

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $file = $data['file'];
        $path = $this->uploads->store($file, 'documents/tenant/'.$organization->id);

        $document = Document::create([
            'organization_id' => $organization->id,
            'organization_renter_id' => $renter->id,
            'category' => 'tenant',
            'name' => $data['name'] ?? $file->getClientOriginalName(),
            'path' => $path,
            'uploaded_by_user_id' => $request->user('sanctum')->id,
        ]);

        $this->audit($document, $request->user('sanctum')->id, 'document.uploaded');

        return ApiResponse::success($document->toApiArray(), 'Document uploaded.', 201);
    }

    public function download(Request $request, Organization $organization, OrganizationRenter $renter, Document $document): JsonResponse
    {
        $this->authorize('view', $renter);
        abort_unless($this->matches($organization, $renter, $document), 404);

        $this->audit($document, $request->user('sanctum')->id, 'document.accessed');

        $ttl = now()->addMinutes((int) config('renter.documents.signed_url_ttl_minutes', 10));

        return ApiResponse::success([
            ...$document->toApiArray(),
            'url' => URL::temporarySignedRoute('staff.tenant-documents.serve', $ttl, [
                'document' => $document->id,
                'user_id' => $request->user('sanctum')->id,
            ]),
        ]);
    }

    public function serve(Request $request, Document $document): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        $user = User::withoutGlobalScopes()->find($request->query('user_id'));
        abort_unless($user !== null, 404);
        abort_unless(
            $user->memberships()->active()->where('organization_id', $document->organization_id)->exists(),
            404,
        );
        abort_unless($document->category === 'tenant' && $this->uploads->exists($document->path), 404);

        return $this->uploads->download($document->path, $document->name);
    }

    private function matches(Organization $organization, OrganizationRenter $renter, Document $document): bool
    {
        return (int) $document->organization_id === $organization->id
            && (int) $document->organization_renter_id === $renter->id
            && $document->category === 'tenant';
    }

    private function audit(Document $document, int $userId, string $eventType): void
    {
        RenterAuditLog::create([
            'event_type' => $eventType,
            'actor_type' => 'user',
            'actor_id' => $userId,
            'organization_id' => $document->organization_id,
            'organization_renter_id' => $document->organization_renter_id,
            'meta' => ['document_id' => $document->id, 'category' => $document->category],
            'created_at' => now(),
        ]);
    }
}
