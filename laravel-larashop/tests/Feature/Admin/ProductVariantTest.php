<?php

use App\Enums\StockReason;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->staff = User::factory()->staff()->create();
    $this->product = Product::factory()->create(['name' => 'Kaus Uji', 'sku' => 'KAUS', 'price' => 90000, 'stock' => 10, 'weight' => 200]);
    $this->actingAs($this->staff);
});

function variantRows(array $stocks, array $overrides = []): array
{
    return [
        'names' => ['Ukuran'],
        'variants' => collect($stocks)->map(fn (int $stock, string $size) => [
            'values' => [$size], 'sku' => "KAUS-{$size}", 'price' => 90000, 'weight' => 200, 'stock' => $stock, ...$overrides,
        ])->values()->all(),
    ];
}

function saveVariants(array $data)
{
    return test()->from(route('admin.products.variants.index', test()->product))->post(route('admin.products.variants.store', test()->product), $data);
}

function editRow(ProductVariant $variant, array $changes = []): array
{
    return [$variant->id => ['sku' => $variant->sku, 'price' => $variant->price, 'weight' => $variant->weight, 'is_active' => '1', ...$changes]];
}

it('is closed to customers', function () {
    $this->actingAs(User::factory()->customer()->create())
        ->get(route('admin.products.variants.index', $this->product))
        ->assertForbidden();
});

it('prepares a row for every combination', function () {
    $this->get(route('admin.products.variants.index', [$this->product, 'names' => ['Ukuran', 'Warna'], 'values' => ['S, m , M,', 'Putih, Biru Muda']]))
        ->assertOk()
        ->assertSeeInOrder(['Ukuran S, Warna Putih', 'Ukuran S, Warna Biru Muda', 'Ukuran m, Warna Putih', 'Ukuran m, Warna Biru Muda'])
        ->assertSee('KAUS-S-BIRU-MUDA')
        ->assertDontSee('Ukuran M,');
});

it('explains what is wrong with the typed options', function (array $names, array $values, string $message) {
    $this->get(route('admin.products.variants.index', [$this->product, 'names' => $names, 'values' => $values]))
        ->assertOk()
        ->assertSee($message)
        ->assertViewHas('combinations', null);
})->with([
    'nothing typed' => [['', ''], ['', ''], 'Tulis nama pilihan dan isinya'],
    'name without values' => [['Ukuran', ''], [' , ', ''], 'Tulis isi untuk setiap pilihan'],
    'values without name' => [['Ukuran', ''], ['S', 'Putih'], 'Tulis nama untuk setiap pilihan yang diisi'],
    'same name twice' => [['Warna', 'Warna'], ['Putih', 'Hitam'], 'Nama kedua pilihan harus berbeda'],
    'same name in other letters' => [['Warna', 'warna'], ['Putih', 'Hitam'], 'Nama kedua pilihan harus berbeda'],
    'too many' => [['Ukuran', 'Warna'], [implode(',', range(1, 11)), 'a,b,c,d,e,f'], 'Paling banyak 60 varian'],
    'long value' => [['Ukuran', ''], [str_repeat('x', 41), ''], 'paling panjang 40 huruf'],
]);

it('divides the existing stock over the first variants', function () {
    saveVariants(variantRows(['S' => 7, 'M' => 3]))->assertSessionHasNoErrors()->assertRedirect(route('admin.products.variants.index', $this->product));

    expect($this->product->refresh())->stock->toBe(10)->max_price->toBe(90000);
    expect($this->product->variants->pluck('stock', 'label')->all())->toBe(['Ukuran S' => 7, 'Ukuran M' => 3]);
    expect($this->product->stockMovements()->orderBy('id')->get()->map->only(['variant_name', 'change', 'stock_after', 'user_id'])->all())->toBe([
        ['variant_name' => 'Ukuran S', 'change' => 7, 'stock_after' => 7, 'user_id' => $this->staff->id],
        ['variant_name' => 'Ukuran M', 'change' => 3, 'stock_after' => 3, 'user_id' => $this->staff->id],
    ]);
});

it('refuses variants whose stock does not add up to the product stock', function () {
    saveVariants(variantRows(['S' => 10, 'M' => 10]))->assertSessionHasErrors('stock');

    expect(ProductVariant::count())->toBe(0)->and($this->product->refresh())->stock->toBe(10)->hasVariants()->toBeFalse();
});

