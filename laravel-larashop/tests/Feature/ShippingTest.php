<?php

use App\Enums\ShippingZone;
use App\Mail\OrderInvoiceMail;
use App\Models\Address;
use App\Models\Courier;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\ShippingService;
use Database\Factories\CourierFactory;
use Database\Seeders\CourierSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->customer = User::factory()->customer()->create();
    Sanctum::actingAs($this->customer);
});

/** Alamat pelanggan uji di provinsi tertentu. */
function addressIn(string $province): Address
{
    return Address::factory()->for(test()->customer)->create(['province' => $province]);
}

function courierWithRates(array $rates, array $attributes = []): Courier
{
    return Courier::factory()->create(['rates' => $rates, ...$attributes]);
}

/** Tarif pilihan barang tunggal, tanpa keranjang. */
function quoteUrl(Address $address, Product $product, int $quantity = 1, ?int $variantId = null): string
{
    return '/api/v1/shipping/quotes?'.http_build_query([
        'address_id' => $address->id,
        'direct' => ['product_id' => $product->id, 'variant_id' => $variantId, 'quantity' => $quantity],
    ]);
}

test('every province belongs to exactly one zone', function () {
    $provinces = ShippingZone::provinces();

    expect($provinces)->toHaveCount(38)->and(array_unique($provinces))->toHaveCount(38);

    foreach ($provinces as $province) {
        expect(ShippingZone::forProvince($province))->not->toBeNull($province);
    }
});

test('the zone follows the destination and the shipping origin', function () {
    expect(ShippingZone::forProvince('DKI Jakarta'))->toBe(ShippingZone::Local)
        ->and(ShippingZone::forProvince('  dki   jakarta '))->toBe(ShippingZone::Local)
        ->and(ShippingZone::forProvince('Jawa Barat'))->toBe(ShippingZone::Java)
        ->and(ShippingZone::forProvince('Papua Tengah'))->toBe(ShippingZone::MalukuPapua)
        ->and(ShippingZone::forProvince('Tangerang'))->toBeNull();

    config(['shop.shipping_origin' => ['city' => 'Denpasar', 'province' => 'Bali']]);

    expect(ShippingZone::forProvince('Bali'))->toBe(ShippingZone::Local)
        ->and(ShippingZone::forProvince('DKI Jakarta'))->toBe(ShippingZone::Java);
});

test('weight is rounded up to a full kilogram', function (int $grams, int $kilograms) {
    expect(ShippingService::kilograms($grams))->toBe($kilograms);
})->with([[0, 1], [1, 1], [1000, 1], [1001, 2], [2500, 3]]);

test('quotes depend on destination and weight, cheapest first', function () {
    $product = Product::factory()->create(['weight' => 700, 'stock' => 10]);
    $fast = courierWithRates(['local' => ['cost' => 20000, 'estimate' => '1 hari'], 'sumatra' => ['cost' => 48000, 'estimate' => '1-2 hari']], ['name' => 'JNE', 'service' => 'YES']);
    $cheap = courierWithRates(['local' => ['cost' => 9000, 'estimate' => '1-2 hari'], 'sumatra' => ['cost' => 25000, 'estimate' => '3-5 hari']], ['name' => 'JNE', 'service' => 'REG']);

    $this->getJson(quoteUrl(addressIn('Lampung'), $product, 2))->assertOk()
        ->assertJsonPath('data.zone', 'Sumatera')->assertJsonPath('data.origin', 'Jakarta')
        ->assertJsonPath('data.weight', 1400)->assertJsonPath('data.kilograms', 2)
        ->assertJsonPath('data.options', [
            ['courier_id' => $cheap->id, 'name' => 'JNE REG', 'cost' => 50000, 'estimate' => '3-5 hari'],
            ['courier_id' => $fast->id, 'name' => 'JNE YES', 'cost' => 96000, 'estimate' => '1-2 hari'],
        ]);

    $this->getJson(quoteUrl(addressIn('DKI Jakarta'), $product))->assertOk()->assertJsonPath('data.options.0.cost', 9000);
});

