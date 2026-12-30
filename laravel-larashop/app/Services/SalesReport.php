<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturn;
use App\Models\OrderReturnItem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Angka penjualan untuk satu rentang tanggal. Hari pertama dan terakhir ikut dihitung.
 *
 * Pendapatan memakai tanggal pembayaran diverifikasi. Jumlah pesanan memakai tanggal pesanan dibuat.
 */
class SalesReport
{
    public function __construct(public readonly Carbon $from, public readonly Carbon $to) {}

    /**
     * @return array{total:int, shipping:int, orders:int, buyers:int}
     */
    public function revenue(): array
    {
        $row = $this->paidOrders()
            ->toBase()
            ->selectRaw('COALESCE(SUM(total), 0) as total, COALESCE(SUM(shipping_cost), 0) as shipping, COUNT(*) as orders, COUNT(DISTINCT user_id) as buyers')
            ->first();

        return array_map('intval', (array) $row);
    }

    /**
     * Uang yang sudah diterima lalu pesanannya dibatalkan. Tidak masuk pendapatan dan perlu dikembalikan.
     *
     * @return array{total:int, orders:int}
     */
    public function paidThenCancelled(): array
    {
        $row = Order::whereNotNull('paid_at')
            ->where('status', OrderStatus::Cancelled)
            ->betweenDates($this->from, $this->to, 'paid_at')
            ->toBase()
            ->selectRaw('COALESCE(SUM(total), 0) as total, COUNT(*) as orders')
            ->first();

        return array_map('intval', (array) $row);
    }

    /**
     * Dana retur yang sudah ditransfer dalam rentang ini, menurut tanggal transfernya. Tidak mengurangi angka pendapatan.
     *
     * @return array{total:int, returns:int}
     */
    public function refunds(): array
    {
        $row = OrderReturn::where('refunded_at', '>=', $this->from->copy()->startOfDay())
            ->where('refunded_at', '<', $this->to->copy()->addDay()->startOfDay())
            ->toBase()
            ->selectRaw('COALESCE(SUM(refund_amount), 0) as total, COUNT(*) as returns')
            ->first();

        return array_map('intval', (array) $row);
    }

    public function newCustomers(): int
    {
        return User::whereRelation('role', 'slug', Role::CUSTOMER)
            ->where('created_at', '>=', $this->from->copy()->startOfDay())
            ->where('created_at', '<', $this->to->copy()->addDay()->startOfDay())
            ->count();
    }

    /**
     * Pendapatan per hari, per minggu, atau per bulan, tergantung panjang rentangnya.
     *
     * @return Collection<int, array{label:string, title:string, total:int, orders:int}>
     */
    public function series(): Collection
    {
        $daily = $this->paidOrders()
            ->toBase()
            ->selectRaw('DATE(paid_at) as date, SUM(total) as total, COUNT(*) as orders')
            ->groupBy('date')
            ->get()
            ->keyBy('date');

        $unit = $this->unit();
        $buckets = collect();

        for ($day = $this->from->copy(); $day->lte($this->to); $day->addDay()) {
            $key = match ($unit) {
                'day' => $day->toDateString(),
                'week' => $day->copy()->startOfWeek()->max($this->from)->toDateString(),
                'month' => $day->format('Y-m'),
            };
            $sales = $daily->get($day->toDateString());
            $bucket = $buckets->get($key, ['from' => $day->copy(), 'total' => 0, 'orders' => 0]);

            $buckets->put($key, [
                'from' => $bucket['from'],
                'to' => $day->copy(),
                'total' => $bucket['total'] + (int) ($sales->total ?? 0),
                'orders' => $bucket['orders'] + (int) ($sales->orders ?? 0),
            ]);
        }

        return $buckets->values()->map(fn (array $bucket) => [
            'label' => $bucket['from']->translatedFormat($unit === 'month' ? 'M y' : 'j M'),
            'title' => $bucket['from']->isSameDay($bucket['to'])
                ? $bucket['from']->translatedFormat('l, j F Y')
                : $bucket['from']->translatedFormat('j M').' – '.$bucket['to']->translatedFormat('j M Y'),
            'total' => $bucket['total'],
            'orders' => $bucket['orders'],
        ]);
    }

    /**
     * Keadaan terkini dari pesanan yang dibuat dalam rentang ini. Jumlah semua kelompok sama dengan jumlah pesanan.
     *
     * @return Collection<int, array{label:string, count:int, filter:array<string, string>}>
     */
    public function orderGroups(): Collection
    {
        $orders = fn (): Builder => Order::betweenDates($this->from, $this->to);
        $statuses = $orders()->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $review = $orders()->paymentState('review')->count();
        $rejected = $orders()->paymentState('rejected')->count();

        return collect([
            ['label' => 'Belum ada bukti bayar', 'count' => (int) $statuses->get('pending', 0) - $review - $rejected, 'filter' => ['status' => 'pending', 'payment' => 'unpaid']],
            ['label' => 'Bukti menunggu diperiksa', 'count' => $review, 'filter' => ['status' => 'pending', 'payment' => 'review']],
            ['label' => 'Bukti ditolak', 'count' => $rejected, 'filter' => ['status' => 'pending', 'payment' => 'rejected']],
            ...array_map(fn (OrderStatus $status) => [
                'label' => $status->label(),
                'count' => (int) $statuses->get($status->value, 0),
                'filter' => ['status' => $status->value],
            ], [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed, OrderStatus::Cancelled]),
        ]);
    }

    /**
     * Produk terlaris dari pesanan yang sudah dibayar dan tidak batal, dikurangi unit yang sudah kembali ke toko lewat retur.
     * Produk bernama sama tidak digabung. Nilainya harga jual dikali jumlah, sebelum diskon kupon.
     *
     * @param  int|null  $limit  null = semua produk yang terjual
     * @return Collection<int, OrderItem>
     */
    public function topProducts(?int $limit = 5): Collection
    {
        $returned = OrderReturnItem::query()
            ->whereRelation('orderReturn', fn (Builder $return) => $return->whereIn('status', [ReturnStatus::Received, ReturnStatus::Refunded]))
            ->selectRaw('order_item_id, SUM(quantity) as units')
            ->groupBy('order_item_id');

        return OrderItem::query()
            ->whereHas('order', fn (Builder $order) => $order->sold()->betweenDates($this->from, $this->to, 'paid_at'))
            ->leftJoinSub($returned, 'returned', 'returned.order_item_id', '=', 'order_items.id')
            ->selectRaw('product_id, MAX(product_name) as product_name, SUM(quantity - COALESCE(units, 0)) as sold, SUM(price * (quantity - COALESCE(units, 0))) as revenue')
            // Produk yang sudah dihapus tidak punya ID lagi, jadi dikelompokkan menurut nama.
            ->groupByRaw('product_id, CASE WHEN product_id IS NULL THEN product_name END')
            ->having('sold', '>', 0)
            ->orderByDesc('sold')
            ->orderByDesc('revenue')
            ->orderBy('product_id')
            ->with('product:id,name,sku,thumbnail')
            ->take($limit)
            ->get();
    }

    /**
     * @return Builder<Order>
     */
    private function paidOrders(): Builder
    {
        return Order::sold()->betweenDates($this->from, $this->to, 'paid_at');
    }

    private function unit(): string
    {
        $days = (int) $this->from->diffInDays($this->to) + 1;

        return match (true) {
            $days <= 31 => 'day',
            $days <= 180 => 'week',
            default => 'month',
        };
    }
}
