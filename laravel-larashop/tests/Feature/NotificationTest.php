<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentAttemptStatus;
use App\Enums\ReturnStatus;
use App\Enums\StockReason;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\OrderService;
use App\Services\ReturnService;
use App\Services\StockService;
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

    $this->customer = User::factory()->customer()->create(['name' => 'Budi']);
    $this->admin = User::factory()->admin()->create();
    $this->staff = User::factory()->create(['role_id' => Role::where('slug', Role::STAFF)->value('id')]);
    $this->product = Product::factory()->create(['name' => 'Kaus Uji', 'price' => 100000, 'stock' => 20]);
    $this->order = placeOrder($this->customer, $this->product, 2);
    $this->orders = app(OrderService::class);
});

/**
 * @return list<string> judul, yang terlama lebih dulu
 */
function noticesFor(User $user): array
{
    return $user->notifications()->reorder()->oldest()->orderBy('id')->get()->pluck('data.title')->all();
}

/**
 * Lupakan pemberitahuan dari persiapan tes.
 */
function clearNotices(): void
{
    DB::table('notifications')->delete();
}

test('active staff hear about a new order and the buyer does not', function () {
    $inactive = User::factory()->admin()->create(['is_active' => false]);
    clearNotices();

    $order = placeOrder($this->customer, $this->product);

    expect(noticesFor($this->admin))->toBe(['Pesanan baru'])
        ->and(noticesFor($this->staff))->toBe(['Pesanan baru'])
        ->and(noticesFor($inactive))->toBe([])
        ->and(noticesFor($this->customer))->toBe([])
        ->and($this->admin->notifications()->sole()->data['body'])->toContain($order->invoice_number, 'Budi');
});

test('sending the same checkout twice gives one notification', function () {
    clearNotices();
    $data = ['address_id' => $this->customer->addresses()->value('id'), 'courier_id' => $this->order->courier_id, 'checkout_id' => fake()->uuid()];
    $this->customer->cart->items()->create(['product_id' => $this->product->id, 'quantity' => 1]);

    $this->orders->checkout($this->customer, $data);
    $this->orders->checkout($this->customer, $data);

    expect(noticesFor($this->admin))->toBe(['Pesanan baru']);
});

test('the buyer hears about each step made by the shop', function () {
    $this->orders->submitProof($this->order, $this->customer, UploadedFile::fake()->image('bukti.jpg'), ['bank_name' => 'BCA', 'account_name' => 'Budi']);
    $this->orders->rejectPayment($this->order->refresh(), $this->admin, 'Buram');
    $this->orders->submitProof($this->order, $this->customer, UploadedFile::fake()->image('bukti.jpg'), ['bank_name' => 'BCA', 'account_name' => 'Budi']);
    $this->orders->verifyPayment($this->order->refresh(), $this->admin);
    $this->orders->changeStatus($this->order, OrderStatus::Processing, $this->admin);
    $this->orders->changeStatus($this->order, OrderStatus::Shipped, $this->admin, trackingNumber: 'RESI-1');
    $this->orders->changeStatus($this->order, OrderStatus::Completed, $this->customer);

    $invoice = $this->order->invoice_number;
    expect($this->customer->notifications()->count())->toBe(4)
        ->and(noticesFor($this->customer))->toContain("Bukti transfer {$invoice} ditolak", "Pesanan {$invoice}")
        ->and($this->customer->notifications()->get()->pluck('data.path')->unique()->all())->toBe(["/orders/{$this->order->id}"])
        ->and(array_count_values(noticesFor($this->admin))['Bukti transfer masuk'])->toBe(2);
});

test('an automatic cancellation is reported and a cancellation by the buyer is not', function () {
    $second = placeOrder($this->customer, $this->product);

    $this->orders->cancelByCustomer($second, $this->customer);
    expect(noticesFor($this->customer))->toBe([]);

    $this->travelTo($this->order->payment_due_at->addMinute());
    expect($this->orders->cancelIfUnpaid($this->order))->toBeTrue()->and($this->orders->cancelIfUnpaid($this->order))->toBeFalse()
        ->and($this->customer->notifications()->sole()->data['body'])->toBe('Pesanan dibatalkan.');
});

test('a refused change leaves no notification', function () {
    clearNotices();

    expect(fn () => $this->orders->changeStatus($this->order, OrderStatus::Completed, $this->admin))->toThrow(ValidationException::class);
    expect(DB::table('notifications')->count())->toBe(0);
});

test('a repeated answer from Midtrans gives one notification', function (float $amount, string $staffTitle, int $buyerCount) {
    clearNotices();
    $attempt = PaymentAttempt::factory()->for($this->order)->create(['amount' => $this->order->total]);
    $answer = ['status' => PaymentAttemptStatus::Paid, 'gateway_status' => 'settlement', 'reversed' => false, 'amount' => $this->order->total + $amount, 'currency' => 'IDR', 'transaction_id' => 'trx-1', 'method' => 'qris'];

    $this->orders->recordOnlinePayment($attempt, $answer);
    $this->orders->recordOnlinePayment($attempt, $answer);

    expect(noticesFor($this->admin))->toBe([$staffTitle])->and($this->customer->notifications()->count())->toBe($buyerCount);
})->with([
    'paid' => [0.0, 'Pesanan dibayar online', 1],
    'wrong amount' => [-1000.0, 'Pembayaran online perlu ditindak', 0],
]);

