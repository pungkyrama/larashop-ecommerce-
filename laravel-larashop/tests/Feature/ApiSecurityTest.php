<?php

use App\Models\Product;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

describe('access tokens', function () {
    it('signs out other devices when the customer changes the password', function () {
        $user = User::factory()->customer()->create();
        $current = $user->createToken('react-app')->plainTextToken;
        $other = $user->createToken('react-app')->plainTextToken;

        $this->withToken($current)->putJson('/api/v1/me/password', [
            'current_password' => 'password',
            'password' => 'password-baru-1',
            'password_confirmation' => 'password-baru-1',
        ])->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($other)->getJson('/api/v1/me')->assertUnauthorized();

        $this->app['auth']->forgetGuards();
        $this->withToken($current)->getJson('/api/v1/me')->assertOk();
    });

    it('signs out every device when an admin sets a new password for the user', function () {
        $user = User::factory()->customer()->create();
        $user->createToken('react-app');

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.users.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'role_id' => $user->role_id,
                'password' => 'password-baru-1',
                'password_confirmation' => 'password-baru-1',
                'is_active' => '1',
            ])
            ->assertSessionHas('success');

        expect($user->tokens()->count())->toBe(0);
    });

    it('keeps the user signed in when an admin edits the profile without a new password', function () {
        $user = User::factory()->customer()->create();
        $user->createToken('react-app');

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.users.update', $user), [
                'name' => 'Nama Baru',
                'email' => $user->email,
                'role_id' => $user->role_id,
                'is_active' => '1',
            ])
            ->assertSessionHas('success');

        expect($user->tokens()->count())->toBe(1);
    });

    it('rejects a token that is older than the configured lifetime', function () {
        $token = User::factory()->customer()->create()->createToken('react-app')->plainTextToken;

        $this->travel(29)->days();
        $this->withToken($token)->getJson('/api/v1/me')->assertOk();

        $this->app['auth']->forgetGuards();
        $this->travel(2)->days();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    });
});

describe('request limits', function () {
    it('returns 429 on the 11th coupon check without blocking checkout', function () {
        $user = User::factory()->customer()->create();
        $this->actingAs($user, 'sanctum');

        foreach (range(1, 10) as $attempt) {
            $this->postJson('/api/v1/coupons/check', ['code' => "TEBAK{$attempt}"])->assertUnprocessable();
        }

        $this->postJson('/api/v1/coupons/check', ['code' => 'TEBAK11'])->assertTooManyRequests();
        $this->postJson('/api/v1/checkout')->assertUnprocessable();
    });

    it('returns 429 on the 7th attempt from one address', function (string $path) {
        foreach (range(1, 6) as $attempt) {
            $this->postJson("/api/v1/{$path}")->assertUnprocessable();
        }

        $this->postJson("/api/v1/{$path}")->assertTooManyRequests();
    })->with(['register', 'reset-password']);

    it('returns 429 on the 11th request to an order action', function (string $path) {
        $this->actingAs(User::factory()->customer()->create(), 'sanctum');

        foreach (range(1, 10) as $attempt) {
            expect($this->postJson("/api/v1/{$path}")->status())->not->toBe(429);
        }

        $this->postJson("/api/v1/{$path}")->assertTooManyRequests();
    })->with(['checkout', 'orders/999/payment']);
});

it('gives the same answer to a password reset request for known and unknown emails', function () {
    Notification::fake();
    $user = User::factory()->customer()->create();

    $known = $this->postJson('/api/v1/forgot-password', ['email' => $user->email])->assertOk();
    $unknown = $this->postJson('/api/v1/forgot-password', ['email' => 'tidak-ada@example.com'])->assertOk();
    $repeated = $this->postJson('/api/v1/forgot-password', ['email' => $user->email])->assertOk();

    expect($unknown->json())->toBe($known->json())
        ->and($repeated->json())->toBe($known->json());
    Notification::assertSentToTimes($user, ResetPassword::class, 1);
});

it('gives the same answer on the admin panel reset form for known and unknown emails', function () {
    Notification::fake();
    $user = User::factory()->admin()->create();

    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();
    $known = session('status');
    $this->post(route('password.email'), ['email' => 'tidak-ada@example.com'])->assertSessionHasNoErrors();

    expect(session('status'))->toBe($known)->not->toBeNull();
});

describe('catalog input', function () {
    it('accepts malformed filters without a server error', function (string $query) {
        Product::factory()->create();

        $this->getJson("/api/v1/products?{$query}")->assertOk()->assertJsonCount(1, 'data');
    })->with([
        'negative page size' => 'per_page=-1',
        'zero page size' => 'per_page=0',
        'text page size' => 'per_page=banyak',
        'list search' => 'search[]=a',
        'list category' => 'category[]=a',
        'list price' => 'min_price[]=1',
        'list page' => 'page[]=2',
        'list sort' => 'sort[]=price_asc',
    ]);

    it('never returns more than 48 products per page', function () {
        $this->getJson('/api/v1/products?per_page=500')->assertOk()->assertJsonPath('meta.per_page', 48);
    });

    it('treats wildcard characters in a search as plain text', function (string $search, array $names) {
        Product::factory()->create(['name' => 'Kaos Katun 100% Asli', 'sku' => 'AAA-1']);
        Product::factory()->create(['name' => 'Kaos Katun 1000 Benang', 'sku' => 'AAA-2']);
        Product::factory()->create(['name' => 'Kabel_Data', 'sku' => 'BBB-1']);

        $found = $this->getJson('/api/v1/products?'.http_build_query(['search' => $search]))
            ->assertOk()
            ->json('data.*.name');

        expect($found)->toEqualCanonicalizing($names);
    })->with([
        'percent' => ['100%', ['Kaos Katun 100% Asli']],
        'underscore' => ['l_d', ['Kabel_Data']],
        'escape character' => ['100!', []],
        'plain word' => ['kaos', ['Kaos Katun 100% Asli', 'Kaos Katun 1000 Benang']],
    ]);
});
