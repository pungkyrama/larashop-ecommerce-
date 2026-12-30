<?php

use App\Enums\StockReason;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->staff = User::whereRelation('role', 'slug', Role::STAFF)->first();
    $this->product = Product::factory()->create(['name' => 'Kabel Uji', 'stock' => 10, 'is_active' => true]);
});

function correctStock(Product $product, array $data = [])
{
    return test()->actingAs(test()->staff)
        ->from(route('admin.inventory.show', $product))
        ->post(route('admin.inventory.store', $product), [
            'mode' => 'add', 'amount' => 5, 'reason' => 'restock', 'seen_stock' => $product->stock, ...$data,
        ]);
}

it('changes stock and records who did it, why, and what is left', function (string $mode, int $amount, string $reason, int $change, int $after) {
    correctStock($this->product, ['mode' => $mode, 'amount' => $amount, 'reason' => $reason, 'note' => 'Catatan uji'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.inventory.show', $this->product));

    expect($this->product->refresh()->stock)->toBe($after);
    expect($this->product->stockMovements()->sole())
        ->change->toBe($change)
        ->stock_after->toBe($after)
        ->user_id->toBe($this->staff->id)
        ->reason->toBe(StockReason::from($reason))
        ->note->toBe('Catatan uji');

    $this->get(route('admin.inventory.show', $this->product))
        ->assertSee(StockReason::from($reason)->label())
        ->assertSee($this->staff->name);
})->with([
    'add' => ['add', 5, 'restock', 5, 15],
    'subtract' => ['subtract', 4, 'damaged', -4, 6],
    'count' => ['set', 7, 'count', -3, 7],
    'count to zero' => ['set', 0, 'count', -10, 0],
]);

it('refuses to go below zero', function () {
    correctStock($this->product, ['mode' => 'subtract', 'amount' => 11, 'reason' => 'lost'])->assertSessionHasErrors('amount');

    expect($this->product->refresh()->stock)->toBe(10);
    expect(StockMovement::count())->toBe(0);
});

it('refuses a recount when stock changed after the page was opened', function () {
    $this->product->decrement('stock', 3);

    correctStock($this->product, ['mode' => 'set', 'amount' => 12, 'reason' => 'count', 'seen_stock' => 10])
        ->assertSessionHasErrors(['amount' => 'Stok baru saja berubah dari 10 menjadi 7. Periksa lagi sebelum menyimpan.']);
    expect($this->product->refresh()->stock)->toBe(7);

    // Menambah tetap benar, karena tidak menimpa stok.
    correctStock($this->product, ['seen_stock' => 10])->assertSessionHasNoErrors();
    expect($this->product->refresh()->stock)->toBe(12);
});

it('validates the form', function (array $data, string $field) {
    correctStock($this->product, $data)->assertSessionHasErrors($field);
    expect($this->product->refresh()->stock)->toBe(10);
})->with([
    'unknown mode' => [['mode' => 'multiply'], 'mode'],
    'zero' => [['amount' => 0], 'amount'],
    'negative' => [['amount' => -5], 'amount'],
    'system reason' => [['reason' => 'sale'], 'reason'],
    'other without note' => [['reason' => 'other'], 'note'],
]);

it('separates empty stock from low stock', function () {
    Product::query()->update(['stock' => 50]);
    ProductVariant::query()->update(['stock' => 50]);
    $empty = Product::factory()->create(['name' => 'Barang Habis', 'stock' => 0]);
    $low = Product::factory()->create(['name' => 'Barang Menipis', 'stock' => 5]);
    $safe = Product::factory()->create(['name' => 'Barang Aman', 'stock' => 6]);

    $this->actingAs($this->staff);

    foreach (['out' => $empty, 'low' => $low] as $state => $product) {
        $response = $this->get(route('admin.inventory.index', ['stock' => $state]))->assertOk();
        expect($response->viewData('items')->pluck('id')->all())->toBe([$product->id]);
        expect($response->viewData('counts')[$state])->toBe(1);
    }
    expect($this->get(route('admin.inventory.index', ['stock' => 'safe', 'search' => 'Barang']))->viewData('items')->pluck('id')->all())->toBe([$safe->id]);
});

it('counts only paid orders as sold', function () {
    $customer = User::whereRelation('role', 'slug', Role::CUSTOMER)->first();
    placeOrder($customer, $this->product, 2);
    $paid = placeOrder($customer, $this->product, 3);
    $paid->update(['paid_at' => now(), 'status' => 'paid']);

    $items = $this->actingAs($this->staff)->get(route('admin.inventory.index', ['search' => 'Kabel Uji']))->viewData('items');

    expect((int) $items->sole()->sold_quantity)->toBe(3);
});

describe('product form', function () {
    beforeEach(function () {
        $this->form = [
            'name' => $this->product->name, 'sku' => $this->product->sku, 'category_id' => $this->product->category_id,
            'price' => 123000, 'weight' => 100, 'is_active' => '1', 'is_featured' => '0',
        ];
    });

    it('records the initial stock of a new product', function () {
        $this->actingAs($this->staff)
            ->post(route('admin.products.store'), [...$this->form, 'name' => 'Produk Baru', 'sku' => 'BARU-1', 'stock' => 8, 'category_id' => Category::first()->id])
            ->assertSessionHasNoErrors();

        expect(Product::where('sku', 'BARU-1')->sole()->stockMovements()->sole())
            ->reason->toBe(StockReason::Initial)
            ->change->toBe(8)
            ->stock_after->toBe(8);
    });

    it('does not overwrite stock that was sold while the form was open', function () {
        $version = $this->product->formVersion();
        $this->product->decrement('stock', 4);

        $this->actingAs($this->staff)
            ->put(route('admin.products.update', $this->product), [...$this->form, 'stock' => 10, 'version' => $version])
            ->assertSessionHasNoErrors();

        expect($this->product->refresh())->price->toBe(123000)->stock->toBe(6);
    });

    it('warns before overwriting a change from another officer', function () {
        $version = $this->product->formVersion();
        $this->product->update(['price' => 99000]);

        $this->actingAs($this->staff)
            ->from(route('admin.products.edit', $this->product))
            ->followingRedirects()
            ->put(route('admin.products.update', $this->product), [...$this->form, 'version' => $version])
            ->assertSee('baru saja diubah petugas lain')
            ->assertSee('Harga: Rp 99.000');
        expect($this->product->refresh()->price)->toBe(99000);

        // Setelah melihat perbedaannya, petugas boleh menyimpan.
        $this->put(route('admin.products.update', $this->product), [...$this->form, 'version' => $this->product->formVersion()])
            ->assertSessionHasNoErrors();
        expect($this->product->refresh()->price)->toBe(123000);
    });
});
