<?php

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Enums\StockReason;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\DemoLogin;
use Database\Seeders\DemoBuyerSeeder;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-30 10:00'));
    $this->seed();
    Storage::disk('local')->put(DemoLogin::FILE, json_encode(['customer' => ['email' => 'pembeli.demo@larashop.test', 'password' => 'sandi-pembeli']]));
    config(['shop.demo_login' => true]);
    $this->buyer = User::factory()->customer()->create(['email' => 'pembeli.demo@larashop.test']);
    Address::factory()->default()->for($this->buyer)->create();
});

/**
 * Semua tanggal pesanan dan turunannya, dalam detik.
 *
 * @return array<string, int>
 */
function orderTimes(Order $order): array
{
    $order = Order::with(['payment', 'shipment', 'histories', 'returns', 'items'])->findOrFail($order->id);

    return collect([
        'created' => $order->created_at, 'updated' => $order->updated_at, 'paid' => $order->paid_at, 'due' => $order->payment_due_at,
        'payment' => $order->payment?->created_at, 'proof' => $order->payment?->proof_uploaded_at, 'verified' => $order->payment?->verified_at,
        'shipped' => $order->shipment?->shipped_at, 'delivered' => $order->shipment?->delivered_at,
        ...$order->items->mapWithKeys(fn ($item) => ["item-{$item->id}" => $item->created_at]),
        ...$order->histories->mapWithKeys(fn ($history) => ["history-{$history->id}" => $history->created_at]),
        ...$order->returns->mapWithKeys(fn ($return) => ["return-{$return->id}" => $return->created_at, "refund-{$return->id}" => $return->refunded_at]),
    ])->filter()->map(fn (Carbon $time) => $time->getTimestamp())->all();
}

test('the demo buyer gets a history with every kind of order, a review and returns', function () {
    $stock = Product::sum('stock');

    $this->seed(DemoBuyerSeeder::class);

    $orders = $this->buyer->orders()->with(['returns', 'histories', 'shipment'])->get();
    expect($orders->countBy(fn (Order $order) => $order->status->value)->sortKeys()->all())->toBe(['cancelled' => 1, 'completed' => 4, 'processing' => 1, 'shipped' => 1]);
    expect($orders->flatMap->returns->pluck('status')->sortBy->value->values()->all())->toBe([ReturnStatus::Refunded, ReturnStatus::Requested]);
    expect($orders->firstWhere('status', OrderStatus::Shipped)->shipment->tracking_number)->toStartWith('CONTOH');
    expect($orders->max(fn (Order $order) => max(orderTimes($order))))->toBeLessThanOrEqual(max(now()->getTimestamp(), $orders->max('payment_due_at')->getTimestamp()));
    expect($orders->flatMap->histories->max('created_at')->isFuture())->toBeFalse();

    $review = $this->buyer->reviews()->with('photos')->sole();
    expect($review->is_approved)->toBeTrue()->and($review->photos->sole()->is_approved)->toBeTrue();
    expect($this->buyer->notifications()->count())->toBe(4)->and($this->buyer->unreadNotifications()->count())->toBe(2);
    expect($this->buyer->wishlist()->count())->toBeGreaterThan(0);
    expect(Product::sum('stock'))->toBe($stock);

    Sanctum::actingAs($this->buyer);
    $this->getJson('/api/v1/orders')->assertOk()->assertJsonCount(7, 'data');
    $orders->each(fn (Order $order) => $this->getJson("/api/v1/orders/{$order->id}")->assertOk());
});

test('filling the demo buyer twice changes nothing', function () {
    $this->seed(DemoBuyerSeeder::class);
    $counts = fn () => [Order::count(), Review::count(), DB::table('order_returns')->count(), DB::table('notifications')->count(), DB::table('wishlists')->count()];
    $before = $counts();

    $this->seed(DemoBuyerSeeder::class);

    expect($counts())->toBe($before);
});

test('the sample dates move forward together and stay out of the future', function () {
    $this->seed(DemoBuyerSeeder::class);
    $before = Order::all()->mapWithKeys(fn (Order $order) => [$order->id => orderTimes($order)]);
    $coupons = Coupon::pluck('expires_at', 'code');
    $reviewedAt = Review::pluck('created_at', 'id');
    $this->travel(10)->days();

    $this->artisan('demo:advance-dates')->assertSuccessful();

    $days = (int) $coupons['HEMAT10']->diffInDays(Coupon::where('code', 'HEMAT10')->value('expires_at'));
    expect($days)->toBe(10);
    $before->each(fn (array $times, int $id) => expect(orderTimes(Order::find($id)))->toBe(array_map(fn (int $time) => $time + $days * 86400, $times)));
    Review::all()->each(fn (Review $review) => expect($review->created_at->equalTo($reviewedAt[$review->id]->copy()->addDays($days)))->toBeTrue());
    expect(DB::table('order_status_histories')->max('created_at'))->toBeLessThanOrEqual(now()->toDateTimeString())->toBeGreaterThan(now()->subDay()->toDateTimeString());
    Order::all()->each(fn (Order $order) => expect($order->invoice_number)->toStartWith('INV-'.$order->created_at->format('Ymd').'-'));

    $shipped = $this->buyer->orders()->where('status', OrderStatus::Shipped)->sole();
    $notification = $this->buyer->notifications()->where('data->path', "/orders/{$shipped->id}")->sole();
    expect($notification->data['title'])->toBe("Pesanan {$shipped->invoice_number}");
    expect($notification->created_at->equalTo($shipped->updated_at))->toBeTrue();

    $after = Order::orderBy('id')->get()->map(fn (Order $order) => orderTimes($order));
    $this->artisan('demo:advance-dates')->assertSuccessful();
    expect(Order::orderBy('id')->get()->map(fn (Order $order) => orderTimes($order))->all())->toBe($after->all());
});

test('orders from checkout and from real customers keep their dates', function () {
    $checkout = Order::first();
    $product = Product::first();
    StockMovement::create(['product_id' => $product->id, 'product_name' => $product->name, 'order_id' => $checkout->id, 'change' => -1, 'stock_after' => 5, 'reason' => StockReason::Sale]);
    $real = Order::whereKeyNot($checkout->id)->where('user_id', '!=', $checkout->user_id)->first();
    $real->user->update(['email' => 'orang@surat-asli.id']);
    $reviews = Review::where('user_id', $real->user_id)->pluck('created_at', 'id');
    $before = [orderTimes($checkout), orderTimes($real)];
    $this->travel(10)->days();

    $this->artisan('demo:advance-dates')->assertSuccessful();

    expect([orderTimes($checkout), orderTimes($real)])->toBe($before);
    expect([$checkout->fresh()->invoice_number, $real->fresh()->invoice_number])->toBe([$checkout->invoice_number, $real->invoice_number]);
    expect(Review::where('user_id', $real->user_id)->pluck('created_at', 'id')->toJson())->toBe($reviews->toJson());
});

test('the dates only move by schedule while the demo accounts are open', function () {
    $event = collect(app(Schedule::class)->events())->sole(fn (Event $event) => str_contains((string) $event->command, 'demo:advance-dates'));
    expect($event->filtersPass(app()))->toBeTrue();

    config(['shop.demo_login' => false]);

    expect($event->filtersPass(app()))->toBeFalse();
    $before = Order::pluck('created_at', 'id')->toJson();
    $this->travel(10)->days();
    $this->artisan('demo:advance-dates')->assertFailed();
    expect(Order::pluck('created_at', 'id')->toJson())->toBe($before);
});
