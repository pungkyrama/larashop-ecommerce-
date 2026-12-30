<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use App\Services\DemoLogin;
use App\Services\ReturnService;
use App\Services\ShopNotifier;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Isi akun pembeli demo, supaya pengunjung melihat riwayat, resi, retur, ulasan, dan notifikasi. Aman diulang.
 */
class DemoBuyerSeeder extends OrderSeeder
{
    /**
     * Status dan umur pesanan dalam jam, dari yang paling lama.
     */
    private const ORDERS = [
        'reviewed' => [OrderStatus::Completed, 52 * 24],
        'cancelled' => [OrderStatus::Cancelled, 33 * 24],
        'completed' => [OrderStatus::Completed, 26 * 24],
        'refunded' => [OrderStatus::Completed, 15 * 24],
        'returning' => [OrderStatus::Completed, 7 * 24],
        'shipped' => [OrderStatus::Shipped, 3 * 24],
        'processing' => [OrderStatus::Processing, 40],
    ];

    private const REQUESTED = 0;

    private const REFUNDED = 3;

    private int $age;

    private User $customer;

    public function run(): void
    {
        $email = app(DemoLogin::class)->for(Role::CUSTOMER)['email'] ?? null;
        $customer = User::where('email', $email)->has('addresses')->first();

        if (! $customer || $customer->orders()->where('status', OrderStatus::Completed)->exists()) {
            $this->command?->warn($customer ? 'Akun pembeli demo sudah terisi.' : 'Akun pembeli demo atau alamatnya belum ada.');

            return;
        }

        $this->customer = $customer;
        DB::transaction(fn () => $this->fill());
    }

    private function fill(): void
    {
        $adminId = User::whereRelation('role', 'slug', Role::ADMIN)->value('id');
        $products = $this->loadProducts();
        $this->number = 1000; // jauh dari nomor OrderSeeder, supaya nomor pesanannya tidak kembar

        $orders = collect(self::ORDERS)->map(function (array $sample) use ($products, $adminId): Order {
            [$status, $this->age] = $sample;

            return $this->createOrder($status, 0, $this->customer, $products, null, $adminId);
        });

        $returns = app(ReturnService::class);
        $refunded = app(ReturnSeeder::class)->createReturn($orders['refunded']->fresh(), self::REFUNDED, $adminId, $returns, 'demo-1');
        app(ReturnSeeder::class)->createReturn($orders['returning']->fresh(), self::REQUESTED, $adminId, $returns, 'demo-2');

        $notifier = app(ShopNotifier::class);
        $this->notifyAt($refunded->refunded_at, true, fn () => $notifier->returnUpdated($refunded, null));
        $this->notifyAt($orders['returning']->updated_at, true, fn () => $notifier->statusChanged($orders['returning'], null));
        $this->notifyAt($orders['shipped']->updated_at, false, fn () => $notifier->statusChanged($orders['shipped'], null));
        $this->notifyAt($orders['processing']->updated_at, false, fn () => $notifier->statusChanged($orders['processing'], null));

        $this->customer->wishlist()->syncWithoutDetaching(Product::where('is_active', true)->where('is_featured', true)->take(4)->pluck('id'));
    }

    /**
     * Jarak antartahap dibuat tetap, supaya returnya masih dalam batas waktu.
     *
     * @return array<string, Carbon>
     */
    protected function timeline(OrderStatus $status): array
    {
        $created = now()->startOfMinute()->subHours($this->age);

        if ($status === OrderStatus::Cancelled) {
            return ['created' => $created, 'cancelled' => $created->copy()->addMinutes(config('shop.payment_deadline_minutes'))];
        }

        $times = ['created' => 0, 'paid' => 2, 'processing' => 8, 'shipped' => 24, 'completed' => 72];
        $last = array_search($status->value, array_keys($times), true);

        return array_map(fn (int $hours) => $created->copy()->addHours($hours), array_slice($times, 0, $last + 1));
    }

    /**
     * Hanya pesanan pertama yang diulas, lengkap dengan foto yang sudah disetujui.
     */
    protected function reviews(User $customer, array $lines, Collection $products, Carbon $completedAt): void
    {
        if ($this->age !== self::ORDERS['reviewed'][1]) {
            return;
        }

        $review = $this->saveAt(new Review([
            'user_id' => $customer->id,
            'product_id' => $lines[0]['product_id'],
            'rating' => 5,
            'comment' => 'Barangnya sesuai foto dan dikemas rapi. Pengirimannya juga cepat.',
            'is_approved' => true,
        ]), $completedAt->copy()->addDay(), $completedAt->copy()->addDay());

        app(ReviewPhotoSeeder::class)->attach($review, 'demo', true);
    }

    private function notifyAt(Carbon $time, bool $isRead, Closure $send): void
    {
        $known = $this->customer->notifications()->pluck('id');
        $send();
        $this->customer->notifications()->whereNotIn('id', $known)->update([
            'read_at' => $isRead ? $time : null, 'created_at' => $time, 'updated_at' => $time,
        ]);
    }
}
