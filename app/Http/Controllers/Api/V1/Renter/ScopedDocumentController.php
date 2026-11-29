<?php

namespace App\Http\Controllers\Api\V1\Renter;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Lease;
use App\Models\Property;
use App\Models\RenterAuditLog;
use App\Models\Tenant;
use App\Shared\ApiResponse;
use App\Shared\Authorization\LeaseVisibility;
use App\Shared\Uploads\PrivateUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScopedDocumentController extends Controller
{
    public function __construct(private PrivateUpload $uploads) {}

    public function tenantDocuments(Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        $profileIds = $tenant->organizationRenters()->pluck('id');

        $documents = Document::query()
            ->where('category', 'tenant')
            ->whereIn('organization_renter_id', $profileIds)
            ->whereIn('organization_id', $this->accessibleOrganizationIds($tenant))
            ->latest()
            ->paginate(20)
            ->through(fn (Document $document): array => $document->toApiArray());

        return ApiResponse::paginated($documents);
    }

    public function propertyDocuments(Request $request, Property $property): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        abort_unless(in_array($property->id, $this->accessiblePropertyIds($tenant), true), 404);

        $documents = Document::query()
            ->where('category', 'property')
            ->where('property_id', $property->id)
            ->latest()
            ->paginate(20)
            ->through(fn (Document $document): array => $document->toApiArray());

        return ApiResponse::paginated($documents);
    }

    public function download(Request $request, Document $document): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->user('tenant');
        abort_unless($this->canAccess($tenant, $document), 404);

        RenterAuditLog::create([
            'event_type' => 'document.accessed',
            'actor_type' => 'tenant',
            'actor_id' => $tenant->id,
            'tenant_id' => $tenant->id,
            'organization_id' => $document->organization_id,
            'meta' => ['document_id' => $document->id, 'category' => $document->category],
            'created_at' => now(),
        ]);

        $ttl = now()->addMinutes((int) config('renter.documents.signed_url_ttl_minutes', 10));

        return ApiResponse::success([
            ...$document->toApiArray(),
            'url' => URL::temporarySignedRoute('renter.scoped-documents.serve', $ttl, [
                'document' => $document->id,
                'tenant_id' => $tenant->id,
            ]),
        ]);
    }

    public function serve(Request $request, Document $document): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        $tenant = Tenant::withoutGlobalScopes()->find($request->query('tenant_id'));
        abort_unless($tenant !== null, 404);
        abort_unless($this->canAccess($tenant, $document), 404);
        abort_unless($this->uploads->exists($document->path), 404);

        return $this->uploads->download($document->path, $document->name);
    }

    private function canAccess(Tenant $tenant, Document $document): bool
    {
        if ($document->category === 'tenant') {
            $profile = $document->organizationRenter;

            return $profile !== null
                && (int) $profile->tenant_id === $tenant->id
                && in_array((int) $document->organization_id, $this->accessibleOrganizationIds($tenant), true);
        }

        if ($document->category === 'property') {
            return $document->property_id !== null
                && in_array((int) $document->property_id, $this->accessiblePropertyIds($tenant), true);
        }

        return false;
    }

    /**
     * @return array<int, int>
     */
    private function accessibleOrganizationIds(Tenant $tenant): array
    {
        return LeaseVisibility::scopeForTenant(Lease::query(), $tenant)
            ->distinct()->pluck('organization_id')->map(fn ($id): int => (int) $id)->all();
    }

    /**
     * @return array<int, int>
     */
    private function accessiblePropertyIds(Tenant $tenant): array
    {
        return LeaseVisibility::scopeForTenant(Lease::query(), $tenant)
            ->with('unit')->get()->pluck('unit.property_id')
            ->filter()->map(fn ($id): int => (int) $id)->unique()->values()->all();
    }
}
