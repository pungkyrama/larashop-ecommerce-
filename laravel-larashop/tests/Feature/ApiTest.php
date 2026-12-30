<?php

use App\Models\Address;
use App\Models\Courier;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Storage::fake('public');
    Storage::fake('local');
});

test('guest can register as customer via api', function () {
    $response = $this->postJson('/api/v1/register', [
        'name' => 'Budi Pembeli',
        'email' => 'budi@larashop.test',
        'phone' => '081234567890',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertCreated()
        ->assertJsonStructure([
            'message',
            'token',
            'user' => ['id', 'name', 'email', 'role'],
        ]);

    $this->assertDatabaseHas('users', [
        'email' => 'budi@larashop.test',
    ]);
});

test('customer can login via api and obtain token', function () {
    $response = $this->postJson('/api/v1/login', [
        'email' => 'customer@larashop.test',
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['message', 'token', 'user']);
});

test('guest can browse catalog endpoints', function () {
    $this->getJson('/api/v1/banners')->assertOk()->assertJsonStructure(['data']);
    $this->getJson('/api/v1/categories')->assertOk()->assertJsonStructure(['data']);
    $this->getJson('/api/v1/brands')->assertOk()->assertJsonStructure(['data']);
    $this->getJson('/api/v1/tags')->assertOk()->assertJsonStructure(['data']);
    $this->getJson('/api/v1/couriers')->assertOk()->assertJsonStructure(['data']);

    $productsRes = $this->getJson('/api/v1/products')->assertOk();
    $productsRes->assertJsonStructure(['data', 'links', 'meta']);

    $product = Product::active()->first();
    $this->getJson("/api/v1/products/{$product->slug}")
        ->assertOk()
        ->assertJsonPath('data.id', $product->id)
        ->assertJsonStructure(['data', 'related', 'can_review']);
});

test('authenticated customer can fetch and update profile', function () {
    $customer = User::whereRelation('role', 'slug', Role::CUSTOMER)->first();

    $this->actingAs($customer, 'sanctum')
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.email', $customer->email);

    $avatar = UploadedFile::fake()->image('budi.jpg');

    $this->actingAs($customer, 'sanctum')
        ->postJson('/api/v1/me', [
            'name' => 'Budi Santoso Update',
            'phone' => '081299998888',
            'gender' => 'male',
            'birth_date' => '1995-05-10',
            'bio' => 'Saya suka belanja disini.',
            'avatar' => $avatar,
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Budi Santoso Update');

    $customer->refresh();
    expect($customer->name)->toBe('Budi Santoso Update');
    expect($customer->avatar)->not->toBeNull();
    expect($customer->profile->gender)->toBe('male');

    $this->actingAs($customer, 'sanctum')
        ->postJson('/api/v1/me', [
            'name' => 'Budi Santoso Update',
            'remove_avatar' => true,
        ])
        ->assertOk();

    $customer->refresh();
    expect($customer->avatar)->toBeNull();
});

test('authenticated customer can manage addresses via api', function () {
    $customer = User::whereRelation('role', 'slug', Role::CUSTOMER)->first();

    $storeRes = $this->actingAs($customer, 'sanctum')
        ->postJson('/api/v1/addresses', [
            'label' => 'Rumah Baru',
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'postal_code' => '40132',
            'full_address' => 'Jl. Dago No. 123',
            'is_default' => true,
        ]);

    $storeRes->assertCreated();
    $addressId = $storeRes->json('data.id');

    $this->actingAs($customer, 'sanctum')
        ->getJson("/api/v1/addresses/{$addressId}")
        ->assertOk()
        ->assertJsonPath('data.label', 'Rumah Baru');

    $this->actingAs($customer, 'sanctum')
        ->putJson("/api/v1/addresses/{$addressId}", [
            'label' => 'Kantor Baru',
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'postal_code' => '40132',
            'full_address' => 'Jl. Dago No. 456',
            'is_default' => true,
        ])
        ->assertOk()
        ->assertJsonPath('data.label', 'Kantor Baru');

    $address = Address::find($addressId);

    $this->actingAs($customer, 'sanctum')
        ->deleteJson("/api/v1/addresses/{$addressId}")
        ->assertOk();

    $this->assertDatabaseMissing('addresses', ['id' => $addressId]);
});

test('authenticated customer can manage cart, wishlist, and checkout', function () {
    $customer = User::whereRelation('role', 'slug', Role::CUSTOMER)->first();
    $product = Product::active()->whereNull('max_price')->where('stock', '>', 5)->first();

    $this->actingAs($customer, 'sanctum')
        ->postJson("/api/v1/wishlist/{$product->id}")
        ->assertOk()
        ->assertJsonPath('is_wishlisted', true);

    $cartRes = $this->actingAs($customer, 'sanctum')
        ->postJson('/api/v1/cart/items', [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

    $cartRes->assertOk();
    $itemId = $cartRes->json('data.items.0.id');

    $this->actingAs($customer, 'sanctum')
        ->patchJson("/api/v1/cart/items/{$itemId}", [
            'quantity' => 3,
        ])
        ->assertOk()
        ->assertJsonPath('data.items.0.quantity', 3);

    $address = $customer->addresses()->first() ?? Address::factory()->create(['user_id' => $customer->id]);
    $courier = Courier::active()->first();

    $checkoutRes = $this->actingAs($customer, 'sanctum')
        ->postJson('/api/v1/checkout', [
            'address_id' => $address->id,
            'courier_id' => $courier->id,
            'notes' => 'Tolong packing kayu',
        ]);

    $checkoutRes->assertCreated();
    $orderId = $checkoutRes->json('data.id');

    $this->actingAs($customer, 'sanctum')
        ->getJson("/api/v1/orders/{$orderId}")
        ->assertOk()
        ->assertJsonPath('data.id', $orderId);

    $proof = UploadedFile::fake()->image('transfer.jpg');

    $this->actingAs($customer, 'sanctum')
        ->postJson("/api/v1/orders/{$orderId}/payment", [
            'bank_name' => 'BCA',
            'account_name' => 'Budi Santoso',
            'proof' => $proof,
        ])
        ->assertOk();

    $this->actingAs($customer, 'sanctum')
        ->postJson("/api/v1/orders/{$orderId}/cancel")
        ->assertOk();
});