it('adds a variant later with its own starting stock', function () {
    saveVariants(variantRows(['S' => 10]));
    saveVariants(variantRows(['L' => 4], ['price' => 95000]))->assertSessionHasNoErrors();

    expect($this->product->refresh())->stock->toBe(14)->price->toBe(90000)->max_price->toBe(95000);
    expect($this->product->stockMovements()->latest('id')->first())->change->toBe(4)->reason->toBe(StockReason::Initial);

    $this->get(route('admin.products.variants.index', [$this->product, 'values' => ['S, L']]))->assertSee('Semua kombinasi itu sudah ada.');
});

it('refuses repeated combinations, other option names and taken skus', function (Closure $data, string $field) {
    Product::factory()->create(['sku' => 'DIPAKAI']);
    saveVariants(variantRows(['S' => 10]));

    saveVariants($data())->assertSessionHasErrors($field);
    expect(ProductVariant::count())->toBe(1);
})->with([
    'existing combination' => [fn () => variantRows(['s' => 1], ['sku' => 'BARU']), 'names'],
    'other option name' => [fn () => [...variantRows(['XL' => 1]), 'names' => ['Warna']], 'names'],
    'sku of another product' => [fn () => variantRows(['XL' => 1], ['sku' => 'DIPAKAI']), 'variants.0.sku'],
    'sku of another variant' => [fn () => variantRows(['XL' => 1], ['sku' => 'KAUS-S']), 'variants.0.sku'],
    'negative stock' => [fn () => variantRows(['XL' => -1]), 'variants.0.stock'],
    'values and names do not match' => [fn () => [...variantRows(['XL' => 1]), 'names' => ['Ukuran', 'Warna']], 'variants.0.values'],
]);

describe('editing', function () {
    beforeEach(function () {
        saveVariants(variantRows(['S' => 7, 'M' => 3]));
        [$this->small, $this->medium] = $this->product->variants()->get()->all();
        $this->update = fn (array $rows, array $data = []) => $this->from(route('admin.products.variants.index', $this->product))
            ->put(route('admin.products.variants.update', $this->product), ['variants' => $rows, ...$data]);
    });

    it('changes price, photo and status, and ignores stock', function () {
        $image = ProductImage::create(['product_id' => $this->product->id, 'path' => 'products/gallery/a.jpg', 'sort_order' => 1]);

        ($this->update)(editRow($this->small, ['price' => 80000, 'product_image_id' => $image->id, 'stock' => 999]) + editRow($this->medium, ['is_active' => '0']))
            ->assertSessionHasNoErrors();

        expect($this->small->refresh())->price->toBe(80000)->stock->toBe(7)->product_image_id->toBe($image->id);
        expect($this->product->refresh())->price->toBe(80000)->max_price->toBe(80000)->stock->toBe(7);
        $this->getJson("/api/v1/products/{$this->product->slug}")->assertJsonCount(1, 'data.variants')->assertJsonPath('data.variants.0.image_url', $image->url);
    });

    it('refuses a photo of another product and a sku that is still in use', function () {
        $image = ProductImage::create(['product_id' => Product::factory()->create()->id, 'path' => 'a.jpg', 'sort_order' => 1]);

        ($this->update)(editRow($this->small, ['product_image_id' => $image->id, 'sku' => $this->medium->sku]))
            ->assertSessionHasErrors(["variants.{$this->small->id}.product_image_id", "variants.{$this->small->id}.sku"]);
    });

    it('does not overwrite changes made by someone else', function () {
        $version = $this->get(route('admin.products.variants.index', $this->product))->viewData('version');
        $this->small->update(['price' => 70000]);

        ($this->update)(editRow($this->small, ['price' => 99000]), ['version' => $version])->assertSessionHasErrors('version');
        expect($this->small->refresh()->price)->toBe(70000);
    });

    it('deletes a variant only when its stock is empty', function () {
        $url = route('admin.products.variants.destroy', [$this->product, $this->medium]);

        $this->delete($url)->assertSessionHasErrors('variant');
        expect($this->medium->exists())->toBeTrue();

        $this->post(route('admin.inventory.store', $this->product), ['variant_id' => $this->medium->id, 'mode' => 'set', 'amount' => 0, 'reason' => 'count', 'seen_stock' => 3])
            ->assertSessionHasNoErrors();
        $this->delete($url)->assertSessionHasNoErrors();

        expect($this->product->variants()->pluck('id')->all())->toBe([$this->small->id]);
        expect($this->product->stockMovements()->where('variant_name', 'Ukuran M')->count())->toBe(2);
    });

    it('does not delete a variant through another product', function () {
        $this->delete(route('admin.products.variants.destroy', [Product::factory()->create(), $this->medium]))->assertNotFound();
    });

    it('keeps the variant prices when the product form is saved', function () {
        $this->get(route('admin.products.edit', $this->product))->assertDontSee('name="price"', false)->assertSee('Ubah varian');

        $this->put(route('admin.products.update', $this->product), [
            'name' => 'Kaus Baru', 'sku' => 'KAUS', 'category_id' => $this->product->category_id, 'weight' => 200, 'price' => 1, 'is_active' => '1', 'is_featured' => '0',
        ])->assertSessionHasNoErrors();

        expect($this->product->refresh())->name->toBe('Kaus Baru')->price->toBe(90000);
    });
});

