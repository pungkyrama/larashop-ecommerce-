<?php

use App\Http\Middleware\ProtectSharedDemo;
use App\Models\Address;
use App\Models\Courier;
use App\Models\OrderReturn;
use App\Models\Product;
use App\Models\Review;
use App\Models\ReviewPhoto;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\DemoLogin;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Storage::disk('local')->put(DemoLogin::FILE, json_encode([
        'customer' => ['email' => 'pembeli.demo@larashop.test', 'password' => 'sandi-pembeli'],
        'admin' => ['email' => 'admin.demo@larashop.test', 'password' => 'sandi-admin'],
    ]));
    config(['shop.demo_login' => true]);
    $this->app->detectEnvironment(fn () => 'production');

    $this->demoAdmin = User::factory()->admin()->create(['email' => 'admin.demo@larashop.test']);
    $this->owner = User::factory()->admin()->create(['email' => 'pemilik@toko-asli.id']);
    $this->demoBuyer = User::factory()->customer()->create(['name' => 'Pembeli Demo', 'email' => 'pembeli.demo@larashop.test']);
    $this->realBuyer = User::factory()->customer()->create(['name' => 'Orang Sungguhan', 'email' => 'orang@surat-asli.id']);
});

/**
 * Semua alamat yang mengubah data dan dilindungi middleware ini, kecuali yang sengaja dibuka.
 *
 * @return array<string, array{string, string}>
 */
function lockedRoutes(string $prefix): array
{
    $open = (new ReflectionClassConstant(ProtectSharedDemo::class, 'ALLOWED'))->getValue();

    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RoutingRoute $route) => str_starts_with($route->uri(), $prefix) && in_array('demo', $route->gatherMiddleware(), true))
        ->reject(fn (RoutingRoute $route) => in_array('GET', $route->methods(), true))
        ->map(fn (RoutingRoute $route) => [$route->methods()[0], preg_replace('/\{[^}]+\}/', '1', $route->uri())])
        ->reject(fn (array $route) => Str::is($open, $route[1]))
        ->values()->all();
}

test('both login pages offer the demo accounts online when the shop opens them', function () {
    $this->getJson('/api/v1/demo-login')->assertOk()->assertJsonPath('data.email', 'pembeli.demo@larashop.test');
    $this->get(route('login', ['demo' => 1]))->assertOk()->assertSee('value="admin.demo@larashop.test"', false);
});

test('the demo admin can open every part of the panel', function (string $route) {
    $this->actingAs($this->demoAdmin)->get(route($route))->assertOk()->assertSee('Anda memakai akun demo');
})->with([
    'admin.dashboard', 'admin.orders.index', 'admin.payments.index', 'admin.returns.index', 'admin.reviews.index', 'admin.products.index',
    'admin.products.create', 'admin.inventory.index', 'admin.categories.index', 'admin.coupons.index', 'admin.banners.index', 'admin.footer.edit',
    'admin.users.index', 'admin.profile.edit', 'admin.notifications.index',
]);

test('the demo admin cannot change anything', function () {
    $this->app->detectEnvironment(fn () => 'testing'); // tanpa pemeriksaan token formulir
    $routes = lockedRoutes('admin/');

    expect(count($routes))->toBeGreaterThan(40);
    foreach ($routes as [$method, $uri]) {
        $this->actingAs($this->demoAdmin)->from('/admin/dashboard')->call($method, $uri)
            ->assertRedirect('/admin/dashboard')->assertSessionHas('error', 'Akun demo hanya untuk melihat-lihat. Perubahan tidak disimpan.');
    }
});

test('the demo accounts keep their password, profile and addresses', function () {
    foreach ([$this->demoBuyer, $this->demoAdmin] as $user) {
        Sanctum::actingAs($user);

        expect(collect(lockedRoutes('api/'))->map(fn (array $route) => implode(' ', $route)))
            ->toContain('POST api/v1/me', 'PUT api/v1/me/password', 'POST api/v1/addresses', 'POST api/v1/products/1/reviews', 'POST api/v1/orders/1/payment', 'POST api/v1/orders/1/returns');
        foreach (lockedRoutes('api/') as [$method, $uri]) {
            $this->json($method, $uri)->assertForbidden()->assertJsonPath('message', 'Akun demo dipakai bersama, jadi bagian ini dikunci. Daftar akun sendiri untuk mencobanya.');
        }
    }
});

