<?php

use App\Enums\OrderStatus;
use App\Enums\ReturnReason;
use App\Enums\ReturnStatus;
use App\Enums\StockReason;
use App\Jobs\SendReturnUpdate;
use App\Mail\OrderReturnUpdatedMail;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Product;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\ReturnService;
use App\Services\SalesReport;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Queue::fake();
    Storage::fake('local');

    $this->customer = User::factory()->customer()->create();
    $this->admin = User::factory()->admin()->create();
    $this->staff = User::factory()->create(['role_id' => Role::where('slug', Role::STAFF)->value('id')]);
    $this->product = Product::factory()->create(['price' => 100000, 'stock' => 20]);
    $this->order = completedOrder($this->customer, $this->product, 3);
    Sanctum::actingAs($this->customer);
});

function completedOrder(User $customer, Product $product, int $quantity): Order
{
    $order = placeOrder($customer, $product, $quantity);
    $order->update(['status' => OrderStatus::Completed, 'paid_at' => now()]);
    $order->payment->update(['status' => 'verified', 'verified_at' => now()]);
    $order->shipment->update(['shipped_at' => now(), 'delivered_at' => now()]);

    return $order->refresh();
}

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function returnForm(Order $order, int $quantity = 1, array $changes = []): array
{
    return [
        'items' => [['id' => $order->items->first()->id, 'quantity' => $quantity]],
        'reason' => 'damaged',
        'description' => 'Ada retakan di bagian samping.',
        'photos' => [UploadedFile::fake()->image('retak.jpg')],
        'bank_name' => 'BCA',
        'account_number' => '1234567890',
        'account_name' => 'Pembeli Uji',
        ...$changes,
    ];
}

/**
 * Retur untuk satu unit, sudah sampai di status tertentu.
 */
function returnAt(ReturnStatus $status, Order $order, User $admin): OrderReturn
{
    $service = app(ReturnService::class);
    $return = OrderReturn::factory()->create(['order_id' => $order->id]);

    match ($status) {
        ReturnStatus::Requested => null,
        ReturnStatus::Cancelled => $service->cancel($return),
        ReturnStatus::Rejected => $service->reject($return, $admin, 'Sudah dipakai'),
        default => $service->approve($return, $admin, false, null),
    };

    if (in_array($status, [ReturnStatus::Received, ReturnStatus::Refunded], true)) {
        $service->receive($return, $admin, [$return->items()->value('id') => 1]);
    }
    if ($status === ReturnStatus::Refunded) {
        $service->refund($return, $admin, 'TRF-1');
    }

    return $return->refresh();
}

test('a buyer can request a return for some of the units', function () {
    $response = $this->postJson("/api/v1/orders/{$this->order->id}/returns", returnForm($this->order, 2))->assertOk();

    $return = OrderReturn::with('items')->sole();
    expect($return->status)->toBe(ReturnStatus::Requested)
        ->and($return->reason)->toBe(ReturnReason::Damaged)
        ->and($return->refund_amount)->toBe(200000)
        ->and($return->shipping_refund)->toBe(0)
        ->and($return->items->sole()->quantity)->toBe(2);
    Storage::disk('local')->assertExists($return->photos);

    $response->assertJsonPath('data.returns.0.number', $return->number)
        ->assertJsonPath('data.returns.0.can_cancel', true)
        ->assertJsonPath("data.return_form.refund_options.{$this->order->items->first()->id}", [100000])
        ->assertJsonMissing(['account_number' => '1234567890']);
    // Pengajuan saja belum mengubah stok atau pesanan.
    expect($this->product->refresh()->stock)->toBe(17)->and($this->order->refresh()->status)->toBe(OrderStatus::Completed);
});

test('the bank account number is encrypted in the database', function () {
    $this->postJson("/api/v1/orders/{$this->order->id}/returns", returnForm($this->order))->assertOk();

    expect(DB::table('order_returns')->value('account_number'))->not->toContain('1234567890');
    expect(OrderReturn::sole()->account_number)->toBe('1234567890');
});

test('a return can only be requested until seven days after the order is completed', function () {
    $this->travelTo($this->order->shipment->delivered_at->copy()->addDays(7)->subMinute());
    $this->getJson("/api/v1/orders/{$this->order->id}")->assertJsonStructure(['data' => ['return_form' => ['deadline', 'refund_options', 'reasons']]]);

    $this->travel(2)->minutes();
    $this->getJson("/api/v1/orders/{$this->order->id}")->assertJsonMissingPath('data.return_form');
    $this->postJson("/api/v1/orders/{$this->order->id}/returns", returnForm($this->order))->assertForbidden();
    expect(OrderReturn::count())->toBe(0);
});

