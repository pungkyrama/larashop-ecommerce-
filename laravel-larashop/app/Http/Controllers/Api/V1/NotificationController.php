<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Notifications\ShopNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return NotificationResource::collection(
            $request->user()->notifications()->where('type', ShopNotification::SHOP)->paginate(15),
        );
    }

    public function read(Request $request, string $notification): JsonResponse
    {
        $request->user()->notifications()->where('type', ShopNotification::SHOP)->findOrFail($notification)->markAsRead();

        return $this->unreadCount($request);
    }

    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->where('type', ShopNotification::SHOP)->update(['read_at' => now()]);

        return $this->unreadCount($request);
    }

    private function unreadCount(Request $request): JsonResponse
    {
        return response()->json(['data' => [
            'unread' => $request->user()->unreadNotifications()->where('type', ShopNotification::SHOP)->count(),
        ]]);
    }
}