test('couriers that are inactive or do not serve the zone are left out', function () {
    $product = Product::factory()->create(['weight' => 100, 'stock' => 5]);
    courierWithRates(['local' => ['cost' => 9000, 'estimate' => '1 hari']]);
    courierWithRates(CourierFactory::flat(8000), ['is_active' => false]);

    $this->getJson(quoteUrl(addressIn('Papua'), $product))->assertOk()->assertJsonPath('data.options', []);
});

test('cart quotes add up every line and use the weight of the variant', function () {
    courierWithRates(CourierFactory::flat(10000));
    $plain = Product::factory()->create(['weight' => 400, 'stock' => 10]);
    $shirt = Product::factory()->create(['weight' => 50, 'stock' => 0]);
    $heavy = ProductVariant::factory()->for($shirt)->options(Ukuran: 'XL')->create(['weight' => 900, 'stock' => 5]);
    $cart = $this->customer->cart()->firstOrCreate();
    $cart->items()->create(['product_id' => $plain->id, 'quantity' => 3]);
    $cart->items()->create(['product_id' => $shirt->id, 'variant_id' => $heavy->id, 'quantity' => 2]);

    $this->getJson('/api/v1/shipping/quotes?address_id='.addressIn('Bali')->id)->assertOk()
        ->assertJsonPath('data.weight', 3000)->assertJsonPath('data.kilograms', 3)->assertJsonPath('data.options.0.cost', 30000);
});

test('an unknown province is explained instead of guessed', function () {
    $product = Product::factory()->create(['stock' => 5]);
    $courier = courierWithRates(CourierFactory::flat(10000));
    $address = addressIn('Jabar');

    $this->getJson(quoteUrl($address, $product))->assertUnprocessable()->assertJsonValidationErrors('address_id')
        ->assertJsonPath('errors.address_id.0', fn (string $message) => str_contains($message, 'Provinsi "Jabar" tidak dikenal'));

    $this->postJson('/api/v1/checkout', ['address_id' => $address->id, 'courier_id' => $courier->id, 'direct' => ['product_id' => $product->id, 'quantity' => 1]])
        ->assertUnprocessable()->assertJsonValidationErrors('address_id');

    expect(Order::count())->toBe(0)->and($product->fresh()->stock)->toBe(5);
});

test('quotes need an owned address and something to ship', function () {
    $product = Product::factory()->create(['stock' => 5]);
    $someoneElse = Address::factory()->create();

    $this->getJson(quoteUrl($someoneElse, $product))->assertNotFound();
    $this->getJson('/api/v1/shipping/quotes?address_id='.addressIn('Bali')->id)->assertUnprocessable()->assertJsonValidationErrors('cart');
    $this->getJson('/api/v1/shipping/quotes')->assertUnprocessable()->assertJsonValidationErrors('address_id');
});

test('guests cannot ask for quotes', function () {
    $this->app['auth']->forgetGuards();

    $this->getJson('/api/v1/shipping/quotes?address_id=1')->assertUnauthorized();
});

test('checkout charges the quoted rate and keeps a copy of the service', function () {
    $product = Product::factory()->create(['price' => 100000, 'weight' => 1200, 'stock' => 5]);
    $courier = courierWithRates(['java' => ['cost' => 15000, 'estimate' => '2-3 hari']], ['name' => 'JNE', 'service' => 'REG']);

    $id = $this->postJson('/api/v1/checkout', [
        'address_id' => addressIn('Jawa Barat')->id, 'courier_id' => $courier->id, 'total' => 245000,
        'direct' => ['product_id' => $product->id, 'quantity' => 2],
    ])->assertCreated()
        ->assertJsonPath('data.shipping_cost', 45000)
        ->json('data.id');

    $courier->update(['name' => 'Nama Baru', 'rates' => ['java' => ['cost' => 99000, 'estimate' => '9 hari']]]);
    $courier->delete();

    $this->getJson("/api/v1/orders/{$id}")->assertOk()
        ->assertJsonPath('data.courier_name', 'JNE REG')->assertJsonPath('data.shipping_estimate', '2-3 hari');
    expect((new OrderInvoiceMail(Order::with(['user', 'items'])->find($id)))->render())->toContain('JNE REG');
});