test('an order that is not completed cannot be returned', function (OrderStatus $status) {
    $this->order->update(['status' => $status]);

    $this->postJson("/api/v1/orders/{$this->order->id}/returns", returnForm($this->order))->assertForbidden();
})->with([OrderStatus::Paid, OrderStatus::Shipped, OrderStatus::Cancelled]);

test('another buyer cannot request or cancel a return', function () {
    $return = OrderReturn::factory()->create(['order_id' => $this->order->id]);
    Sanctum::actingAs(User::factory()->customer()->create());

    $this->postJson("/api/v1/orders/{$this->order->id}/returns", returnForm($this->order))->assertForbidden();
    $this->postJson("/api/v1/returns/{$return->id}/cancel")->assertForbidden();
    expect($return->refresh()->status)->toBe(ReturnStatus::Requested);
});

test('invalid return forms are refused and leave no photos behind', function (array $changes, string $field) {
    $this->postJson("/api/v1/orders/{$this->order->id}/returns", returnForm($this->order, 1, $changes))->assertJsonValidationErrors($field);

    expect(OrderReturn::count())->toBe(0)->and(Storage::disk('local')->allFiles('returns'))->toBe([]);
})->with([
    'no items' => [['items' => []], 'items'],
    'zero units' => [['items' => [['id' => 1, 'quantity' => 0]]], 'items.0.quantity'],
    'same item twice' => [['items' => [['id' => 1, 'quantity' => 1], ['id' => 1, 'quantity' => 3]]], 'items.0.id'],
    'item from elsewhere' => [['items' => [['id' => 999, 'quantity' => 1]]], 'items'],
    'no photo' => [['photos' => []], 'photos'],
    'not a photo' => [fn () => ['photos' => [UploadedFile::fake()->create('skrip.php', 10, 'text/x-php')]], 'photos.0'],
    'unknown reason' => [['reason' => 'iseng'], 'reason'],
    'bad account number' => [['account_number' => 'abc'], 'account_number'],
]);

test('units cannot be returned twice, but rejected and cancelled ones can be requested again', function (ReturnStatus $ended) {
    $this->postJson("/api/v1/orders/{$this->order->id}/returns", returnForm($this->order, 4))->assertJsonValidationErrors('items');
    $this->postJson("/api/v1/orders/{$this->order->id}/returns", returnForm($this->order, 2))->assertOk();
    $this->postJson("/api/v1/orders/{$this->order->id}/returns", returnForm($this->order, 2))->assertJsonValidationErrors('items');
    expect(OrderReturn::count())->toBe(1);

    OrderReturn::sole()->update(['status' => $ended]);
    $this->postJson("/api/v1/orders/{$this->order->id}/returns", returnForm($this->order, 3))->assertOk()->assertJsonMissingPath('data.return_form');
})->with([ReturnStatus::Rejected, ReturnStatus::Cancelled]);

test('returns never pay back more than the discounted price of the items', function () {
    // Diskon 10.001 untuk tiga unit tidak bisa dibagi rata.
    $this->order->update(['discount' => 10001, 'total' => 289999 + $this->order->shipping_cost]);

    foreach ([1, 1, 1] as $quantity) {
        $this->postJson("/api/v1/orders/{$this->order->id}/returns", returnForm($this->order, $quantity))->assertOk();
    }

    expect(OrderReturn::sum('refund_amount'))->toEqual(289999);
});

test('the discount is divided over the items by price', function () {
    $other = Product::factory()->create(['price' => 33333, 'stock' => 5]);
    $this->order->items()->create(['product_id' => $other->id, 'product_name' => $other->name, 'price' => 33333, 'quantity' => 1, 'subtotal' => 33333]);
    $this->order->update(['subtotal' => 333333, 'discount' => 100000]);

    $options = app(ReturnService::class)->refundOptions($this->order->refresh());

    expect(array_values($options))->toBe([[70000, 140000, 210000], [23333]]);
});

