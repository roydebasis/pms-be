<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Lease;
use App\Shared\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function index(Lease $lease): JsonResponse
    {
        $this->authorize('view', $lease);

        return ApiResponse::success(Document::where('lease_id', $lease->id)->orderBy('id')->get()->map(fn (Document $d): array => [
            'id' => $d->id, 'name' => $d->name, 'category' => $d->category,
        ])->all());
    }

    public function store(Request $request, Lease $lease): JsonResponse
    {
        $this->authorize('update', $lease);

        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'name' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'in:lease,tenant,property,other'],
        ]);

        $path = $request->file('file')->store('documents/'.$lease->organization_id, 'local');

        $document = Document::create([
            'organization_id' => $lease->organization_id,
            'lease_id' => $lease->id,
            'category' => $data['category'] ?? 'lease',
            'name' => $data['name'] ?? $request->file('file')->getClientOriginalName(),
            'path' => $path,
            'uploaded_by_user_id' => $request->user('sanctum')->id,
        ]);

        return ApiResponse::success([
            'id' => $document->id, 'name' => $document->name, 'category' => $document->category,
        ], 'Document uploaded.', 201);
    }
}