test('checkout stops when the total is no longer what the buyer saw', function () {
    $product = Product::factory()->create(['price' => 100000, 'weight' => 500, 'stock' => 5]);
    $courier = courierWithRates(CourierFactory::flat(10000));
    $payload = ['address_id' => addressIn('Bali')->id, 'courier_id' => $courier->id, 'total' => 110000, 'direct' => ['product_id' => $product->id, 'quantity' => 1]];
    $courier->update(['rates' => CourierFactory::flat(12000)]);

    $this->postJson('/api/v1/checkout', $payload)->assertUnprocessable()
        ->assertJsonPath('errors.total.0', 'Total berubah dari Rp 110.000 menjadi Rp 112.000. Periksa lagi rinciannya, lalu buat pesanan.');
    expect(Order::count())->toBe(0)->and($product->fresh()->stock)->toBe(5);

    $this->postJson('/api/v1/checkout', [...$payload, 'total' => 112000])->assertCreated()->assertJsonPath('data.total', 112000);
});

test('checkout refuses a courier that does not serve the address', function () {
    $product = Product::factory()->create(['stock' => 5]);
    $courier = courierWithRates(['local' => ['cost' => 9000, 'estimate' => '1 hari']]);
    $inactive = courierWithRates(CourierFactory::flat(9000), ['is_active' => false]);

    foreach ([$courier->id, $inactive->id, 999] as $courierId) {
        $this->postJson('/api/v1/checkout', ['address_id' => addressIn('Papua')->id, 'courier_id' => $courierId, 'direct' => ['product_id' => $product->id, 'quantity' => 1]])
            ->assertUnprocessable()->assertJsonValidationErrors('courier_id');
    }

    expect(Order::count())->toBe(0);
});

test('repeating a finished checkout returns the same order after the rate changed', function () {
    $product = Product::factory()->create(['price' => 50000, 'weight' => 500, 'stock' => 5]);
    $courier = courierWithRates(CourierFactory::flat(10000));
    $payload = ['address_id' => addressIn('Bali')->id, 'courier_id' => $courier->id, 'total' => 60000, 'checkout_id' => fake()->uuid(), 'direct' => ['product_id' => $product->id, 'quantity' => 1]];

    $id = $this->postJson('/api/v1/checkout', $payload)->assertCreated()->json('data.id');
    $courier->update(['is_active' => false]);

    $this->postJson('/api/v1/checkout', $payload)->assertCreated()->assertJsonPath('data.id', $id)->assertJsonPath('data.shipping_cost', 10000);
});

test('an address needs a province from the list', function () {
    $address = Address::factory()->make()->only(['label', 'recipient_name', 'phone', 'city', 'district', 'postal_code', 'full_address']);

    $this->getJson('/api/v1/provinces')->assertOk()->assertJsonCount(38, 'data')->assertJsonPath('data.0', 'Aceh');
    $this->postJson('/api/v1/addresses', [...$address, 'province' => 'Jabar'])->assertUnprocessable()->assertJsonPath('errors.province.0', 'Pilih provinsi dari daftar.');
    $this->postJson('/api/v1/addresses', [...$address, 'province' => 'Jawa Barat'])->assertCreated();
});

test('the courier seeder replaces flat rates but keeps rates set by staff', function () {
    $flat = courierWithRates(CourierFactory::flat(12000), ['code' => 'jne-reg', 'name' => 'JNE', 'service' => 'REG']);
    $edited = courierWithRates(['local' => ['cost' => 7000, 'estimate' => '1 hari'], 'java' => ['cost' => 9000, 'estimate' => '2 hari']], ['code' => 'pos-reg']);

    $this->seed(CourierSeeder::class);

    expect(Courier::count())->toBe(7)
        ->and($flat->fresh()->rates['sumatra'])->toBe(['cost' => 28000, 'estimate' => '3-5 hari'])
        ->and($edited->fresh()->rates)->toBe($edited->rates);

    foreach (ShippingZone::cases() as $zone) {
        expect(Courier::all()->filter(fn (Courier $courier) => isset($courier->rates[$zone->value])))->not->toBeEmpty();
    }
});
