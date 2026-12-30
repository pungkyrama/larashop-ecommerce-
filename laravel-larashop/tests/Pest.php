<?php

use App\Models\Address;
use App\Models\Courier;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Isi keranjang lalu checkout lewat OrderService, supaya data pesanan sama dengan alur asli.
 */
function placeOrder(User $customer, Product $product, int $quantity = 1): Order
{
    $address = $customer->addresses()->first() ?? Address::factory()->for($customer)->create();
    $courier = Courier::first() ?? Courier::factory()->create();

    $customer->cart()->firstOrCreate()->items()->create(['product_id' => $product->id, 'quantity' => $quantity]);

    return app(OrderService::class)->checkout($customer, [
        'address_id' => $address->id,
        'courier_id' => $courier->id,
    ]);
}
