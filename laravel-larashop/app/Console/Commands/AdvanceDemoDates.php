<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Review;
use App\Models\StockMovement;
use App\Notifications\ShopNotification;
use App\Services\DemoLogin;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Tanpa ini, dashboard "7 hari terakhir" kosong setelah data contohnya berumur seminggu.
 *
 * Semua tanggal digeser sama jauh, jadi urutan dan jaraknya tetap. Pesanan yang dibuat lewat checkout tidak disentuh:
 * pesanan itu punya catatan stok, sedangkan pesanan contoh tidak.
 */
#[Signature('demo:advance-dates')]
#[Description('Majukan tanggal pesanan, retur, dan ulasan contoh sampai kemarin atau hari ini')]
class AdvanceDemoDates extends Command
{
    private const COUPONS = ['HEMAT10', 'DISKON25K', 'KADALUARSA'];

    /**
     * Tabel yang ikut pesanan, dengan kolom tanggal selain created_at dan updated_at.
     */
    private const ORDER_TABLES = [
        'order_items' => [],
        'payments' => ['proof_uploaded_at', 'verified_at'],
        'shipments' => ['shipped_at', 'delivered_at'],
        'order_status_histories' => [],
        'order_returns' => ['reviewed_at', 'received_at', 'refunded_at'],
    ];

    public function handle(DemoLogin $demoLogin): int
    {
        if (! $demoLogin->isPublic() && ! app()->isLocal()) {
            $this->components->error('Hanya untuk toko contoh dengan DEMO_LOGIN=true.');

            return self::FAILURE;
        }

        $days = DB::transaction(function (): int {
            $orders = Order::whereRelation('user', fn (Builder $user) => $user->sample())
                ->whereNotIn('id', StockMovement::whereNotNull('order_id')->select('order_id'))
                ->pluck('id');
            $reviews = Review::whereRelation('user', fn (Builder $user) => $user->sample())->pluck('id');
            $days = $this->daysBehind($orders, $reviews);

            if ($days > 0) {
                $this->advance($orders, $reviews, $days);
            }

            return $days;
        });

        $this->components->info($days > 0 ? "Tanggal data contoh maju {$days} hari." : 'Tanggal data contoh masih baru.');

        return self::SUCCESS;
    }

    /**
     * Dihitung dari kejadian contoh yang paling baru, jadi tidak ada tanggal yang jatuh di masa depan.
     */
    private function daysBehind(Collection $orders, Collection $reviews): int
    {
        $newest = collect([
            DB::table('order_status_histories')->whereIn('order_id', $orders)->max('created_at'),
            OrderReturn::whereIn('order_id', $orders)->max('updated_at'),
            Review::whereIn('id', $reviews)->max('created_at'),
        ])->filter()->max();

        return $newest ? (int) Carbon::parse($newest)->diffInDays(now()) : 0;
    }

    private function advance(Collection $orders, Collection $reviews, int $days): void
    {
        $numbers = $this->move('orders', 'id', $orders, ['paid_at', 'payment_due_at'], $days, 'invoice_number');

        foreach (self::ORDER_TABLES as $table => $columns) {
            $numbers += $this->move($table, 'order_id', $orders, $columns, $days, $table === 'order_returns' ? 'number' : null);
        }

        $this->move('reviews', 'id', $reviews, [], $days);
        $this->move('coupons', 'code', collect(self::COUPONS), ['starts_at', 'expires_at'], $days);
        $this->moveNotifications($orders, $numbers, $days);
    }

    /**
     * Nomor pesanan dan retur memuat tanggal, jadi ikut disesuaikan.
     *
     * @param  list<string>  $columns
     * @return array<string, string> nomor lama => nomor baru
     */
    private function move(string $table, string $key, Collection $values, array $columns, int $days, ?string $numberColumn = null): array
    {
        $numbers = [];

        foreach (DB::table($table)->whereIn($key, $values)->get() as $row) {
            $changes = [];

            foreach ([...$columns, 'created_at', 'updated_at'] as $column) {
                $changes[$column] = $row->{$column} ? Carbon::parse($row->{$column})->addDays($days) : null;
            }

            if ($numberColumn) {
                $changes[$numberColumn] = preg_replace('/-\d{8}-/', '-'.$changes['created_at']->format('Ymd').'-', $row->{$numberColumn});
                $numbers[$row->{$numberColumn}] = $changes[$numberColumn];
            }

            DB::table($table)->where('id', $row->id)->update($changes);
        }

        return $numbers;
    }

    /**
     * @param  array<string, string>  $numbers
     */
    private function moveNotifications(Collection $orders, array $numbers, int $days): void
    {
        $notifications = DatabaseNotification::where('type', ShopNotification::SHOP)
            ->whereIn('data->path', $orders->map(fn (int $id) => "/orders/{$id}"))
            ->get();

        foreach ($notifications as $notification) {
            $notification->forceFill([
                'data' => array_map(fn (string $text) => strtr($text, $numbers), $notification->data),
                'read_at' => $notification->read_at?->addDays($days),
                'created_at' => $notification->created_at->addDays($days),
                'updated_at' => $notification->updated_at->addDays($days),
            ])->save();
        }
    }
}
