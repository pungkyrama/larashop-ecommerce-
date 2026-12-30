<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'comment' => $this->comment,
            'photos' => $this->whenLoaded('photos', fn () => $this->photos->where('is_approved', true)->map->only(['id', 'url'])->values()),
            'created_at' => $this->created_at,
            'user' => [
                'name' => $this->user->name,
                'avatar_url' => $this->user->avatar_url,
            ],
        ];
    }
}
