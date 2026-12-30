<?php

use App\Enums\OrderStatus;
use App\Enums\StockReason;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Courier;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->customer = User::factory()->customer()->create();
    $this->product = Product::factory()->create(['name' => 'Kaus Uji', 'price' => 100000, 'stock' => 0, 'weight' => 200]);
    $this->small = shirt('S', ['price' => 100000, 'stock' => 5]);
    $this->large = shirt('L', ['price' => 120000, 'stock' => 3, 'weight' => 250]);
    $this->product->refresh();
});

function shirt(string $size, array $attributes = []): ProductVariant
{
    return ProductVariant::factory()->for(test()->product)->options(Ukuran: $size, Warna: 'Putih')->create(['sku' => "KAUS-{$size}", ...$attributes]);
}

function addToCart(?ProductVariant $variant, int $quantity = 1)
{
    return test()->actingAs(test()->customer, 'sanctum')->postJson('/api/v1/cart/items', [
        'product_id' => test()->product->id, 'variant_id' => $variant?->id, 'quantity' => $quantity,
    ]);
}

function checkoutCart(array $data = []): Order
{
    $address = test()->customer->addresses()->first() ?? Address::factory()->for(test()->customer)->create();

    return app(OrderService::class)->checkout(test()->customer, [
        'address_id' => $address->id, 'courier_id' => (Courier::first() ?? Courier::factory()->create())->id, ...$data,
    ]);
}

describe('catalog', function () {
    it('summarises price and stock from the variants on sale', function () {
        expect($this->product)->price->toBe(100000)->max_price->toBe(120000)->stock->toBe(8);

        $this->large->update(['is_active' => false]);
        $this->product->syncVariants();
        expect($this->product->refresh())->price->toBe(100000)->max_price->toBe(100000)->stock->toBe(5);

        // Semua nonaktif: tetap dikenali sebagai produk bervarian, tetapi tidak ada yang bisa dibeli.
        $this->small->update(['is_active' => false]);
        $this->product->syncVariants();
        expect($this->product->refresh())->stock->toBe(0)->hasVariants()->toBeTrue();
    });

    it('lists only variants on sale on the product page', function () {
        shirt('XL', ['is_active' => false]);

        $this->getJson("/api/v1/products/{$this->product->slug}")
            ->assertOk()
            ->assertJsonPath('data.has_variants', true)
            ->assertJsonPath('data.max_price', 120000)
            ->assertJsonCount(2, 'data.variants')
            ->assertJsonPath('data.variants.1', [
                'id' => $this->large->id,
                'sku' => 'KAUS-L',
                'options' => [['name' => 'Ukuran', 'value' => 'L'], ['name' => 'Warna', 'value' => 'Putih']],
                'price' => 120000,
                'stock' => 3,
                'weight' => 250,
                'image_url' => null,
            ]);
    });

    it('marks products without variants and finds a product by variant sku', function () {
        $plain = Product::factory()->create(['name' => 'Gelas Uji', 'stock' => 4]);

        $this->getJson("/api/v1/products/{$plain->slug}")->assertJsonPath('data.has_variants', false)->assertJsonPath('data.variants', []);
        $this->getJson('/api/v1/products?search=KAUS-L')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->product->id)
            ->assertJsonMissingPath('data.0.variants');
    });
});

