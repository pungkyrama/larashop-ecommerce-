<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Notifications\ShopNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.notifications.index', [
            'notifications' => $request->user()->notifications()->where('type', ShopNotification::PANEL)->paginate(20),
            'hasUnread' => $request->user()->unreadNotifications()->where('type', ShopNotification::PANEL)->exists(),
        ]);
    }

    /**
     * Tandai dibaca, lalu buka halaman terkait. Halaman itu memeriksa izinnya sendiri.
     */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $notification = $request->user()->notifications()->where('type', ShopNotification::PANEL)->findOrFail($notification);
        $notification->markAsRead();

        return redirect($notification->data['path']);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->where('type', ShopNotification::PANEL)->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