test('returns notify staff first and then the buyer', function () {
    $this->order->update(['status' => OrderStatus::Completed, 'paid_at' => now()]);
    $this->order->shipment->update(['shipped_at' => now(), 'delivered_at' => now()]);
    clearNotices();
    $returns = app(ReturnService::class);

    $return = $returns->request($this->order->refresh(), [
        'reason' => 'damaged', 'description' => 'Retak', 'bank_name' => 'BCA', 'account_number' => '12345', 'account_name' => 'Budi',
        'items' => [['id' => $this->order->items->first()->id, 'quantity' => 1]],
    ], [UploadedFile::fake()->image('retak.jpg')]);
    expect(noticesFor($this->staff))->toBe(['Retur diajukan'])->and(noticesFor($this->customer))->toBe([]);

    $returns->approve($return, $this->staff, false, null);
    $returns->reject($return, $this->staff, 'Barang tidak dikirim');
    expect($return->refresh()->status)->toBe(ReturnStatus::Rejected)
        ->and($this->customer->notifications()->count())->toBe(2)
        ->and($this->customer->notifications->pluck('data.body')->all())->toContain('Retur ditolak. Alasan: Barang tidak dikirim');
});

test('staff hear about stock only when it crosses the limit', function (int $stock, int $change, array $titles) {
    $this->product->update(['stock' => $stock]);
    clearNotices();

    DB::transaction(fn () => app(StockService::class)->move($this->product->refresh(), $change, StockReason::Sale, $this->customer));

    expect(noticesFor($this->admin))->toBe($titles);
})->with([
    'still plenty' => [10, -4, []],
    'becomes low' => [6, -1, ['Stok menipis']],
    'already low' => [5, -1, []],
    'sold out' => [3, -3, ['Stok habis']],
    'from plenty to nothing' => [8, -8, ['Stok habis']],
    'restocked' => [0, 3, []],
]);

test('a stock correction does not notify the person who made it', function () {
    clearNotices();

    app(StockService::class)->correct($this->product->refresh(), $this->admin, ['mode' => 'set', 'amount' => 0, 'reason' => 'count', 'seen_stock' => $this->product->stock]);

    expect(noticesFor($this->admin))->toBe([])->and(noticesFor($this->staff))->toBe(['Stok habis']);
});

test('buyers read their own notifications in the store', function () {
    $this->orders->changeStatus($this->order, OrderStatus::Cancelled, $this->admin);
    $notice = $this->customer->notifications()->sole();
    Sanctum::actingAs($this->customer);

    $this->getJson('/api/v1/notifications')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.is_read', false)->assertJsonPath('data.0.path', "/orders/{$this->order->id}");
    $this->getJson('/api/v1/me')->assertJsonPath('data.unread_notifications', 1);
    $this->postJson("/api/v1/notifications/{$notice->id}/read")->assertExactJson(['data' => ['unread' => 0]]);

    Sanctum::actingAs(User::factory()->customer()->create());
    $this->getJson('/api/v1/notifications')->assertJsonCount(0, 'data');
    $this->postJson("/api/v1/notifications/{$notice->id}/read")->assertNotFound();
});

test('store and panel notifications of one account stay apart', function () {
    placeOrder($this->admin, $this->product);
    $own = Order::whereBelongsTo($this->admin)->sole();
    clearNotices();
    $this->orders->changeStatus($own, OrderStatus::Cancelled, $this->staff);
    placeOrder($this->customer, $this->product);

    Sanctum::actingAs($this->admin);
    $this->getJson('/api/v1/notifications')->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', "Pesanan {$own->invoice_number}");
    $this->postJson('/api/v1/notifications/read')->assertExactJson(['data' => ['unread' => 0]]);

    expect($this->admin->unreadNotifications()->sole()->data['title'])->toBe('Pesanan baru');
});

test('opening a panel notification marks it as read and goes to the order', function () {
    $this->actingAs($this->staff);
    $notice = $this->staff->unreadNotifications()->sole();

    $this->get(route('admin.notifications.index'))->assertOk()->assertSee('Notifikasi, 1 belum dibaca')->assertSee($this->order->invoice_number);
    $this->get(route('admin.notifications.open', $notice->id))->assertRedirect(route('admin.orders.show', $this->order));
    expect($this->staff->unreadNotifications()->count())->toBe(0);

    $this->get(route('admin.notifications.open', $this->admin->notifications()->sole()->id))->assertNotFound();
});

test('staff can mark every panel notification as read', function () {
    placeOrder($this->customer, $this->product);

    $this->actingAs($this->staff)->post(route('admin.notifications.read-all'))->assertRedirect();

    expect($this->staff->unreadNotifications()->count())->toBe(0)->and($this->admin->unreadNotifications()->count())->toBe(2);
});