test('approving gives the shipping cost back only when asked, and only once per order', function () {
    [$first, $second, $third] = OrderReturn::factory()->count(3)->create(['order_id' => $this->order->id, 'refund_amount' => 100000]);
    $shipping = $this->order->shipping_cost;
    expect($shipping)->toBeGreaterThan(0);
    $this->actingAs($this->staff);

    $this->post(route('admin.returns.approve', $first), ['note' => 'Kemas dengan rapi'])->assertSessionHas('success');
    $this->post(route('admin.returns.approve', $second), ['with_shipping' => '1']);
    $this->post(route('admin.returns.approve', $third), ['with_shipping' => '1']);

    expect($first->refresh()->only(['refund_amount', 'shipping_refund', 'staff_note', 'reviewed_by']))
        ->toBe(['refund_amount' => 100000, 'shipping_refund' => 0, 'staff_note' => 'Kemas dengan rapi', 'reviewed_by' => $this->staff->id]);
    expect($second->refresh()->only(['refund_amount', 'shipping_refund']))->toBe(['refund_amount' => 100000 + $shipping, 'shipping_refund' => $shipping]);
    expect($third->refresh()->shipping_refund)->toBe(0);
});

test('only units that can be sold again go back to stock', function () {
    $return = OrderReturn::factory()->create(['order_id' => $this->order->id]);
    $return->items()->update(['quantity' => 3]);
    $item = $return->items()->sole();
    app(ReturnService::class)->approve($return, $this->staff, false, null);
    $this->actingAs($this->staff);

    foreach ([[], ['sellable' => [$item->id => 4]], ['sellable' => [$item->id => -1]], ['sellable' => [$item->id + 100 => 1]]] as $invalid) {
        $this->post(route('admin.returns.receive', $return), $invalid);
        expect($return->refresh()->status)->toBe(ReturnStatus::Approved)->and($this->product->refresh()->stock)->toBe(17);
    }

    $this->post(route('admin.returns.receive', $return), ['sellable' => [$item->id => 2]])->assertSessionHas('success');
    $this->post(route('admin.returns.receive', $return), ['sellable' => [$item->id => 2]])->assertSessionHas('error');

    expect($this->product->refresh()->stock)->toBe(19)->and($item->refresh()->restocked_quantity)->toBe(2);
    $movement = StockMovement::where('reason', StockReason::Returned)->sole();
    expect($movement->only(['change', 'stock_after', 'order_id', 'user_id']))
        ->toBe(['change' => 2, 'stock_after' => 19, 'order_id' => $this->order->id, 'user_id' => $this->staff->id]);
});

test('a returned item whose variant is gone is noted instead of guessed', function () {
    $this->order->items()->update(['variant_options' => json_encode([['name' => 'Warna', 'value' => 'Merah']])]);

    returnAt(ReturnStatus::Received, $this->order, $this->admin);

    expect($this->product->refresh()->stock)->toBe(17);
    expect(StockMovement::where('reason', StockReason::Returned)->sole()->note)->toContain('1 unit varian');
});

test('only an admin can record the refund, and only once', function () {
    $return = returnAt(ReturnStatus::Received, $this->order, $this->admin);

    $this->actingAs($this->staff)->post(route('admin.returns.refund', $return), ['reference' => 'TRF-1'])->assertForbidden();
    expect($return->refresh()->status)->toBe(ReturnStatus::Received);

    $this->actingAs($this->admin)->post(route('admin.returns.refund', $return), ['reference' => ''])->assertSessionHasErrors('reference');
    $this->post(route('admin.returns.refund', $return), ['reference' => 'TRF-1'])->assertSessionHas('success');
    $this->post(route('admin.returns.refund', $return), ['reference' => 'TRF-2'])->assertSessionHas('error');

    expect($return->refresh()->only(['status', 'refund_reference', 'refunded_by']))
        ->toBe(['status' => ReturnStatus::Refunded, 'refund_reference' => 'TRF-1', 'refunded_by' => $this->admin->id]);
});

test('steps cannot be skipped or repeated', function (ReturnStatus $status, array $allowed) {
    $return = returnAt($status, $this->order, $this->admin);
    $service = app(ReturnService::class);
    $steps = [
        'approve' => fn () => $service->approve($return, $this->admin, false, null),
        'reject' => fn () => $service->reject($return, $this->admin, 'Alasan'),
        'receive' => fn () => $service->receive($return, $this->admin, [$return->items()->value('id') => 1]),
        'refund' => fn () => $service->refund($return, $this->admin, 'TRF'),
        'cancel' => fn () => $service->cancel($return),
    ];

    foreach (array_diff_key($steps, array_flip($allowed)) as $step) {
        expect($step)->toThrow(ValidationException::class, "Retur ini sudah berstatus {$status->label()}.");
    }
    expect($return->refresh()->status)->toBe($status);
})->with([
    [ReturnStatus::Requested, ['approve', 'reject', 'cancel']],
    [ReturnStatus::Approved, ['reject', 'receive']],
    [ReturnStatus::Received, ['refund']],
    [ReturnStatus::Refunded, []],
    [ReturnStatus::Rejected, []],
    [ReturnStatus::Cancelled, []],
]);