describe('cart', function () {
    it('keeps two sizes of one product on separate lines with their own price and stock', function () {
        addToCart($this->small, 2)->assertOk()->assertJsonPath('message', 'Kaus Uji (Ukuran S, Warna Putih) ditambahkan ke keranjang.');
        addToCart($this->small, 1)->assertOk();

        addToCart($this->large, 1)->assertOk()
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.0.quantity', 3)
            ->assertJsonPath('data.items.1', fn (array $line) => $line['variant_id'] === $this->large->id
                && $line['variant_label'] === 'Ukuran L, Warna Putih' && $line['price'] === 120000 && $line['stock'] === 3 && $line['issue'] === null)
            ->assertJsonPath('data.subtotal', 420000);
    });

    it('refuses to buy without a valid variant', function (Closure $variantId, string $message) {
        test()->actingAs($this->customer, 'sanctum')
            ->postJson('/api/v1/cart/items', ['product_id' => $this->product->id, 'variant_id' => $variantId->call($this), 'quantity' => 1])
            ->assertJsonValidationErrors(['variant_id' => $message]);

        expect(CartItem::count())->toBe(0);
    })->with([
        'no choice' => [fn () => null, 'Pilih varian barang ini dulu.'],
        'variant of another product' => [fn () => ProductVariant::factory()->create()->id, 'Varian ini sudah tidak ada.'],
        'variant that does not exist' => [fn () => 999999, 'Varian ini sudah tidak ada.'],
        'inactive variant' => [fn () => shirt('XL', ['is_active' => false])->id, 'Varian ini sedang tidak dijual.'],
    ]);

    it('checks the stock of the variant, not of the whole product', function () {
        addToCart($this->large, 4)->assertJsonValidationErrors(['quantity' => 'Stok Kaus Uji (Ukuran L, Warna Putih) hanya tersisa 3.']);

        $itemId = addToCart($this->large, 3)->json('data.items.0.id');
        $this->patchJson("/api/v1/cart/items/{$itemId}", ['quantity' => 4])->assertJsonValidationErrors('quantity');
        expect(CartItem::sole()->quantity)->toBe(3);
    });

    it('never stores the same line twice, with or without a variant', function (bool $withVariant) {
        $cart = $this->customer->cart()->create();
        $line = $withVariant
            ? ['product_id' => $this->product->id, 'variant_id' => $this->small->id, 'quantity' => 1]
            : ['product_id' => Product::factory()->create(['stock' => 5])->id, 'quantity' => 1];
        $cart->items()->create($line);

        expect(fn () => $cart->items()->create($line))->toThrow(UniqueConstraintViolationException::class);
    })->with([true, false]);

    it('asks for a variant when the line was added before the product had variants', function () {
        $this->customer->cart()->create()->items()->create(['product_id' => $this->product->id, 'quantity' => 1]);

        $this->actingAs($this->customer, 'sanctum')->getJson('/api/v1/cart')
            ->assertJsonPath('data.items.0.issue', ['code' => 'variant', 'message' => 'Pilih varian barang ini dulu.']);
        expect(fn () => checkoutCart())->toThrow('Kaus Uji: Pilih varian barang ini dulu.');
        expect(Order::count())->toBe(0);
    });

    it('previews guest lines per variant and rejects the same variant twice', function () {
        $items = [
            ['product_id' => $this->product->id, 'variant_id' => $this->small->id, 'quantity' => 1],
            ['product_id' => $this->product->id, 'variant_id' => $this->large->id, 'quantity' => 4],
            ['product_id' => $this->product->id, 'quantity' => 1],
        ];

        $this->postJson('/api/v1/cart/preview', ['items' => $items])
            ->assertOk()
            ->assertJsonPath('data.items.0.id', "{$this->product->id}-{$this->small->id}")
            ->assertJsonPath('data.items.0.issue', null)
            ->assertJsonPath('data.items.1.issue', ['code' => 'stock', 'message' => 'Stok hanya tersisa 3.'])
            ->assertJsonPath('data.items.2.issue.code', 'variant');

        $this->postJson('/api/v1/cart/preview', ['items' => [$items[0], $items[1], $items[0]]])
            ->assertJsonValidationErrors(['items.0.product_id', 'items.2.product_id'])
            ->assertJsonMissingValidationErrors('items.1.product_id');
    });

    it('merges a guest cart per variant and reports what does not fit', function () {
        addToCart($this->small, 2);

        $response = $this->postJson('/api/v1/cart/merge', ['merge_id' => (string) Str::uuid(), 'items' => [
            ['product_id' => $this->product->id, 'variant_id' => $this->small->id, 'quantity' => 1],
            ['product_id' => $this->product->id, 'variant_id' => $this->large->id, 'quantity' => 9],
            ['product_id' => $this->product->id, 'quantity' => 1],
        ]])->assertOk();

        expect($response->json('conflicts'))->toHaveCount(2)
            ->and($response->json('conflicts.0'))->toMatchArray(['variant_id' => $this->large->id, 'variant_label' => 'Ukuran L, Warna Putih', 'reason' => 'stock', 'requested' => 9, 'in_cart' => 0, 'available' => 3])
            ->and($response->json('conflicts.1'))->toMatchArray(['variant_id' => null, 'reason' => 'variant', 'available' => 0, 'slug' => $this->product->slug]);
        expect(CartItem::sole())->variant_id->toBe($this->small->id)->quantity->toBe(3);
    });

    it('loads the cart with the same number of queries for one or many lines', function () {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($this->customer, 'sanctum')->getJson('/api/v1/cart')->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        addToCart($this->small);
        $one = $count();
        addToCart($this->large);
        foreach (ProductVariant::factory()->count(3)->create() as $variant) {
            $this->customer->cart->items()->create(['product_id' => $variant->product_id, 'variant_id' => $variant->id, 'quantity' => 1]);
        }

        expect($count())->toBe($one);
    });
});

