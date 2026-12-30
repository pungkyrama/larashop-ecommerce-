<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Queue::fake();
    $this->travelTo('2026-12-30 15:00:00');

    $this->admin = User::factory()->admin()->create();
    $this->staff = User::factory()->create(['role_id' => Role::where('slug', Role::STAFF)->value('id')]);
    $this->customer = User::factory()->customer()->create(['name' => 'Budi Santoso']);
    $this->product = Product::factory()->create(['name' => 'Kaus Uji', 'sku' => 'KAUS-1', 'price' => 100000, 'stock' => 100]);
    $this->actingAs($this->admin);
});

/**
 * @return list<list<string>> baris tanpa kepala
 */
function csvRows(TestResponse $response): array
{
    $content = $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8')->streamedContent();
    expect($content)->toStartWith("\xEF\xBB\xBF");

    return collect(explode("\r\n", trim(substr($content, 3))))->skip(1)->map(fn (string $line) => str_getcsv($line, ';', '"', ''))->values()->all();
}

function paidOrder(User $customer, Product $product, int $quantity, OrderStatus $status = OrderStatus::Paid): Order
{
    $order = placeOrder($customer, $product, $quantity);
    $order->update(['status' => $status, 'paid_at' => now()]);

    return $order;
}

test('the order report matches the filtered list', function () {
    $paid = paidOrder($this->customer, $this->product, 2);
    placeOrder($this->customer, $this->product);

    $all = csvRows($this->get(route('admin.orders.export')));
    $filtered = csvRows($this->get(route('admin.orders.export', ['status' => 'paid', 'search' => 'budi'])));

    expect($all)->toHaveCount(2)
        ->and($filtered)->toBe([[
            $paid->invoice_number, '2026-12-30 15:00', '2026-12-30 15:00', 'Sudah Dibayar', 'Budi Santoso', 'Transfer bank',
            '200000', '0', (string) $paid->shipping_cost, (string) $paid->total, '0',
        ]])
        ->and($this->get(route('admin.orders.index', ['status' => 'paid', 'search' => 'budi']))->viewData('total'))->toBe((int) $filtered[0][9]);
});

test('text that a spreadsheet would run as a formula is neutralised', function (string $name) {
    $this->customer->update(['name' => $name]);
    placeOrder($this->customer, $this->product);

    expect(csvRows($this->get(route('admin.orders.export')))[0][4])->toBe("'{$name}");
})->with(['=1+1', '+62812', '-2+3', '@SUM(A1)', ' =1+1', "\t=1"]);

test('names with separators and quotes stay in one column', function () {
    $this->customer->update(['name' => 'Budi; "Bos", Jr']);
    placeOrder($this->customer, $this->product);

    expect(csvRows($this->get(route('admin.orders.export')))[0][4])->toBe('Budi; "Bos", Jr');
});

test('the report leaves out contact details', function () {
    $order = placeOrder($this->customer, $this->product);
    $content = $this->get(route('admin.orders.export'))->streamedContent();

    expect($content)->not->toContain($this->customer->email)->not->toContain($order->phone)->not->toContain($order->shipping_address);
});

test('the product report lists every product sold in the chosen dates', function () {
    $products = Product::factory()->count(6)->create(['price' => 50000, 'stock' => 10]);
    $products->each(fn (Product $product) => paidOrder($this->customer, $product, 1));
    paidOrder($this->customer, $this->product, 3);
    placeOrder($this->customer, $this->product);
    paidOrder($this->customer, $this->product, 1, OrderStatus::Cancelled);

    $rows = csvRows($this->get(route('admin.dashboard.products.export', ['from' => '2026-12-30', 'to' => '2026-12-30'])));

    expect($rows)->toHaveCount(7)->and($rows[0])->toBe(['Kaus Uji', 'KAUS-1', '3', '300000']);
    expect(csvRows($this->get(route('admin.dashboard.products.export', ['from' => '2026-12-01', 'to' => '2026-12-02']))))->toBe([]);
});

test('only an admin can download reports and each download is recorded', function () {
    Log::spy();

    $this->get(route('admin.orders.export', ['search' => 'Budi']))->assertOk();
    $this->get(route('admin.dashboard.products.export'))->assertOk();
    Log::shouldHaveReceived('notice')->twice()->withArgs(fn (string $message, array $context) => $context['user_id'] === $this->admin->id && ! str_contains(json_encode($context), 'Budi'));

    $this->actingAs($this->staff);
    $this->get(route('admin.orders.export'))->assertForbidden();
    $this->get(route('admin.dashboard.products.export'))->assertForbidden();
    $this->get(route('admin.orders.index'))->assertOk()->assertDontSee('Unduh CSV');
    $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Unduh CSV');
});
