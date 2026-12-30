<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Storage::fake('public');
});

test('admin can view products list with search and filter', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $category = Category::first();

    $this->actingAs($admin)
        ->get(route('admin.products.index', ['search' => 'Kaos', 'category' => $category->slug, 'stock' => 'low']))
        ->assertOk()
        ->assertSee('Produk')
        ->assertSee('Semua Kategori');
});

test('admin can create product with thumbnail, gallery images, and tags', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $category = Category::first();
    $tags = Tag::take(2)->get();

    $thumbnail = UploadedFile::fake()->image('thumb.jpg', 600, 600);
    $gallery1 = UploadedFile::fake()->image('gal1.jpg', 600, 600);
    $gallery2 = UploadedFile::fake()->image('gal2.jpg', 600, 600);
    $gallery3 = UploadedFile::fake()->image('gal3.jpg', 600, 600);

    $this->actingAs($admin)
        ->post(route('admin.products.store'), [
            'name' => 'Produk Tes Baru',
            'sku' => 'TES-PROD-001',
            'category_id' => $category->id,
            'price' => 150000,
            'stock' => 15,
            'weight' => 250,
            'description' => 'Deskripsi produk tes',
            'thumbnail' => $thumbnail,
            'images' => [$gallery1, $gallery2, $gallery3],
            'tags' => $tags->pluck('id')->all(),
            'is_active' => '1',
            'is_featured' => '1',
        ])
        ->assertRedirect(route('admin.products.index'))
        ->assertSessionHas('success');

    $product = Product::where('sku', 'TES-PROD-001')->first();
    expect($product)->not->toBeNull();
    expect($product->tags)->toHaveCount(2);
    expect($product->images)->toHaveCount(3);
    Storage::disk('public')->assertExists($product->thumbnail);

    foreach ($product->images as $img) {
        Storage::disk('public')->assertExists($img->path);
    }
});

test('admin can edit product, delete gallery image, upload new one and remove tags', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $category = Category::first();
    $tags = Tag::take(2)->get();

    $product = Product::create([
        'name' => 'Produk Untuk Diedit',
        'sku' => 'TES-EDIT-001',
        'category_id' => $category->id,
        'price' => 100000,
        'stock' => 10,
        'weight' => 200,
    ]);
    $product->tags()->sync($tags->pluck('id')->all());

    $img1 = $product->images()->create(['path' => 'products/gallery/img1.jpg', 'sort_order' => 1]);
    $img2 = $product->images()->create(['path' => 'products/gallery/img2.jpg', 'sort_order' => 2]);
    Storage::disk('public')->put('products/gallery/img1.jpg', 'dummy');
    Storage::disk('public')->put('products/gallery/img2.jpg', 'dummy');

    $newGallery = UploadedFile::fake()->image('newgal.jpg', 600, 600);

    $this->actingAs($admin)
        ->put(route('admin.products.update', $product), [
            'name' => 'Produk Diedit Selesai',
            'sku' => 'TES-EDIT-001',
            'category_id' => $category->id,
            'price' => 120000,
            'stock' => 8,
            'weight' => 200,
            'delete_images' => [$img1->id],
            'images' => [$newGallery],
            'tags' => [],
            'is_active' => '1',
            'is_featured' => '0',
        ])
        ->assertRedirect(route('admin.products.index'))
        ->assertSessionHas('success');

    $product->refresh();
    expect($product->name)->toBe('Produk Diedit Selesai');
    expect($product->tags)->toHaveCount(0);

    $this->assertDatabaseMissing('product_images', ['id' => $img1->id]);
    Storage::disk('public')->assertMissing('products/gallery/img1.jpg');

    expect($product->images)->toHaveCount(2);
});

test('staff can view and edit products but cannot delete products', function () {
    $staff = User::whereRelation('role', 'slug', Role::STAFF)->first();
    $product = Product::first();

    $this->actingAs($staff)
        ->get(route('admin.products.index'))
        ->assertOk()
        ->assertDontSee('action="'.route('admin.products.destroy', $product).'"', false);

    $this->actingAs($staff)
        ->get(route('admin.products.edit', $product))
        ->assertOk();

    $this->actingAs($staff)
        ->delete(route('admin.products.destroy', $product))
        ->assertForbidden();

    $this->assertDatabaseHas('products', ['id' => $product->id]);
});

test('spare part motor and spare part mobil catalogs are seeded correctly', function () {
    $motorCategory = Category::where('name', 'Spare Part Motor')->first();
    $mobilCategory = Category::where('name', 'Spare Part Mobil')->first();

    expect($motorCategory)->not->toBeNull();
    expect($mobilCategory)->not->toBeNull();
    expect($motorCategory->slug)->toBe('spare-part-motor');
    expect($mobilCategory->slug)->toBe('spare-part-mobil');

    expect($motorCategory->products()->count())->toBe(8);
    expect($mobilCategory->products()->count())->toBe(8);

    $motorProduct = $motorCategory->products()->first();
    expect($motorProduct->brand)->not->toBeNull();
    expect($motorProduct->tags()->count())->toBeGreaterThan(0);

    $mobilProduct = $mobilCategory->products()->first();
    expect($mobilProduct->brand)->not->toBeNull();
    expect($mobilProduct->tags()->count())->toBeGreaterThan(0);
});

test('admin can filter products by spare part motor and mobil categories', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();

    $this->actingAs($admin)
        ->get(route('admin.products.index', ['category' => 'spare-part-motor']))
        ->assertOk()
        ->assertSee('Spare Part Motor')
        ->assertSee('Busi Iridium Motor');

    $this->actingAs($admin)
        ->get(route('admin.products.index', ['category' => 'spare-part-mobil']))
        ->assertOk()
        ->assertSee('Spare Part Mobil')
        ->assertSee('Filter Oli Mobil');
});

test('seeded products match the product list and each has its own photo', function () {
    $rows = CatalogSeeder::rows();

    expect($rows)->toHaveCount(75);
    expect(Product::count())->toBe(75);
    expect(CatalogSeeder::missingAssets())->toBe([]);

    foreach ($rows as $row) {
        $product = Product::where('sku', $row['sku'])->first();

        expect($product?->slug)->toBe($row['slug']);
        expect($product->thumbnail)->toBe("products/{$row['slug']}.webp");
    }

    $hashes = array_map(fn (string $path) => md5_file(database_path("seeders/assets/{$path}")), CatalogSeeder::assetPaths());
    expect(array_unique($hashes))->toHaveCount(87);
});

test('sample photos are copied to the public disk', function () {
    Storage::fake('public');

    CatalogSeeder::copyAssets();

    Storage::disk('public')->assertExists(CatalogSeeder::assetPaths());
});

test('missing images fall back to a local file', function () {
    $product = Product::factory()->create(['thumbnail' => null]);

    expect($product->thumbnail_url)->toBe(config('app.url').'/images/tanpa-gambar.svg');
    expect($product->category->image_url)->toBe(config('app.url').'/images/tanpa-gambar.svg');
    expect($product->brand->logo_url)->toBe(config('app.url').'/images/tanpa-gambar.svg');
    expect(public_path('images/tanpa-gambar.svg'))->toBeFile();
});
