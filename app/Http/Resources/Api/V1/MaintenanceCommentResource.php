<?php

namespace App\Http\Resources\Api\V1;

use App\Models\MaintenanceRequestComment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MaintenanceRequestComment */
class MaintenanceCommentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var MaintenanceRequestComment $comment */
        $comment = $this->resource;

        $author = $comment->user ?? $comment->tenant;

        return [
            'id' => $comment->id,
            'body' => $comment->body,
            'author_id' => $comment->user_id ?? $comment->tenant_id,
            'author_name' => $author?->name ?? 'Renter',
            'created_at' => $comment->created_at?->toISOString(),
        ];
    }
}
