<?php

use App\Models\Banner;
use App\Models\Category;
use App\Models\Role;
use App\Models\StoreSetting;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Storage::fake('public');
    $this->travelTo('2026-12-30 10:00:00');

    $this->admin = User::factory()->admin()->create();
    $this->staff = User::factory()->create(['role_id' => Role::where('slug', Role::STAFF)->value('id')]);
    $this->actingAs($this->admin);
});

/**
 * @param  array<string, mixed>  $changes
 */
function bannerWith(array $changes = []): Banner
{
    return Banner::create(['title' => 'Promo', 'image' => 'banners/uji.webp', 'sort_order' => 1, 'is_active' => true, ...$changes]);
}

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function bannerForm(array $changes = []): array
{
    return ['title' => 'Promo Akhir Tahun', 'sort_order' => 1, 'is_active' => 1, 'image' => UploadedFile::fake()->image('promo.jpg', 40, 20), ...$changes];
}

/**
 * @return list<string>
 */
function categoryNamesInStore(): array
{
    return test()->getJson('/api/v1/categories')->assertOk()->json('data.*.name');
}

test('the store only shows banners inside their schedule', function (array $schedule, string $state, bool $isShown) {
    $banner = bannerWith($schedule);

    expect($banner->state)->toBe($state);
    $this->getJson('/api/v1/banners')->assertOk()->assertJsonCount($isShown ? 1 : 0, 'data');
})->with([
    'no schedule' => [[], 'live', true],
    'started' => [['starts_at' => '2026-12-30 10:00:00'], 'live', true],
    'not started' => [['starts_at' => '2026-12-30 10:01:00'], 'scheduled', false],
    'still running' => [['ends_at' => '2026-12-30 10:01:00'], 'live', true],
    'ended' => [['starts_at' => '2026-12-01 00:00:00', 'ends_at' => '2026-12-30 09:59:00'], 'ended', false],
    'switched off' => [['is_active' => false, 'starts_at' => '2026-12-01 00:00:00'], 'off', false],
]);

test('a scheduled banner appears and disappears without another edit', function () {
    bannerWith(['starts_at' => '2026-12-31 08:00:00', 'ends_at' => '2027-01-02 08:00:00']);

    $this->getJson('/api/v1/banners')->assertJsonCount(0, 'data');
    $this->travelTo('2026-12-31 08:00:00');
    $this->getJson('/api/v1/banners')->assertJsonCount(1, 'data');
    $this->travelTo('2027-01-02 08:00:01');
    $this->getJson('/api/v1/banners')->assertJsonCount(0, 'data');
});

test('an admin can save a banner schedule', function () {
    $this->post(route('admin.banners.store'), bannerForm(['starts_at' => '2026-12-31T08:00', 'ends_at' => '2027-01-02T08:00']))
        ->assertRedirect(route('admin.banners.index'));

    expect(Banner::sole()->starts_at->toDateTimeString())->toBe('2026-12-31 08:00:00')
        ->and(Banner::sole()->ends_at->toDateTimeString())->toBe('2027-01-02 08:00:00');
    $this->get(route('admin.banners.index'))->assertSee('Terjadwal')->assertSee('31 Des 2026, 08:00');
});

test('mistakes in a banner are reported before it is published', function (array $changes, string $field) {
    Category::factory()->create(['name' => 'Tutup', 'is_active' => false]);

    $this->post(route('admin.banners.store'), bannerForm($changes))->assertSessionHasErrors($field);
    expect(Banner::count())->toBe(0);
})->with([
    'ends before it starts' => [['starts_at' => '2026-12-31T08:00', 'ends_at' => '2026-12-31T07:00'], 'ends_at'],
    'script link' => [['link' => 'javascript:alert(1)'], 'link'],
    'other site without a scheme' => [['link' => '//contoh.test'], 'link'],
    'unknown category' => [['link' => '/products?category=tidak-ada'], 'link'],
    'inactive category' => [['link' => '/products?category=tutup'], 'link'],
    'unknown product' => [['link' => '/products/tidak-ada'], 'link'],
]);

