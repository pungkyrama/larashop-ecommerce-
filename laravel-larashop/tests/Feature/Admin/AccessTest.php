<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function panelUser(string $role): User
{
    return User::whereRelation('role', 'slug', $role)->firstOrFail();
}

function panelPages(): array
{
    $product = Product::first();
    $order = Order::first();

    return [
        'everyone' => [
            route('admin.dashboard'), route('admin.profile.edit'), route('admin.search', ['q' => 'a']),
            route('admin.products.index'), route('admin.products.create'), route('admin.products.edit', $product), route('admin.products.variants.index', $product),
            route('admin.inventory.index'), route('admin.inventory.show', $product),
            route('admin.categories.index'), route('admin.brands.index'), route('admin.tags.index'), route('admin.couriers.index'),
            route('admin.orders.index'), route('admin.orders.show', $order), route('admin.payments.index'), route('admin.reviews.index'),
            route('admin.notifications.index'),
        ],
        'admin only' => [
            route('admin.coupons.index'), route('admin.banners.index'), route('admin.footer.edit'), route('admin.users.index'),
        ],
    ];
}

test('admin can open every page', function () {
    $this->actingAs(panelUser(Role::ADMIN));

    foreach (array_merge(...array_values(panelPages())) as $url) {
        $this->get($url)->assertOk();
    }
});

test('staff can open daily pages but not marketing and users', function () {
    $this->actingAs(panelUser(Role::STAFF));
    $pages = panelPages();

    foreach ($pages['everyone'] as $url) {
        $this->get($url)->assertOk();
    }
    foreach ($pages['admin only'] as $url) {
        $this->get($url)->assertForbidden();
    }

    $this->get(route('admin.dashboard'))
        ->assertDontSee(route('admin.users.index'))
        ->assertDontSee(route('admin.coupons.index'));
});

test('staff search does not reveal user accounts', function () {
    $customer = panelUser(Role::CUSTOMER);

    $this->actingAs(panelUser(Role::STAFF))
        ->get(route('admin.search', ['q' => $customer->email]))
        ->assertOk()
        ->assertSee('Tidak ada hasil');

    $this->actingAs(panelUser(Role::ADMIN))
        ->get(route('admin.search', ['q' => $customer->email]))
        ->assertSee(route('admin.users.edit', $customer));
});

test('customers cannot open any panel page or change stock', function () {
    $this->actingAs(panelUser(Role::CUSTOMER));

    foreach (array_merge(...array_values(panelPages())) as $url) {
        $this->get($url)->assertForbidden();
    }

    $product = Product::first();
    $this->post(route('admin.inventory.store', $product), ['mode' => 'add', 'amount' => 5, 'reason' => 'restock', 'seen_stock' => $product->stock])
        ->assertForbidden();
    expect($product->fresh()->stock)->toBe($product->stock);
});

test('/admin leads to the dashboard, or to login first', function () {
    $this->get('/admin')->assertRedirect(route('login'));

    $this->actingAs(panelUser(Role::STAFF))->get('/admin')->assertRedirect('/admin/dashboard');
});

test('web registration creates an inactive staff account that cannot open the panel', function () {
    $this->post(route('register'), [
        'name' => 'Calon Staff',
        'email' => 'calon@larashop.test',
        'password' => 'rahasia-123',
        'password_confirmation' => 'rahasia-123',
    ])->assertRedirect(route('verification.notice'));

    $user = User::where('email', 'calon@larashop.test')->sole();
    expect($user->isStaff())->toBeTrue()->and($user->is_active)->toBeFalse();

    $user->markEmailAsVerified();
    expect($this->actingAs($user)->get(route('admin.dashboard'))->isOk())->toBeFalse();
});

test('the panel login page sends buyers to the store login page', function () {
    config(['shop.frontend_url' => 'https://toko.test']);

    $this->get(route('login'))->assertOk()->assertSee('Masuk sebagai')->assertSee('href="https://toko.test/login"', false);
});