test('a buyer can cancel a request until the store has reviewed it', function () {
    $return = OrderReturn::factory()->create(['order_id' => $this->order->id]);

    $this->postJson("/api/v1/returns/{$return->id}/cancel")->assertOk()->assertJsonPath('data.returns.0.status', 'cancelled');
    $this->postJson("/api/v1/returns/{$return->id}/cancel")->assertForbidden();

    $approved = returnAt(ReturnStatus::Approved, $this->order, $this->admin);
    $this->postJson("/api/v1/returns/{$approved->id}/cancel")->assertForbidden();
});

test('rejecting needs a reason that the buyer can read', function () {
    $return = OrderReturn::factory()->create(['order_id' => $this->order->id]);
    $this->actingAs($this->staff);

    $this->post(route('admin.returns.reject', $return))->assertSessionHasErrors('reason');
    $this->post(route('admin.returns.reject', $return), ['reason' => 'Barang sudah dipakai'])->assertSessionHas('success');

    Sanctum::actingAs($this->customer);
    $this->getJson("/api/v1/orders/{$this->order->id}")
        ->assertJsonPath('data.returns.0.status', 'rejected')
        ->assertJsonPath('data.returns.0.staff_note', 'Barang sudah dipakai')
        ->assertJsonPath('data.returns.0.refund_amount', null);
});

test('return photos are private to the store team', function () {
    $this->postJson("/api/v1/orders/{$this->order->id}/returns", returnForm($this->order))->assertOk();
    $return = OrderReturn::sole();
    auth()->forgetGuards();

    $this->get(route('admin.returns.photo', [$return, 0]))->assertRedirect(route('login'));
    $this->actingAs($this->customer)->get(route('admin.returns.photo', [$return, 0]))->assertForbidden();
    $this->actingAs($this->staff)->get(route('admin.returns.photo', [$return, 0]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get(route('admin.returns.photo', [$return, 5]))->assertNotFound();
});

test('the panel shows the return and keeps the bank account for admins', function () {
    $return = returnAt(ReturnStatus::Received, $this->order, $this->admin);
    $pages = [route('admin.returns.index', ['status' => 'received']), route('admin.orders.show', $this->order)];

    foreach ($pages as $page) {
        $this->actingAs($this->staff)->get($page)->assertOk()->assertSee($return->number)->assertDontSee('1234567890')->assertSee('Menunggu admin');
        $this->actingAs($this->admin)->get($page)->assertOk()->assertSee('1234567890')->assertSee('Catat Dana Dikembalikan');
    }
    $this->get(route('admin.search', ['q' => $return->number]))->assertSee($this->order->invoice_number);
    $this->get(route('admin.dashboard'))->assertOk()->assertSee('1 menunggu dana dikembalikan');
});

test('every return state has a working panel page', function (ReturnStatus $status) {
    $return = returnAt($status, $this->order, $this->admin);

    $this->actingAs($this->admin)->get(route('admin.returns.index', ['status' => $status->value]))->assertOk()->assertSee($return->number);
})->with(ReturnStatus::cases());

test('the buyer gets an email after each decision', function () {
    returnAt(ReturnStatus::Refunded, $this->order, $this->admin);
    Queue::assertPushed(SendReturnUpdate::class, 3);

    $return = OrderReturn::with('order.user')->sole();
    (new OrderReturnUpdatedMail($return))
        ->assertHasSubject("Update Retur {$return->number}: Dana Dikembalikan")
        ->assertSeeInHtml('Dana sudah ditransfer ke rekening Anda.')
        ->assertSeeInHtml(rupiah($return->refund_amount));
});

test('refunds are reported apart from revenue and returned units are not counted as sold', function () {
    $report = fn () => new SalesReport(today(), today());
    $revenue = $report()->revenue()['total'];

    $return = returnAt(ReturnStatus::Approved, $this->order, $this->admin);
    expect($report()->refunds())->toBe(['total' => 0, 'returns' => 0]);
    expect((int) $report()->topProducts()->sole()->sold)->toBe(3);

    app(ReturnService::class)->receive($return, $this->admin, [$return->items()->value('id') => 0]);
    app(ReturnService::class)->refund($return, $this->admin, 'TRF-1');

    expect($report()->refunds())->toBe(['total' => 100000, 'returns' => 1]);
    expect($report()->revenue()['total'])->toBe($revenue);
    expect((int) $report()->topProducts()->sole()->sold)->toBe(2)->and((int) $report()->topProducts()->sole()->revenue)->toBe(200000);
});
