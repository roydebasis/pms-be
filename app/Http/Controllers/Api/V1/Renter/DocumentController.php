<?php

namespace App\Http\Controllers\Api\V1\Renter;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Lease;
use App\Models\RenterAuditLog;
use App\Models\Tenant;
use App\Shared\ApiResponse;
use App\Shared\Authorization\LeaseVisibility;
use App\Shared\Authorization\RenterLeaseAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(Request $request, Lease $lease): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        abort_unless(LeaseVisibility::scopeForTenant(Lease::query(), $tenant)->where('id', $lease->id)->exists(), 404);

        $documents = Document::where('lease_id', $lease->id)
            ->orderBy('id')
            ->paginate(20)
            ->through(fn (Document $document): array => [
                'id' => $document->id,
                'name' => $document->name,
                'category' => $document->category,
                'uploaded_at' => $document->created_at?->toISOString(),
            ]);

        return ApiResponse::paginated($documents);
    }

    public function download(Request $request, Document $document): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        abort_unless($document->lease_id !== null, 404);
        $lease = Lease::withoutGlobalScopes()->findOrFail($document->lease_id);
        abort_unless(RenterLeaseAccess::can($tenant, $lease), 404);

        RenterAuditLog::create([
            'event_type' => 'document.accessed',
            'actor_type' => 'tenant',
            'actor_id' => $tenant->id,
            'tenant_id' => $tenant->id,
            'organization_id' => $document->organization_id,
            'lease_id' => $lease->id,
            'meta' => ['document_id' => $document->id],
            'created_at' => now(),
        ]);

        $ttl = now()->addMinutes((int) config('renter.documents.signed_url_ttl_minutes', 10));

        return ApiResponse::success([
            'document_id' => $document->id,
            'url' => URL::temporarySignedRoute('renter.documents.serve', $ttl, ['document' => $document->id]),
        ]);
    }

    public function serve(Request $request, Document $document): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);
        abort_unless(Storage::exists($document->path), 404);

        return Storage::download($document->path, $document->name);
    }
}
