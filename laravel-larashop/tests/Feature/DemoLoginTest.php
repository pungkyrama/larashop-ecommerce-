<?php

use App\Services\DemoLogin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local')->put(DemoLogin::FILE, json_encode([
        'customer' => ['email' => 'pembeli@contoh.test', 'password' => 'sandi-pembeli'],
        'admin' => ['email' => 'admin@contoh.test', 'password' => 'sandi-admin'],
    ]));
    config(['shop.frontend_url' => 'https://toko.test']);
});

test('a development computer can fill in both login forms', function () {
    $this->app->detectEnvironment(fn () => 'local');

    $this->getJson('/api/v1/demo-login')->assertOk()
        ->assertExactJson(['data' => ['email' => 'pembeli@contoh.test', 'password' => 'sandi-pembeli']]);

    $this->get(route('login'))->assertOk()->assertSee('https://toko.test/login?demo=1')
        ->assertSee(route('login', ['demo' => 1]))->assertDontSee('sandi-admin');
    $this->get(route('login', ['demo' => 1]))->assertOk()
        ->assertSee('value="admin@contoh.test"', false)->assertSee('value="sandi-admin"', false);
});

test('demo accounts are never shown outside a development computer', function () {
    $this->app->detectEnvironment(fn () => 'production');

    $this->getJson('/api/v1/demo-login')->assertOk()->assertExactJson(['data' => null]);
    $this->get(route('login', ['demo' => 1]))->assertOk()
        ->assertDontSee('admin@contoh.test')->assertDontSee('sandi-admin')->assertDontSee('demo=1');
});

test('login pages work without demo accounts', function () {
    $this->app->detectEnvironment(fn () => 'local');
    Storage::disk('local')->delete(DemoLogin::FILE);

    $this->getJson('/api/v1/demo-login')->assertOk()->assertExactJson(['data' => null]);
    $this->get(route('login', ['demo' => 1]))->assertOk()->assertDontSee('akun demo');
});
