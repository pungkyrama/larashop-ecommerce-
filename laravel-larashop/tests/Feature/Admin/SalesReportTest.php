<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Queue::fake();
    Order::query()->delete();
    $this->travelTo('2026-12-30 15:00:00');

    $this->admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $this->customer = User::whereRelation('role', 'slug', Role::CUSTOMER)->first();
    [$this->popular, $this->other] = Product::factory()->count(2)->create(['name' => 'Nama Sama', 'stock' => 100, 'price' => 100000])->all();
});

/**
 * Pesanan dengan tanggal dibuat dan dibayar yang ditentukan.
 */
function orderOn(Product $product, int $quantity, OrderStatus $status, string $createdAt, ?string $paidAt = null): Order
{
    $order = placeOrder(test()->customer, $product, $quantity);
    $order->forceFill(['status' => $status, 'created_at' => $createdAt, 'paid_at' => $paidAt])->save();
    $order->payment->update(['status' => $paidAt ? 'verified' : 'pending']);

    return $order;
}

function dashboard(array $query = [])
{
    return test()->actingAs(test()->admin)->get(route('admin.dashboard', $query))->assertOk();
}

test('revenue follows the payment date and ignores cancelled orders', function () {
    $lateNight = orderOn($this->popular, 1, OrderStatus::Paid, '2026-12-20 10:00:00', '2026-12-30 23:59:59');
    $firstDay = orderOn($this->popular, 2, OrderStatus::Completed, '2026-12-24 00:00:00', '2026-12-24 00:00:00');
    orderOn($this->popular, 1, OrderStatus::Completed, '2026-12-25 10:00:00', '2026-12-23 23:59:59');
    orderOn($this->popular, 1, OrderStatus::Pending, '2026-12-29 10:00:00');
    $refund = orderOn($this->popular, 3, OrderStatus::Cancelled, '2026-12-29 10:00:00', '2026-12-29 11:00:00');

    $page = dashboard(['from' => '2026-12-24', 'to' => '2026-12-30']);
    $expected = $lateNight->total + $firstDay->total;

    expect($page->viewData('revenue'))->toMatchArray(['total' => $expected, 'orders' => 2, 'buyers' => 1, 'shipping' => $lateNight->shipping_cost + $firstDay->shipping_cost]);
    expect($page->viewData('refundable'))->toBe(['total' => $refund->total, 'orders' => 1]);
    expect($page->viewData('series'))->toHaveCount(7)
        ->and($page->viewData('series')->sum('total'))->toBe($expected)
        ->and($page->viewData('series')->first()['total'])->toBe($firstDay->total)
        ->and($page->viewData('series')->last()['total'])->toBe($lateNight->total);

    // Daftar yang dibuka dari kartu harus menunjukkan angka yang sama.
    $list = $this->get(route('admin.orders.index', ['status' => 'sold', 'date_by' => 'paid_at', 'from' => '2026-12-24', 'to' => '2026-12-30']))->assertOk();
    expect($list->viewData('total'))->toBe($expected)->and($list->viewData('orders')->total())->toBe(2);
});

test('order groups add up to the orders created in the period', function () {
    orderOn($this->popular, 1, OrderStatus::Pending, '2026-12-28 10:00:00');
    orderOn($this->popular, 1, OrderStatus::Pending, '2026-12-28 10:00:00')->payment->update(['proof' => 'payments/a.jpg']);
    orderOn($this->popular, 1, OrderStatus::Pending, '2026-12-28 10:00:00')->payment->update(['proof' => 'payments/b.jpg', 'status' => 'rejected']);
    orderOn($this->popular, 1, OrderStatus::Cancelled, '2026-12-28 10:00:00');
    orderOn($this->popular, 1, OrderStatus::Shipped, '2026-12-28 10:00:00', '2026-12-28 11:00:00');
    orderOn($this->popular, 1, OrderStatus::Shipped, '2026-12-01 10:00:00', '2026-12-28 11:00:00');

    $groups = dashboard(['range' => '7'])->viewData('orderGroups');

    expect($groups->pluck('count')->all())->toBe([1, 1, 1, 0, 0, 1, 0, 1]);

    // Setiap baris membuka daftar dengan jumlah yang sama.
    foreach ($groups as $group) {
        $list = $this->get(route('admin.orders.index', [...$group['filter'], 'from' => '2026-12-24', 'to' => '2026-12-30']));
        expect($list->viewData('orders')->total())->toBe($group['count'], $group['label']);
    }
});

test('best sellers come from paid orders and stay separate per product', function () {
    orderOn($this->popular, 2, OrderStatus::Completed, '2026-12-29 10:00:00', '2026-12-29 11:00:00');
    orderOn($this->popular, 1, OrderStatus::Paid, '2026-12-29 10:00:00', '2026-12-29 11:00:00');
    orderOn($this->other, 2, OrderStatus::Paid, '2026-12-29 10:00:00', '2026-12-29 11:00:00');
    orderOn($this->other, 9, OrderStatus::Cancelled, '2026-12-29 10:00:00', '2026-12-29 11:00:00');
    orderOn($this->other, 9, OrderStatus::Pending, '2026-12-29 10:00:00');

    $top = dashboard()->viewData('topProducts');
    expect($top->map(fn ($item) => [$item->product_id, (int) $item->sold])->all())->toBe([[$this->popular->id, 3], [$this->other->id, 2]]);

    // Penjualan produk yang sudah dihapus tetap terhitung.
    $this->popular->delete();
    $top = dashboard()->viewData('topProducts');
    expect($top->map(fn ($item) => [$item->product_id, (int) $item->sold])->all())->toBe([[null, 3], [$this->other->id, 2]]);
});

test('the dashboard works without any orders', function () {
    dashboard()->assertSee('Belum ada pembayaran yang diverifikasi')->assertSee('Belum ada penjualan.')->assertSee('Rp 0');
});

test('date filters in the url are validated', function (array $query, string $from, string $to) {
    $page = dashboard($query);

    expect($page->viewData('from')->toDateString())->toBe($from)->and($page->viewData('to')->toDateString())->toBe($to);
})->with([
    'default' => [[], '2026-12-24', '2026-12-30'],
    'today' => [['range' => 'today'], '2026-12-30', '2026-12-30'],
    'this month' => [['range' => 'month'], '2026-12-01', '2026-12-30'],
    'reversed' => [['from' => '2026-12-10', 'to' => '2026-12-05'], '2026-12-05', '2026-12-10'],
    'nonsense' => [['from' => 'abc', 'to' => '2026-12-05'], '2026-12-24', '2026-12-30'],
    'array' => [['range' => ['x'], 'from' => ['a'], 'to' => ['b']], '2026-12-24', '2026-12-30'],
    'longer than a year' => [['from' => '2020-01-01', 'to' => '2026-12-30'], '2025-12-31', '2026-12-30'],
]);

test('long periods are grouped per week and per month without losing sales', function (string $from, int $points) {
    $first = orderOn($this->popular, 1, OrderStatus::Paid, "{$from} 10:00:00", "{$from} 10:00:00");
    $last = orderOn($this->popular, 1, OrderStatus::Paid, '2026-12-30 10:00:00', '2026-12-30 10:00:00');

    $series = dashboard(['from' => $from, 'to' => '2026-12-30'])->viewData('series');

    expect($series)->toHaveCount($points)->and($series->sum('total'))->toBe($first->total + $last->total);
})->with(['90 days per week' => ['2026-10-02', 14], 'a year per month' => ['2025-12-31', 13]]);
