<?php

namespace App\Http\Resources\Comment;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'user_id' => $this->user_id,
            'user_name' => $this->user->name,
            'user_avatar' => $this->user->getFirstMediaUrl('avatar') ?: null,
            'commentable_id' => $this->commentable_id,
            'commentable_type' => $this->getSimplifiedCommentableType(),
            'created_at' => $this->created_at->toDateTimeString(),
            'edited_at' => $this->updated_at->toDateTimeString(),
        ];
    }
    private function getSimplifiedCommentableType()
    {
        $types = [
            \App\Models\Flight::class => 'flight',
            \App\Models\Tour::class => 'tour',
        ];

        return $types[$this->commentable_type] ?? 'unknown';
    }
}
