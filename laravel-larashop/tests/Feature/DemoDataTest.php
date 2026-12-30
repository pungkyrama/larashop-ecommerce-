<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturn;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\ReviewPhoto;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\UserSeeder;
use Database\Seeders\VariantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
    $this->seed();
});

test('sample orders are consistent', function () {
    $paid = [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed];

    Order::with(['items.product', 'items.variant', 'payment', 'shipment', 'histories'])->get()->each(function (Order $order) use ($paid) {
        $isPaid = in_array($order->status, $paid, true);

        $order->items->each(fn (OrderItem $item) => expect($item->variant?->options)->toBe($item->variant_options)->and($item->variant_id !== null)->toBe($item->product->hasVariants()));

        expect($order->subtotal)->toBe((int) $order->items->sum('subtotal'));
        expect($order->total)->toBe($order->subtotal + $order->shipping_cost - $order->discount);
        expect($order->payment->amount)->toBe($order->total);
        expect($order->payment->status === 'verified')->toBe($isPaid);
        expect($order->paid_at !== null)->toBe($isPaid);
        expect($order->shipment->shipped_at !== null)->toBe(in_array($order->status, [OrderStatus::Shipped, OrderStatus::Completed], true));
        expect($order->histories->first()->status)->toBe($order->status);

        $times = $order->histories->reverse()->pluck('created_at')->map->getTimestamp()->values();
        expect($times->all())->toBe($times->sort()->values()->all());
        expect($times->last())->toBeLessThanOrEqual(now()->getTimestamp());
    });
});

test('there is a consistent sample return for every state', function () {
    $returns = OrderReturn::with(['items.orderItem', 'order.shipment'])->get();

    expect($returns->pluck('status')->map->value->sort()->values()->all())->toBe(['approved', 'received', 'refunded', 'rejected', 'requested']);
    $returns->each(function (OrderReturn $return) {
        expect($return->refund_amount)->toBe($return->shipping_refund + (int) $return->items->sum('refund_amount'));
        expect($return->created_at->between($return->order->shipment->delivered_at, $return->order->returnDeadline()))->toBeTrue();
        expect($return->created_at->isFuture())->toBeFalse();
    });
});

test('sample variants divide the product stock without changing it', function () {
    $rows = collect(CatalogSeeder::rows())->keyBy('sku');
    $products = Product::with('variants')->get();

    expect((int) $products->sum('stock'))->toBe((int) $rows->sum('stok'));
    expect($products->filter->hasVariants()->pluck('sku')->sort()->values()->all())
        ->toBe($rows->where('calon_varian', '!=', '')->keys()->sort()->values()->all());

    $products->filter->hasVariants()->each(function (Product $product) use ($rows) {
        expect($product->variants)->toHaveCount(array_product(array_map(count(...), VariantSeeder::choices($rows[$product->sku]['calon_varian']))));
        expect((int) $product->variants->sum('stock'))->toBe($product->stock);
    });

    // Menjalankannya lagi di data yang sudah ada tidak mengubah apa pun.
    $before = ProductVariant::orderBy('id')->get()->toArray();
    $this->seed(VariantSeeder::class);
    expect(ProductVariant::orderBy('id')->get()->toArray())->toBe($before);
});

test('demo refresh replaces the data, keeps the login accounts and gives the same result twice', function () {
    $admin = User::where('email', 'admin@larashop.test')->first();
    $admin->update(['password' => 'rahasia-baru', 'avatar' => 'avatars/admin.png']);
    Storage::disk('public')->put('avatars/admin.png', 'avatar');
    Storage::disk('public')->put('products/lama.jpg', 'foto lama');
    Product::factory()->create(['name' => 'Produk Lama']);
    User::factory()->customer()->create(['email' => 'orang@luar.test']);

    $counts = [];
    foreach ([1, 2] as $run) {
        $this->artisan('demo:refresh', ['--force' => true])->assertSuccessful();
        $counts[] = collect(['users', 'products', 'product_variants', 'categories', 'brands', 'tags', 'orders', 'coupons', 'banners', 'couriers', 'profiles', 'notifications'])
            ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])->all();
    }

    expect($counts[0])->toBe($counts[1]);
    expect($counts[0]['products'])->toBe(75);
    // Ulasan contoh dibuat acak, jadi jumlah foto mengikuti ulasan yang memenuhi syarat, paling banyak 8.
    expect(ReviewPhoto::count())->toBe(min(8, Review::approved()->where('rating', '>=', 4)->whereRelation('product', 'is_active', true)->count()));
    expect(Product::where('name', 'Produk Lama')->exists())->toBeFalse();
    expect(User::where('email', 'orang@luar.test')->exists())->toBeFalse();
    expect(User::whereIn('email', array_keys(UserSeeder::LOGIN_ACCOUNTS))->count())->toBe(3);
    expect(Hash::check('rahasia-baru', $admin->refresh()->password))->toBeTrue();
    Storage::disk('public')->assertExists('avatars/admin.png');
    Storage::disk('public')->assertMissing('products/lama.jpg');
});

test('demo refresh does nothing when it is declined', function () {
    $before = Order::pluck('invoice_number')->all();

    $this->artisan('demo:refresh')
        ->expectsConfirmation('Hapus semua data di atas dan isi dengan data contoh?', 'no')
        ->assertFailed();

    expect(Order::pluck('invoice_number')->all())->toBe($before);
});

test('demo refresh refuses to run in production', function () {
    $this->app['env'] = 'production';

    $this->artisan('demo:refresh', ['--force' => true])->assertFailed();

    expect(Product::count())->toBe(75);
});
