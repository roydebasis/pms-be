<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Property;
use App\Models\RenterAuditLog;
use App\Models\User;
use App\Shared\ApiResponse;
use App\Shared\Uploads\PrivateUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PropertyDocumentController extends Controller
{
    public function __construct(private PrivateUpload $uploads) {}

    public function index(Property $property): JsonResponse
    {
        $this->authorize('view', $property);

        $documents = Document::query()
            ->where('organization_id', $property->organization_id)
            ->where('property_id', $property->id)
            ->where('category', 'property')
            ->latest()
            ->paginate(20)
            ->through(fn (Document $document): array => $document->toApiArray());

        return ApiResponse::paginated($documents);
    }

    public function store(Request $request, Property $property): JsonResponse
    {
        $this->authorize('update', $property);

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $file = $data['file'];
        $path = $this->uploads->store($file, 'documents/property/'.$property->organization_id);

        $document = Document::create([
            'organization_id' => $property->organization_id,
            'property_id' => $property->id,
            'category' => 'property',
            'name' => $data['name'] ?? $file->getClientOriginalName(),
            'path' => $path,
            'uploaded_by_user_id' => $request->user('sanctum')->id,
        ]);

        $this->audit($document, $request->user('sanctum')->id, 'document.uploaded');

        return ApiResponse::success($document->toApiArray(), 'Document uploaded.', 201);
    }

    public function download(Request $request, Property $property, Document $document): JsonResponse
    {
        $this->authorize('view', $property);
        abort_unless(
            (int) $document->property_id === $property->id && $document->category === 'property',
            404,
        );

        $this->audit($document, $request->user('sanctum')->id, 'document.accessed');

        $ttl = now()->addMinutes((int) config('renter.documents.signed_url_ttl_minutes', 10));

        return ApiResponse::success([
            ...$document->toApiArray(),
            'url' => URL::temporarySignedRoute('staff.property-documents.serve', $ttl, [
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
        abort_unless($document->category === 'property' && $this->uploads->exists($document->path), 404);

        return $this->uploads->download($document->path, $document->name);
    }

    private function audit(Document $document, int $userId, string $eventType): void
    {
        RenterAuditLog::create([
            'event_type' => $eventType,
            'actor_type' => 'user',
            'actor_id' => $userId,
            'organization_id' => $document->organization_id,
            'meta' => ['document_id' => $document->id, 'category' => $document->category],
            'created_at' => now(),
        ]);
    }
}
