<?php

use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Queue::fake();
    $this->customer = User::factory()->customer()->create();
    $this->product = Product::factory()->create(['name' => 'Kaus Uji', 'price' => 100000, 'stock' => 10]);
    $this->order = placeOrder($this->customer, $this->product, 3);
    Sanctum::actingAs($this->customer);
});

function buyAgain()
{
    return test()->postJson('/api/v1/orders/'.test()->order->id.'/reorder');
}

test('buying again fills the cart with the current price', function () {
    $this->product->update(['price' => 125000]);

    buyAgain()->assertOk()
        ->assertJsonPath('conflicts', [])
        ->assertJsonPath('data.items.0.quantity', 3)
        ->assertJsonPath('data.subtotal', 375000);
});

test('pressing the button twice does not double the items', function () {
    buyAgain()->assertOk();
    buyAgain()->assertOk()->assertJsonPath('conflicts', []);

    expect(CartItem::sole()->quantity)->toBe(3);
});

test('a smaller amount in the cart is raised and a larger one is kept', function (int $inCart, int $expected) {
    $this->customer->cart->items()->create(['product_id' => $this->product->id, 'quantity' => $inCart]);

    buyAgain()->assertOk();

    expect(CartItem::sole()->quantity)->toBe($expected);
})->with([[1, 3], [5, 5]]);

test('items that cannot be added are reported by name', function (array $changes, string $reason, int $available) {
    $this->product->update($changes);

    buyAgain()->assertOk()
        ->assertJsonPath('conflicts.0.name', 'Kaus Uji')
        ->assertJsonPath('conflicts.0.reason', $reason)
        ->assertJsonPath('conflicts.0.requested', 3)
        ->assertJsonPath('conflicts.0.available', $available)
        ->assertJsonPath('message', 'Barang dari pesanan ini belum bisa ditambahkan. Lihat alasannya di keranjang.');

    expect(CartItem::count())->toBe(0);
})->with([
    'not enough stock' => [['stock' => 2], 'stock', 2],
    'sold out' => [['stock' => 0], 'stock', 0],
    'no longer sold' => [['is_active' => false], 'inactive', 0],
]);

test('a deleted product is reported with the name on the order', function () {
    $this->product->delete();

    buyAgain()->assertOk()->assertJsonPath('conflicts.0.name', 'Kaus Uji')->assertJsonPath('conflicts.0.reason', 'missing');
});

test('a deleted variant is never replaced silently', function () {
    $variant = ProductVariant::factory()->for($this->product)->options(Ukuran: 'M')->create(['stock' => 5]);
    $this->order->items()->update(['variant_id' => $variant->id, 'variant_options' => json_encode($variant->options)]);
    $variant->delete();

    buyAgain()->assertOk()->assertJsonPath('conflicts.0.reason', 'variant')->assertJsonPath('conflicts.0.variant_label', 'Ukuran M');
    expect(CartItem::count())->toBe(0);
});

test('nobody can reorder from someone else', function () {
    Sanctum::actingAs(User::factory()->customer()->create());

    buyAgain()->assertForbidden();
});