describe('stock', function () {
    beforeEach(function () {
        saveVariants(variantRows(['S' => 10, 'M' => 0]));
        [$this->small, $this->medium] = $this->product->variants()->get()->all();
    });

    it('lists every variant on its own row', function () {
        $items = $this->get(route('admin.inventory.index', ['search' => 'Kaus Uji']))->assertOk()->assertSee('KAUS-M')->viewData('items');
        expect($items->pluck('stock_left', 'variant_id')->all())->toBe([$this->medium->id => 0, $this->small->id => 10]);

        // Produk masih punya stok, tetapi ukuran M sudah habis.
        $empty = $this->get(route('admin.inventory.index', ['stock' => 'out', 'status' => 'active']));
        expect($empty->viewData('items')->pluck('variant_id')->all())->toBe([$this->medium->id]);
        expect($empty->viewData('counts'))->toBe(['all' => 2, 'out' => 1, 'low' => 0, 'safe' => 1]);
        expect($this->get(route('admin.dashboard'))->viewData('stock'))->toBe(['out' => 1, 'low' => 0]);

        // Varian nonaktif tidak dijual, jadi tidak ikut diperingatkan.
        $this->medium->update(['is_active' => false]);
        expect($this->get(route('admin.dashboard'))->viewData('stock')['out'])->toBe(0);
        expect($this->get(route('admin.inventory.index', ['status' => 'draft']))->viewData('items')->pluck('variant_id')->all())->toBe([$this->medium->id]);
    });

    it('corrects the stock of one variant and updates the product total', function () {
        $this->get(route('admin.inventory.show', $this->product))->assertOk()->assertSee('Pilih Varian')->assertDontSee('name="amount"', false);

        $this->post(route('admin.inventory.store', $this->product), ['variant_id' => $this->medium->id, 'mode' => 'add', 'amount' => 5, 'reason' => 'restock', 'seen_stock' => 0])
            ->assertRedirect(route('admin.inventory.show', [$this->product, 'variant' => $this->medium]))
            ->assertSessionHas('success', 'Stok Kaus Uji (Ukuran M) sekarang 5.');

        expect($this->medium->refresh()->stock)->toBe(5)->and($this->product->refresh()->stock)->toBe(15);
        $this->get(route('admin.inventory.show', [$this->product, 'variant' => $this->medium]))->assertSee('name="amount"', false)->assertSee('Barang masuk');
    });

    it('refuses to change the total of a product with variants', function () {
        $this->post(route('admin.inventory.store', $this->product), ['mode' => 'add', 'amount' => 5, 'reason' => 'restock', 'seen_stock' => 10])->assertSessionHasErrors('amount');

        expect($this->product->refresh()->stock)->toBe(10);
    });

    it('does not open a variant of another product', function () {
        $other = ProductVariant::factory()->create();

        $this->get(route('admin.inventory.show', [$this->product, 'variant' => $other]))->assertNotFound();
        $this->post(route('admin.inventory.store', $this->product), ['variant_id' => $other->id, 'mode' => 'add', 'amount' => 5, 'reason' => 'restock', 'seen_stock' => 0])->assertNotFound();
    });
});
