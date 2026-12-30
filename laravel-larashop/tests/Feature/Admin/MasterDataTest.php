<?php

use App\Models\Category;
use App\Models\Courier;
use App\Models\Role;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Storage::fake('public');
});

test('admin can view category list', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();

    $this->actingAs($admin)
        ->get(route('admin.categories.index'))
        ->assertOk()
        ->assertSee('Kategori')
        ->assertSee('Tambah Kategori');
});

test('admin can create a category with image', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $file = UploadedFile::fake()->image('mainan.jpg');

    $this->actingAs($admin)
        ->post(route('admin.categories.store'), [
            'name' => 'Mainan Anak',
            'description' => 'Koleksi mainan anak',
            'image' => $file,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('categories', [
        'name' => 'Mainan Anak',
        'slug' => 'mainan-anak',
    ]);

    $category = Category::where('slug', 'mainan-anak')->first();
    Storage::disk('public')->assertExists($category->image);
});

test('cannot delete category with products', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $categoryWithProducts = Category::whereHas('products')->first();

    $this->actingAs($admin)
        ->delete(route('admin.categories.destroy', $categoryWithProducts))
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->assertDatabaseHas('categories', ['id' => $categoryWithProducts->id]);
});

test('admin can create a brand', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $logo = UploadedFile::fake()->image('brand.png');

    $this->actingAs($admin)
        ->post(route('admin.brands.store'), [
            'name' => 'Brand Baru',
            'description' => 'Deskripsi brand',
            'logo' => $logo,
        ])
        ->assertRedirect(route('admin.brands.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('brands', [
        'name' => 'Brand Baru',
        'slug' => 'brand-baru',
    ]);
});

test('admin can create and delete a tag', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();

    $this->actingAs($admin)
        ->post(route('admin.tags.store'), [
            'name' => 'Trending Baru',
        ])
        ->assertRedirect(route('admin.tags.index'));

    $tag = Tag::where('name', 'Trending Baru')->first();
    expect($tag)->not->toBeNull();

    $this->actingAs($admin)
        ->delete(route('admin.tags.destroy', $tag))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
});

test('admin can manage couriers', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();

    $this->actingAs($admin)
        ->post(route('admin.couriers.store'), [
            'name' => 'TIKI',
            'service' => 'Reguler',
            'code' => 'tiki-reg',
            'rates' => ['local' => ['cost' => '12000', 'estimate' => '2-3 hari'], 'java' => ['cost' => '', 'estimate' => '']],
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.couriers.index'));

    $courier = Courier::where('code', 'tiki-reg')->first();
    expect($courier)->not->toBeNull();

    $this->actingAs($admin)
        ->put(route('admin.couriers.update', $courier), [
            'name' => 'TIKI ONS',
            'service' => 'ONS',
            'code' => 'tiki-reg',
            'rates' => ['local' => ['cost' => '22000', 'estimate' => '1 hari'], 'java' => ['cost' => '30000', 'estimate' => '2 hari']],
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.couriers.index'));

    $this->assertDatabaseHas('couriers', [
        'id' => $courier->id,
        'name' => 'TIKI ONS',
    ]);
    expect($courier->rates)->toBe(['local' => ['cost' => 12000, 'estimate' => '2-3 hari']])
        ->and($courier->fresh()->rates)->toBe(['local' => ['cost' => 22000, 'estimate' => '1 hari'], 'java' => ['cost' => 30000, 'estimate' => '2 hari']]);
});

test('courier rates that cannot be charged are refused', function (array $rates, string $field) {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $payload = ['name' => 'TIKI', 'service' => 'Reguler', 'code' => 'tiki-reg', 'rates' => $rates, 'is_active' => '1'];

    $this->actingAs($admin)->post(route('admin.couriers.store'), $payload)->assertSessionHasErrors($field);

    expect(Courier::where('code', 'tiki-reg')->exists())->toBeFalse();
})->with([
    'no zone at all' => [['local' => ['cost' => '', 'estimate' => '']], 'rates'],
    'cost without estimate' => [['local' => ['cost' => '9000', 'estimate' => '']], 'rates.local.estimate'],
    'estimate without cost' => [['local' => ['cost' => '', 'estimate' => '1 hari']], 'rates.local.cost'],
    'negative cost' => [['local' => ['cost' => '-1', 'estimate' => '1 hari']], 'rates.local.cost'],
    'unknown zone' => [['bulan' => ['cost' => '9000', 'estimate' => '1 hari']], 'rates'],
]);

test('courier pages show the rate range and every zone', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $courier = Courier::where('code', 'jne-yes')->sole();

    $this->actingAs($admin)->get(route('admin.couriers.index'))->assertOk()->assertSee('Rp 20.000 – Rp 62.000')->assertSee('6 dari 7');
    $this->actingAs($admin)->get(route('admin.couriers.edit', $courier))->assertOk()
        ->assertSee('Dalam DKI Jakarta')->assertSee('name="rates[maluku_papua][cost]"', false)->assertSee('value="48000"', false);
});

test('coupon percentage value cannot exceed 100 and code is uppercase', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();

    $this->actingAs($admin)
        ->post(route('admin.coupons.store'), [
            'code' => 'diskon150',
            'type' => 'percent',
            'value' => 150,
            'min_purchase' => 10000,
        ])
        ->assertSessionHasErrors('value');

    $this->actingAs($admin)
        ->post(route('admin.coupons.store'), [
            'code' => 'diskon50',
            'type' => 'percent',
            'value' => 50,
            'min_purchase' => 10000,
        ])
        ->assertRedirect(route('admin.coupons.index'));

    $this->assertDatabaseHas('coupons', [
        'code' => 'DISKON50',
    ]);
});

test('admin can create a banner with image', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $bannerImage = UploadedFile::fake()->image('promo.jpg', 1600, 600);

    $this->actingAs($admin)
        ->post(route('admin.banners.store'), [
            'title' => 'Promo Spesial',
            'subtitle' => 'Diskon hingga 70%',
            'image' => $bannerImage,
            'sort_order' => 1,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.banners.index'));

    $this->assertDatabaseHas('banners', [
        'title' => 'Promo Spesial',
    ]);
});
