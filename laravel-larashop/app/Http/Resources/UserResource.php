<?php

namespace App\Http\Resources;

use App\Notifications\ShopNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar_url' => $this->avatar_url,
            'role' => $this->role?->slug,
            'email_verified' => $this->hasVerifiedEmail(),
            'profile' => $this->whenLoaded('profile', fn () => [
                'gender' => $this->profile?->gender,
                'birth_date' => $this->profile?->birth_date?->toDateString(),
                'bio' => $this->profile?->bio,
            ]),
            'unread_notifications' => $this->unreadNotifications()->where('type', ShopNotification::SHOP)->count(),
            'created_at' => $this->created_at,
        ];
    }
}