describe('orders', function () {
    it('copies the chosen variant into the order and takes its stock once', function () {
        addToCart($this->small, 2);
        addToCart($this->large, 1);
        $order = checkoutCart();

        expect($order->subtotal)->toBe(320000);
        expect($order->items()->orderBy('id')->get()->map->only(['sku', 'variant_label', 'price', 'weight', 'quantity', 'subtotal'])->all())->toBe([
            ['sku' => 'KAUS-S', 'variant_label' => 'Ukuran S, Warna Putih', 'price' => 100000, 'weight' => $this->small->weight, 'quantity' => 2, 'subtotal' => 200000],
            ['sku' => 'KAUS-L', 'variant_label' => 'Ukuran L, Warna Putih', 'price' => 120000, 'weight' => 250, 'quantity' => 1, 'subtotal' => 120000],
        ]);
        expect($this->small->refresh()->stock)->toBe(3)
            ->and($this->large->refresh()->stock)->toBe(2)
            ->and($this->product->refresh()->stock)->toBe(5);
        expect($this->product->stockMovements()->where('reason', StockReason::Sale)->orderBy('id')->get()->map->only(['variant_name', 'change', 'stock_after'])->all())->toBe([
            ['variant_name' => 'Ukuran S, Warna Putih', 'change' => -2, 'stock_after' => 3],
            ['variant_name' => 'Ukuran L, Warna Putih', 'change' => -1, 'stock_after' => 2],
        ]);
    });

    it('keeps the old invoice unchanged after the variant is edited or deleted', function () {
        addToCart($this->large, 3);
        $order = checkoutCart();
        $this->large->delete();

        $this->getJson("/api/v1/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.items.0.variant_label', 'Ukuran L, Warna Putih')
            ->assertJsonPath('data.items.0.sku', 'KAUS-L')
            ->assertJsonPath('data.items.0.price', 120000)
            ->assertJsonPath('data.items.0.thumbnail_url', $this->product->thumbnail_url);
    });

    it('returns stock to the variant when the order is cancelled', function () {
        addToCart($this->large, 3);
        $order = checkoutCart();
        expect($this->product->refresh()->stock)->toBe(5);

        app(OrderService::class)->cancelByCustomer($order, $this->customer);

        expect($this->large->refresh()->stock)->toBe(3)->and($this->product->refresh()->stock)->toBe(8);
    });

    it('writes a note instead of guessing when the returned item has no matching variant', function () {
        $plain = Product::factory()->create(['stock' => 5]);
        $order = placeOrder($this->customer, $plain, 2);
        ProductVariant::factory()->for($plain)->create(['stock' => 3]);

        app(OrderService::class)->changeStatus($order, OrderStatus::Cancelled);

        expect($plain->refresh()->stock)->toBe(3);
        expect($plain->stockMovements()->latest('id')->first())
            ->change->toBe(0)
            ->reason->toBe(StockReason::OrderCancelled)
            ->note->toContain('2 unit')
            ->note->toContain('belum masuk stok lagi');
    });

    it('buys one variant directly without touching the cart', function () {
        addToCart($this->small, 1);
        $address = Address::factory()->for($this->customer)->create();
        $payload = ['address_id' => $address->id, 'courier_id' => Courier::factory()->create()->id];

        $this->postJson('/api/v1/checkout', [...$payload, 'direct' => ['product_id' => $this->product->id, 'quantity' => 1]])
            ->assertJsonValidationErrors(['cart' => 'Kaus Uji: Pilih varian barang ini dulu.']);
        $this->postJson('/api/v1/checkout', [...$payload, 'direct' => ['product_id' => $this->product->id, 'variant_id' => $this->large->id, 'quantity' => 2]])
            ->assertCreated()
            ->assertJsonPath('data.items.0.variant_label', 'Ukuran L, Warna Putih')
            ->assertJsonPath('data.subtotal', 240000);

        expect($this->large->refresh()->stock)->toBe(1)->and(CartItem::sole()->variant_id)->toBe($this->small->id);
    });

    it('checks the coupon minimum against the variant price', function () {
        $coupon = Coupon::factory()->create(['min_purchase' => 110000]);
        $check = fn (ProductVariant $variant) => $this->actingAs($this->customer, 'sanctum')->postJson('/api/v1/coupons/check', [
            'code' => $coupon->code, 'direct' => ['product_id' => $this->product->id, 'variant_id' => $variant->id, 'quantity' => 1],
        ]);

        $check($this->small)->assertJsonValidationErrors('coupon_code');
        $check($this->large)->assertOk();
    });
});
