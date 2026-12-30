<?php

namespace App\Http\Middleware;

use App\Services\DemoLogin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun demo yang dibuka untuk umum hanya boleh melihat-lihat dan mencoba alur belanja.
 *
 * Yang boleh diubah didaftar di sini, jadi alamat baru otomatis tertutup bagi akun demo.
 */
class ProtectSharedDemo
{
    private const ALLOWED = [
        'admin/notifications/read',
        'api/v1/logout',
        'api/v1/cart/*',
        'api/v1/wishlist/*',
        'api/v1/coupons/check',
        'api/v1/checkout',
        'api/v1/orders/*/cancel',
        'api/v1/orders/*/reorder',
        'api/v1/orders/*/payment/online',
        'api/v1/orders/*/payment/online/check',
        'api/v1/notifications/read',
        'api/v1/notifications/*/read',
    ];

    public function __construct(private DemoLogin $demoLogin) {}

    public function handle(Request $request, Closure $next): Response
    {
        $isShared = $this->demoLogin->isShared($request->user());
        // Dibiarkan menyala sampai permintaan selesai, karena unduhan CSV baru membaca datanya setelah middleware ini.
        $this->demoLogin->sampleDataOnly = $isShared && $request->is('admin', 'admin/*');

        if (! $isShared || $request->isMethodSafe() || $request->is(...self::ALLOWED)) {
            return $next($request);
        }

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => 'Akun demo dipakai bersama, jadi bagian ini dikunci. Daftar akun sendiri untuk mencobanya.'], 403);
        }

        return back()->with('error', 'Akun demo hanya untuk melihat-lihat. Perubahan tidak disimpan.');
    }
}
