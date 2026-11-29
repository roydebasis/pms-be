<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Lease;
use App\Models\RenterAuditLog;
use App\Models\User;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(Lease $lease): JsonResponse
    {
        $this->authorize('view', $lease);

        $documents = Document::where('lease_id', $lease->id)
            ->orderBy('id')
            ->paginate(20)
            ->through(fn (Document $document): array => $this->toArray($document));

        return ApiResponse::paginated($documents);
    }

    public function store(Request $request, Lease $lease): JsonResponse
    {
        $this->authorize('update', $lease);

        $data = $request->validate([
            'file' => [
                'required', 'file',
                'mimes:'.config('documents.mimes', 'pdf,jpg,jpeg,png'),
                'max:'.config('documents.max_kilobytes', 10240),
            ],
            'name' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', Rule::in(Document::categories())],
        ]);

        $file = $data['file'];
        $path = $file->store('documents/'.$lease->organization_id, 'local');

        $document = Document::create([
            'organization_id' => $lease->organization_id,
            'lease_id' => $lease->id,
            'category' => $data['category'] ?? 'lease',
            'name' => $data['name'] ?? $file->getClientOriginalName(),
            'path' => $path,
            'uploaded_by_user_id' => $request->user('sanctum')->id,
        ]);

        $this->audit($document, 'document.uploaded', (int) $request->user('sanctum')->id);

        return ApiResponse::success($this->toArray($document), 'Document uploaded.', 201);
    }

    public function checklist(Lease $lease): JsonResponse
    {
        $this->authorize('view', $lease);

        $rows = [];

        foreach ((array) config('documents.required_types', []) as $type) {
            $count = Document::where('lease_id', $lease->id)
                ->where('category', $type)
                ->count();

            $rows[] = [
                'type' => $type,
                'label' => (string) config('documents.types.'.$type.'.label', $type),
                'uploaded' => $count > 0,
                'count' => $count,
            ];
        }

        return ApiResponse::success($rows);
    }

    public function download(Request $request, Lease $lease, Document $document): JsonResponse
    {
        $this->authorize('view', $lease);
        $this->assertWithinLease($lease, $document);
        abort_unless($document->path !== null && Storage::disk('local')->exists($document->path), 404);

        $ttl = now()->addMinutes((int) config('documents.signed_url_ttl_minutes', 10));

        return ApiResponse::success([
            'url' => URL::temporarySignedRoute('staff.lease-documents.serve', $ttl, [
                'document' => $document->id,
                'user_id' => $request->user('sanctum')->id,
            ]),
        ]);
    }

    public function serve(Request $request, Document $document): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        $user = User::query()->find($request->query('user_id'));
        abort_unless($user !== null, 404);
        abort_unless(
            $user->memberships()->active()->where('organization_id', $document->organization_id)->exists()
                && $user->hasPermissionTo('leases.view', 'web'),
            404,
        );
        abort_unless($document->path !== null && Storage::disk('local')->exists($document->path), 404);

        $this->audit($document, 'document.accessed', (int) $user->id);

        return Storage::disk('local')->download($document->path, $document->name);
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(Document $document): array
    {
        return [
            'id' => $document->id,
            'name' => $document->name,
            'category' => $document->category,
            'visibility' => $document->visibility(),
            'uploaded_at' => $document->created_at?->toISOString(),
        ];
    }

    private function assertWithinLease(Lease $lease, Document $document): void
    {
        abort_unless(
            (int) $document->lease_id === $lease->id
                && (int) $document->organization_id === (int) $lease->organization_id,
            404,
        );
    }

    private function audit(Document $document, string $eventType, int $userId): void
    {
        RenterAuditLog::create([
            'event_type' => $eventType,
            'actor_type' => 'user',
            'actor_id' => $userId,
            'organization_id' => $document->organization_id,
            'lease_id' => $document->lease_id,
            'meta' => ['document_id' => $document->id, 'category' => $document->category],
            'created_at' => now(),
        ]);
    }
}