test('the demo buyer can shop, cancel and log out', function () {
    $product = Product::factory()->create(['stock' => 5]);
    $address = Address::factory()->for($this->demoBuyer)->create();
    $token = $this->demoBuyer->createToken('uji')->plainTextToken;
    $this->withToken($token);

    $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 2])->assertSuccessful();
    $this->postJson("/api/v1/wishlist/{$product->id}")->assertSuccessful();
    $order = $this->postJson('/api/v1/checkout', ['address_id' => $address->id, 'courier_id' => Courier::factory()->create()->id])->assertSuccessful()->json('data.id');
    $this->postJson("/api/v1/orders/{$order}/cancel")->assertSuccessful();
    $this->postJson("/api/v1/orders/{$order}/reorder")->assertSuccessful();
    $this->postJson('/api/v1/logout')->assertSuccessful();

    expect($product->fresh()->stock)->toBe(5);
});

test('the demo admin only sees sample customers', function () {
    $product = Product::factory()->create(['stock' => 50]);
    [$real, $sample] = [placeOrder($this->realBuyer, $product), placeOrder($this->demoBuyer, $product)];
    foreach ([$real, $sample] as $order) {
        ReviewPhoto::factory()->for(Review::factory()->for($order->user)->for($product))->create();
        OrderReturn::factory()->create(['order_id' => $order->id]);
    }
    // Dicari sebelum admin demo masuk, karena sesudahnya data ini tersaring
    $hidden = [
        route('admin.orders.show', $real), route('admin.users.edit', $this->realBuyer),
        route('admin.review-photos.show', ReviewPhoto::first()), route('admin.returns.photo', [$real->returns()->first(), 0]),
    ];
    $pages = [
        route('admin.dashboard'), route('admin.orders.index'), route('admin.users.index'), route('admin.reviews.index'), route('admin.payments.index', ['state' => 'unpaid']),
        route('admin.search', ['q' => 'Orang']), route('admin.search', ['q' => 'INV']), route('admin.inventory.show', $product), route('admin.notifications.index'), route('admin.returns.index'),
    ];

    foreach ($pages as $page) {
        $this->actingAs($this->demoAdmin)->get($page)->assertOk()
            ->assertDontSee('Orang Sungguhan')->assertDontSee('surat-asli.id')->assertDontSee($real->invoice_number)->assertDontSee('toko-asli.id');
    }
    foreach ($hidden as $page) {
        $this->get($page)->assertNotFound();
    }

    $csv = $this->get(route('admin.orders.export'))->assertOk()->streamedContent();
    expect($csv)->toContain($sample->invoice_number)->not->toContain($real->invoice_number);
    $this->get(route('admin.orders.show', $sample))->assertOk()->assertSee('Pembeli Demo');

    $this->actingAs($this->owner)->get(route('admin.orders.index'))->assertOk()
        ->assertSee($real->invoice_number)->assertSee($sample->invoice_number)->assertDontSee('Anda memakai akun demo');
    $this->get(route('admin.orders.show', $real))->assertOk()->assertSee('Orang Sungguhan');
});

test('the demo admin is not notified about real customers', function () {
    $product = Product::factory()->create(['stock' => 50]);

    placeOrder($this->realBuyer, $product);
    expect($this->demoAdmin->notifications()->count())->toBe(0)->and($this->owner->notifications()->count())->toBe(1);

    placeOrder($this->demoBuyer, $product);
    expect($this->demoAdmin->notifications()->count())->toBe(1)->and($this->owner->notifications()->count())->toBe(2);
});

test('no email is sent to sample addresses while the demo is public', function () {
    $sent = fn () => Mail::mailer('array')->getSymfonyTransport()->messages()->count();
    $send = fn (string $to) => Mail::mailer('array')->raw('Isi', fn ($message) => $message->to($to)->subject('Uji'));

    $send('pembeli.demo@larashop.test');
    $send('budi1@example.com');
    expect($sent())->toBe(0);

    $send('orang@surat-asli.id');
    expect($sent())->toBe(1);

    config(['shop.demo_login' => false]);
    $send('pembeli.demo@larashop.test');
    expect($sent())->toBe(2);
});

test('the same account is not limited on a development computer', function () {
    config(['shop.demo_login' => false]);
    $this->app->detectEnvironment(fn () => 'testing');
    $order = placeOrder($this->realBuyer, Product::factory()->create(['stock' => 5]));

    $this->actingAs($this->demoAdmin)->get(route('admin.orders.show', $order))->assertOk()->assertDontSee('Anda memakai akun demo');
    $this->put(route('admin.footer.update'), ['about' => 'Teks baru', 'email' => null, 'phone' => null, 'hours' => null, 'version' => StoreSetting::footerVersion()])->assertSessionHas('success');
    expect(StoreSetting::footer()['about'])->toBe('Teks baru');
});