test('a banner edited by another admin is not overwritten silently', function () {
    $banner = bannerWith();
    $version = $banner->formVersion();
    $banner->update(['title' => 'Dari admin lain']);
    $form = ['title' => 'Isian lama', 'sort_order' => 1, 'version' => $version];

    $this->put(route('admin.banners.update', $banner), $form)->assertSessionHasErrors('version');
    expect($banner->refresh()->title)->toBe('Dari admin lain');

    $this->put(route('admin.banners.update', $banner), [...$form, 'version' => $banner->formVersion()])->assertSessionHasNoErrors();
    expect($banner->refresh()->title)->toBe('Isian lama');
});

test('moving a category changes its place in the store', function () {
    [$first, $second, $third] = collect(['Aksesori', 'Buku', 'Cat'])->map(fn (string $name) => Category::factory()->create(['name' => $name]))->all();
    expect(categoryNamesInStore())->toBe(['Aksesori', 'Buku', 'Cat']);

    $this->patch(route('admin.categories.move', $third), ['direction' => 'up'])->assertRedirect()->assertSessionHasNoErrors();
    expect(categoryNamesInStore())->toBe(['Aksesori', 'Cat', 'Buku']);

    $this->patch(route('admin.categories.move', $first), ['direction' => 'down']);
    expect(categoryNamesInStore())->toBe(['Cat', 'Aksesori', 'Buku'])
        ->and($first->refresh()->slug)->toBe('aksesori');
});

test('moving past the end changes nothing', function () {
    [$first, $last] = collect(['Aksesori', 'Buku'])->map(fn (string $name) => Category::factory()->create(['name' => $name]))->all();

    $this->patch(route('admin.categories.move', $first), ['direction' => 'up'])->assertRedirect();
    $this->patch(route('admin.categories.move', $last), ['direction' => 'down'])->assertRedirect();

    expect(categoryNamesInStore())->toBe(['Aksesori', 'Buku']);
});

test('a new category is placed last', function () {
    Category::factory()->create(['name' => 'Zebra', 'sort_order' => 4]);

    $this->post(route('admin.categories.store'), ['name' => 'Alat Tulis', 'is_active' => 1])->assertSessionHasNoErrors();

    expect(categoryNamesInStore())->toBe(['Zebra', 'Alat Tulis']);
});

test('the store footer uses the saved text and hides empty contacts', function () {
    $this->getJson('/api/v1/footer')->assertOk()->assertJsonPath('data.about', 'Toko ini adalah proyek portofolio. Produk, harga, dan ulasannya hanya contoh.')->assertJsonPath('data.email', null);

    $this->get(route('admin.footer.edit'))->assertOk();
    $this->put(route('admin.footer.update'), ['about' => 'Toko contoh.', 'email' => 'halo@contoh.test', 'phone' => '0812 3456 7890', 'hours' => '', 'version' => StoreSetting::footerVersion()])
        ->assertSessionHasNoErrors();

    $this->getJson('/api/v1/footer')->assertExactJson(['data' => ['about' => 'Toko contoh.', 'email' => 'halo@contoh.test', 'phone' => '0812 3456 7890', 'hours' => null]]);
});

test('footer mistakes and stale footer forms are refused', function () {
    $version = StoreSetting::footerVersion();

    $this->put(route('admin.footer.update'), ['about' => '', 'email' => 'bukan email', 'phone' => 'abc', 'version' => $version])->assertSessionHasErrors(['about', 'email', 'phone']);

    StoreSetting::saveFooter(['about' => 'Dari admin lain', 'email' => null, 'phone' => null, 'hours' => null]);
    $this->put(route('admin.footer.update'), ['about' => 'Isian lama', 'version' => $version])->assertSessionHasErrors('version');

    expect(StoreSetting::footer()['about'])->toBe('Dari admin lain');
});

test('staff cannot change what the store shows', function () {
    $category = Category::factory()->create();
    $this->actingAs($this->staff);

    $this->get(route('admin.footer.edit'))->assertForbidden();
    $this->put(route('admin.footer.update'), ['about' => 'x', 'version' => 'x'])->assertForbidden();
    $this->patch(route('admin.categories.move', $category), ['direction' => 'up'])->assertForbidden();
    $this->get(route('admin.categories.index'))->assertOk()->assertDontSee('Naikkan');
});
