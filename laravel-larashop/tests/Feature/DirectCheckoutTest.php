<?php

use App\Enums\StockReason;
use App\Jobs\SendOrderInvoice;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\Courier;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Queue::fake();
    $this->customer = User::whereRelation('role', 'slug', Role::CUSTOMER)->first();
    [$this->inCart, $this->direct] = Product::factory()->count(2)->create(['stock' => 10, 'price' => 50000, 'is_active' => true])->all();
    $this->customer->cart()->firstOrCreate()->items()->create(['product_id' => $this->inCart->id, 'quantity' => 2]);
    $this->payload = [
        'address_id' => Address::factory()->for($this->customer)->create()->id,
        'courier_id' => Courier::active()->first()->id,
    ];
});

test('buying directly orders one product and leaves the cart alone', function () {
    $direct = ['product_id' => $this->direct->id, 'quantity' => 3];

    // Percobaan pertama gagal karena stok, keranjang tidak ikut berubah.
    $this->actingAs($this->customer, 'sanctum')
        ->postJson('/api/v1/checkout', [...$this->payload, 'direct' => [...$direct, 'quantity' => 11]])
        ->assertJsonValidationErrors('cart');
    expect($this->customer->cart->items()->pluck('quantity', 'product_id')->all())->toBe([$this->inCart->id => 2]);

    $this->postJson('/api/v1/checkout', [...$this->payload, 'direct' => $direct])
        ->assertCreated()
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.subtotal', 150000);

    expect($this->customer->cart->items()->pluck('quantity', 'product_id')->all())->toBe([$this->inCart->id => 2]);
    expect($this->direct->refresh()->stock)->toBe(7);
    expect($this->inCart->refresh()->stock)->toBe(10);
});

test('sending the same checkout again returns the first order', function (bool $isDirect) {
    $payload = [...$this->payload, 'checkout_id' => (string) Str::uuid()];
    if ($isDirect) {
        $payload['direct'] = ['product_id' => $this->direct->id, 'quantity' => 1];
    }
    $orders = Order::count();

    $first = $this->actingAs($this->customer, 'sanctum')->postJson('/api/v1/checkout', $payload)->assertCreated();
    $second = $this->postJson('/api/v1/checkout', $payload)->assertCreated();

    expect($second->json('data.id'))->toBe($first->json('data.id'));
    expect(Order::count())->toBe($orders + 1);
    Queue::assertPushed(SendOrderInvoice::class, 1);
})->with(['cart' => false, 'direct' => true]);

test('a checkout id belongs to one account', function () {
    $other = User::factory()->create(['role_id' => $this->customer->role_id]);
    $payload = [...$this->payload, 'checkout_id' => (string) Str::uuid(), 'direct' => ['product_id' => $this->direct->id, 'quantity' => 1]];

    $first = $this->actingAs($this->customer, 'sanctum')->postJson('/api/v1/checkout', $payload)->assertCreated();
    $second = $this->actingAs($other, 'sanctum')
        ->postJson('/api/v1/checkout', [...$payload, 'address_id' => Address::factory()->for($other)->create()->id])
        ->assertCreated();

    expect($second->json('data.id'))->not->toBe($first->json('data.id'));
});

test('a coupon for a direct purchase uses the price of that product only', function () {
    $coupon = Coupon::factory()->create(['type' => 'percent', 'value' => 10, 'min_purchase' => 0, 'max_discount' => null]);

    $this->actingAs($this->customer, 'sanctum')
        ->postJson('/api/v1/coupons/check', ['code' => $coupon->code, 'direct' => ['product_id' => $this->direct->id, 'quantity' => 1]])
        ->assertOk()
        ->assertJsonPath('data.discount', 5000);
});

test('sales and cancellations are written to the stock log', function () {
    $order = Order::findOrFail($this->actingAs($this->customer, 'sanctum')->postJson('/api/v1/checkout', $this->payload)->json('data.id'));

    $sale = StockMovement::where('order_id', $order->id)->sole();
    expect($sale)->change->toBe(-2)->stock_after->toBe(8)->reason->toBe(StockReason::Sale);

    app(OrderService::class)->cancelByCustomer($order, $this->customer);

    $cancelled = StockMovement::where('order_id', $order->id)->latest('id')->first();
    expect($cancelled)->change->toBe(2)->stock_after->toBe(10)->reason->toBe(StockReason::OrderCancelled);
    expect($this->inCart->refresh()->stock)->toBe(10);
});
