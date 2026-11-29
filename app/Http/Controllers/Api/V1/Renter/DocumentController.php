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
use App\Shared\Uploads\PrivateUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(private PrivateUpload $uploads) {}

    public function index(Request $request, Lease $lease): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        abort_unless(LeaseVisibility::scopeForTenant(Lease::query(), $tenant)->where('id', $lease->id)->exists(), 404);

        $documents = Document::where('lease_id', $lease->id)
            ->whereIn('category', $this->sharedCategories())
            ->orderBy('id')
            ->paginate(20)
            ->through(fn (Document $document): array => [
                'id' => $document->id,
                'name' => $document->name,
                'category' => $document->category,
                'visibility' => $document->visibility(),
                'uploaded_at' => $document->created_at?->toISOString(),
            ]);

        return ApiResponse::paginated($documents);
    }

    public function download(Request $request, Document $document): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        abort_unless($document->lease_id !== null && $document->isVisibleToRenter(), 404);
        $lease = Lease::withoutGlobalScopes()->findOrFail($document->lease_id);
        abort_unless(RenterLeaseAccess::can($tenant, $lease), 404);

        $ttl = now()->addMinutes((int) config('documents.signed_url_ttl_minutes', 10));

        return ApiResponse::success([
            'document_id' => $document->id,
            'url' => URL::temporarySignedRoute('renter.documents.serve', $ttl, [
                'document' => $document->id,
                'tenant_id' => $tenant->id,
            ]),
        ]);
    }

    public function serve(Request $request, Document $document): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        $tenant = Tenant::query()->find($request->query('tenant_id'));
        abort_unless($tenant !== null, 404);
        abort_unless($document->lease_id !== null && $document->isVisibleToRenter(), 404);
        $lease = Lease::withoutGlobalScopes()->findOrFail($document->lease_id);
        abort_unless(RenterLeaseAccess::can($tenant, $lease), 404);
        abort_unless($this->uploads->exists($document->path), 404);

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

        return $this->uploads->download($document->path, $document->name);
    }

    /**
     * @return array<int, string>
     */
    private function sharedCategories(): array
    {
        $shared = [];

        foreach ((array) config('documents.types', []) as $category => $type) {
            /** @var array{visibility?: string} $type */
            if (($type['visibility'] ?? 'staff_only') === 'shared') {
                $shared[] = (string) $category;
            }
        }

        return $shared;
    }
}
