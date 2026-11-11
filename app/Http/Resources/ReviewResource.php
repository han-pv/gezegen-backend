<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ReviewResource extends JsonResource
{
    /**
     * One review or one reply. "replies" is only sent when it was loaded.
     * The user's email and phone are never sent, only name and avatar.
     */
    public function toArray(Request $request): array
    {
        $disk = Storage::disk('public');

        return [
            'id' => $this->id,
            'hotel_id' => $this->hotel_id,
            'parent_id' => $this->parent_id,
            'rating' => $this->rating,
            'body' => $this->body,
            'user' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'avatar_url' => $this->user->avatar ? $disk->url($this->user->avatar) : null,
            ],
            'photos' => $this->whenLoaded('images', fn () => $this->images->map(fn ($image) => [
                'id' => $image->id,
                'url' => $disk->url($image->path),
            ])),
            'replies' => ReviewResource::collection($this->whenLoaded('replies')),
            'created_at' => $this->created_at,
        ];
    }
}
