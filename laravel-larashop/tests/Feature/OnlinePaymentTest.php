<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentIssue;
use App\Jobs\CancelUnpaidOrder;
use App\Jobs\CheckOnlinePayment;
use App\Jobs\SendOrderStatusUpdate;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\OnlinePaymentService;
use App\Services\OrderService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Queue::fake();
    Storage::fake('local');
    config(['services.midtrans.server_key' => 'kunci-uji']);

    $this->customer = User::factory()->customer()->create();
    $this->staff = User::factory()->create(['role_id' => Role::where('slug', Role::STAFF)->value('id')]);
    $this->product = Product::factory()->create(['price' => 100000, 'stock' => 20]);
    $this->order = placeOrder($this->customer, $this->product, 2);
    Sanctum::actingAs($this->customer);
});

/**
 * Midtrans tiruan. $status = isi jawaban GET status, null = pembeli belum memilih metode, 500 = server Midtrans rusak.
 */
function fakeMidtrans(array|int|null $status = null, ?callable $onCancel = null): object
{
    $gateway = (object) ['status' => $status];

    Http::preventStrayRequests();
    Http::fake(function (Request $request) use ($gateway, $onCancel) {
        if ($gateway->status === 500) {
            return Http::response(['error_messages' => ['Sorry, we encountered internal server error.']], 500);
        }

        if (str_ends_with($request->url(), '/snap/v1/transactions')) {
            $reference = $request['transaction_details']['order_id'];

            return Http::response(['token' => $reference, 'redirect_url' => "https://app.sandbox.midtrans.com/snap/v4/redirection/{$reference}"], 201);
        }

        if (str_ends_with($request->url(), '/cancel')) {
            return $onCancel ? $onCancel($gateway) : Http::response(['status_code' => '404'], 404);
        }

        return $gateway->status === null
            ? Http::response(['status_code' => '404', 'status_message' => "Transaction doesn't exist."], 404)
            : Http::response($gateway->status);
    });

    return $gateway;
}

/** Jawaban Midtrans untuk pesanan uji. */
function transaction(string $status, array $changes = []): array
{
    return [
        'status_code' => '200', 'transaction_status' => $status, 'fraud_status' => 'accept', 'currency' => 'IDR',
        'gross_amount' => test()->order->total.'.00', 'payment_type' => 'bank_transfer', 'transaction_id' => 'trx-1',
        'va_numbers' => [['bank' => 'bca', 'va_number' => '12345']], ...$changes,
    ];
}

function attempt(?Order $order = null): PaymentAttempt
{
    return PaymentAttempt::factory()->pending()->create(['order_id' => ($order ?? test()->order)->id]);
}

/** Notifikasi dengan tanda tangan yang benar. */
function notification(string $reference, string $status = 'settlement', string $key = 'kunci-uji'): array
{
    $amount = test()->order->total.'.00';

    return [
        'order_id' => $reference, 'status_code' => '200', 'gross_amount' => $amount, 'transaction_status' => $status,
        'signature_key' => hash('sha512', "{$reference}200{$amount}{$key}"),
    ];
}

function openPage(): string
{
    return '/api/v1/orders/'.test()->order->id.'/payment/online';
}

test('opening a payment page sends the exact order total and no personal data', function () {
    fakeMidtrans();
    Coupon::factory()->create(['code' => 'POTONG', 'type' => 'fixed', 'value' => 15000, 'min_purchase' => 0]);
    $this->customer->cart->items()->create(['product_id' => $this->product->id, 'quantity' => 1]);
    $order = $this->order = app(OrderService::class)->checkout($this->customer, [
        'address_id' => $this->customer->addresses()->value('id'), 'courier_id' => $this->order->courier_id, 'coupon_code' => 'POTONG',
    ]);

    $url = $this->postJson(openPage())->assertOk()->json('data.redirect_url');
    $attempt = $order->paymentAttempts()->sole();

    expect($url)->toBe("https://app.sandbox.midtrans.com/snap/v4/redirection/{$attempt->reference}")
        ->and($attempt->reference)->toStartWith($order->invoice_number.'-')
        ->and($attempt->expires_at->timestamp)->toBe($order->payment_due_at->timestamp);

    Http::assertSent(function (Request $request) use ($order) {
        $lines = collect($request['item_details']);

        return $request->hasHeader('Authorization', 'Basic '.base64_encode('kunci-uji:'))
            && $request['transaction_details']['gross_amount'] === $order->total
            && $lines->sum(fn (array $line) => $line['price'] * $line['quantity']) === $order->total
            && $lines->firstWhere('name', 'Diskon')['price'] === -15000
            && str_ends_with($request['expiry']['start_time'], ' +0700')
            && ! str_contains($request->body(), $order->phone)
            && ! str_contains($request->body(), $order->user->email);
    });
    Queue::assertPushed(CheckOnlinePayment::class, 1);
});

test('opening twice reuses the same page', function () {
    fakeMidtrans();

    $first = $this->postJson(openPage())->assertOk()->json('data.redirect_url');
    $this->postJson(openPage())->assertOk()->assertJsonPath('data.redirect_url', $first);

    expect($this->order->paymentAttempts()->count())->toBe(1);
});

test('without a server key only bank transfer is offered', function () {
    config(['services.midtrans.server_key' => null]);
    Http::preventStrayRequests();

    $this->getJson("/api/v1/orders/{$this->order->id}")->assertOk()->assertJsonPath('data.can.pay_online', false)->assertJsonPath('data.can.pay', true);
    $this->postJson(openPage())->assertForbidden();
    $this->postJson('/api/v1/payments/midtrans/notification', notification(attempt()->reference, key: ''))->assertForbidden();
});

test('a page is refused when the order cannot be paid online', function (Closure $arrange, int $status) {
    fakeMidtrans();
    $arrange($this);

    $this->postJson(openPage())->assertStatus($status);

    Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), '/transactions'));
})->with([
    'someone else' => [fn ($test) => Sanctum::actingAs(User::factory()->customer()->create()), 403],
    'proof is being reviewed' => [fn ($test) => $test->order->payment->update(['proof' => 'payments/a.jpg']), 403],
    'already cancelled' => [fn ($test) => $test->order->update(['status' => OrderStatus::Cancelled]), 403],
    'deadline too close' => [fn ($test) => $test->order->update(['payment_due_at' => now()->addMinutes(4)]), 422],
    'payment under review' => [fn ($test) => attempt()->update(['status' => PaymentAttemptStatus::Paid, 'issue' => PaymentIssue::WrongAmount]), 422],
]);

test('a gateway failure is explained and can be tried again', function () {
    $gateway = fakeMidtrans(500);

    $this->postJson(openPage())->assertUnprocessable()->assertJsonPath('errors.payment.0', fn (string $message) => str_contains($message, 'pakai transfer bank'));
    expect($this->order->paymentAttempts()->sole()->status)->toBe(PaymentAttemptStatus::Closed);

    $gateway->status = null;
    $this->postJson(openPage())->assertOk();
    expect($this->order->paymentAttempts()->count())->toBe(2);
});

test('a confirmed payment marks the order paid once', function () {
    fakeMidtrans(transaction('settlement'));
    $attempt = attempt();

    $this->postJson(openPage().'/check')->assertOk()->assertJsonPath('data.status', 'paid')
        ->assertJsonPath('data.online_payment.status', 'paid')->assertJsonPath('data.online_payment.method', 'Virtual Account BCA');
    $this->postJson('/api/v1/payments/midtrans/notification', notification($attempt->reference))->assertOk();
    $this->postJson(openPage().'/check')->assertOk();

    $order = $this->order->refresh();
    expect($order->paid_at)->not->toBeNull()
        ->and($order->payment->only(['method', 'status', 'verified_by']))->toBe(['method' => 'midtrans', 'status' => 'verified', 'verified_by' => null])
        ->and($order->histories()->where('status', OrderStatus::Paid)->pluck('note')->all())->toBe(['Pembayaran online diterima lewat Virtual Account BCA'])
        ->and($this->product->fresh()->stock)->toBe(18);
    Queue::assertPushed(SendOrderStatusUpdate::class, 1);
});

test('only a confirmed payment changes the order', function (?array $answer, PaymentAttemptStatus $expected, bool $isPaid) {
    fakeMidtrans($answer ? transaction($answer[0], $answer[1] ?? []) : null);
    $attempt = attempt();

    $this->postJson(openPage().'/check')->assertOk();

    expect($attempt->fresh()->status)->toBe($expected)
        ->and($attempt->fresh()->issue)->toBeNull()
        ->and($this->order->fresh()->status)->toBe($isPaid ? OrderStatus::Paid : OrderStatus::Pending);
})->with([
    'no method chosen' => [null, PaymentAttemptStatus::Pending, false],
    'waiting' => [['pending'], PaymentAttemptStatus::Pending, false],
    'uppercase waiting' => [['PENDING'], PaymentAttemptStatus::Pending, false],
    'card captured' => [['capture', ['payment_type' => 'credit_card']], PaymentAttemptStatus::Paid, true],
    'settled without fraud status' => [['settlement', ['fraud_status' => null]], PaymentAttemptStatus::Paid, true],
    'card under fraud review' => [['capture', ['fraud_status' => 'challenge']], PaymentAttemptStatus::Pending, false],
    'denied' => [['deny'], PaymentAttemptStatus::Closed, false],
    'expired' => [['expire'], PaymentAttemptStatus::Closed, false],
    'cancelled' => [['cancel'], PaymentAttemptStatus::Closed, false],
    'failure' => [['failure'], PaymentAttemptStatus::Closed, false],
]);

test('notifications are only a signal to ask Midtrans', function () {
    $gateway = fakeMidtrans(transaction('pending'));
    $attempt = attempt();
    $url = '/api/v1/payments/midtrans/notification';
    $valid = notification($attempt->reference);

    // Isi notifikasi mengaku lunas, tetapi Midtrans menjawab belum.
    $this->postJson($url, $valid)->assertOk();
    expect($this->order->fresh()->status)->toBe(OrderStatus::Pending);

    $gateway->status = transaction('settlement');
    $this->postJson($url, [...$valid, 'gross_amount' => '1.00'])->assertForbidden();
    $this->postJson($url, notification($attempt->reference, key: 'kunci-lain'))->assertForbidden();
    $this->postJson($url, [...$valid, 'signature_key' => ['x']])->assertForbidden();
    $this->postJson($url)->assertForbidden();
    $this->postJson($url, notification('tidak-dikenal'))->assertOk();
    expect($this->order->fresh()->status)->toBe(OrderStatus::Pending);

    $gateway->status = 500;
    $this->postJson($url, $valid)->assertServiceUnavailable();

    $gateway->status = transaction('settlement');
    $this->postJson($url, $valid)->assertOk();
    expect($this->order->fresh()->status)->toBe(OrderStatus::Paid);
});

test('money that arrives after cancellation is flagged without reviving the order', function () {
    $gateway = fakeMidtrans();
    $attempt = attempt();
    app(OrderService::class)->cancelByCustomer($this->order, $this->customer);
    $attempt->update(['status' => PaymentAttemptStatus::Closed]);
    $stock = $this->product->fresh()->stock;

    $gateway->status = transaction('settlement');
    app()->call([new CheckOnlinePayment($attempt->fresh()), 'handle']);

    expect($attempt->fresh()->issue)->toBe(PaymentIssue::Late)
        ->and($this->order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($this->order->fresh()->paid_at)->toBeNull()
        ->and($this->product->fresh()->stock)->toBe($stock);
    $this->getJson("/api/v1/orders/{$this->order->id}")->assertOk()
        ->assertJsonPath('data.online_payment.notice', fn (string $notice) => str_contains($notice, 'mengembalikan dananya'));
});

test('a different amount or currency is flagged and the order stays unpaid', function (array $changes) {
    fakeMidtrans(transaction('settlement', $changes));
    $attempt = attempt();

    $this->postJson(openPage().'/check')->assertOk()->assertJsonPath('data.status', 'pending');

    expect($attempt->fresh()->issue)->toBe(PaymentIssue::WrongAmount);
})->with(['amount' => [['gross_amount' => '1000.00']], 'currency' => [['currency' => 'USD']]]);

test('paying by transfer and online is flagged as a double payment', function () {
    $gateway = fakeMidtrans(transaction('pending'), function (object $gateway) {
        $gateway->status = transaction('settlement');

        return Http::response(['status_code' => '412', 'status_message' => 'Merchant cannot modify the status of the transaction'], 200);
    });
    $attempt = attempt();
    app(OrderService::class)->submitProof($this->order, $this->customer, UploadedFile::fake()->image('bukti.jpg'), ['bank_name' => 'BCA', 'account_name' => 'Uji']);

    $this->actingAs($this->staff, 'web')->post(route('admin.orders.payment.verify', $this->order))->assertSessionHas('success');

    expect($attempt->fresh()->issue)->toBe(PaymentIssue::AlreadyPaid)
        ->and($this->order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($this->order->payment->fresh()->method)->toBe('bank_transfer');
});

test('an online payment with a proof still in review asks staff to check the bank', function () {
    fakeMidtrans(transaction('settlement'));
    $attempt = attempt();
    app(OrderService::class)->submitProof($this->order, $this->customer, UploadedFile::fake()->image('bukti.jpg'), ['bank_name' => 'BCA', 'account_name' => 'Uji']);

    $this->postJson(openPage().'/check')->assertOk()->assertJsonPath('data.status', 'paid')->assertJsonPath('data.online_payment.notice', null);

    expect($attempt->fresh()->issue)->toBe(PaymentIssue::ProofUploaded);
});

test('a payment that is taken back is flagged', function (string $status) {
    $gateway = fakeMidtrans(transaction('settlement'));
    $attempt = attempt();
    $service = app(OnlinePaymentService::class);
    $service->syncAttempt($attempt);

    $gateway->status = transaction($status);
    $service->syncAttempt($attempt->fresh());

    expect($attempt->fresh()->issue)->toBe(PaymentIssue::Reversed)->and($this->order->fresh()->status)->toBe(OrderStatus::Paid);
})->with(['refund', 'partial_refund', 'chargeback', 'deny']);

test('a payment taken back is flagged again after staff settled its uploaded proof', function () {
    $gateway = fakeMidtrans(transaction('settlement'));
    $attempt = attempt();
    app(OrderService::class)->submitProof($this->order, $this->customer, UploadedFile::fake()->image('bukti.jpg'), ['bank_name' => 'BCA', 'account_name' => 'Uji']);
    app(OnlinePaymentService::class)->syncAttempt($attempt);
    $attempt->refresh()->update(['resolution' => 'Transfer tidak masuk', 'resolved_by' => $this->staff->id, 'resolved_at' => now()]);

    $gateway->status = transaction('chargeback');
    app(OnlinePaymentService::class)->syncAttempt($attempt->fresh());

    expect($attempt->fresh()->issue)->toBe(PaymentIssue::Reversed)->and($attempt->fresh()->hasOpenIssue())->toBeTrue();
});

test('a late answer does not undo a received payment', function () {
    $gateway = fakeMidtrans(transaction('settlement'));
    $attempt = attempt();
    app(OnlinePaymentService::class)->syncAttempt($attempt);

    $gateway->status = transaction('pending');
    app(OnlinePaymentService::class)->syncAttempt($attempt->fresh());

    expect($attempt->fresh()->only(['status', 'gateway_status', 'issue']))->toBe(['status' => PaymentAttemptStatus::Paid, 'gateway_status' => 'settlement', 'issue' => null]);
});

test('a second click that waits too long is asked to try again', function () {
    fakeMidtrans();
    Sleep::fake(syncWithCarbon: true);
    Cache::lock("online-payment:{$this->order->id}", 60)->get();

    $this->postJson(openPage())->assertUnprocessable()->assertJsonValidationErrors('payment');
});

test('cancelling closes the bill at Midtrans first', function () {
    fakeMidtrans(transaction('pending'), function (object $gateway) {
        $gateway->status = transaction('cancel');

        return Http::response(['status_code' => '200', 'transaction_status' => 'cancel']);
    });
    $attempt = attempt();

    $this->postJson("/api/v1/orders/{$this->order->id}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');

    Http::assertSent(fn (Request $request) => $request->url() === "https://api.sandbox.midtrans.com/v2/{$attempt->reference}/cancel");
    expect($attempt->fresh()->status)->toBe(PaymentAttemptStatus::Closed);
});

test('an order that was just paid online is not cancelled', function () {
    $gateway = fakeMidtrans(transaction('settlement'));
    attempt();

    $this->actingAs($this->staff, 'web')->patch(route('admin.orders.status', $this->order), ['status' => 'cancelled', 'note' => 'Uji'])->assertSessionHas('error');
    expect($this->order->fresh()->status)->toBe(OrderStatus::Paid);

    Sanctum::actingAs($this->customer);
    $this->order = placeOrder($this->customer, $this->product);
    attempt($this->order);
    $gateway->status = transaction('settlement');
    $this->postJson("/api/v1/orders/{$this->order->id}/cancel")->assertUnprocessable()->assertJsonValidationErrors('status');
    expect($this->order->fresh()->status)->toBe(OrderStatus::Paid);
});

test('the deadline asks Midtrans before cancelling', function () {
    $gateway = fakeMidtrans(500);
    attempt();
    $run = function (int $attempts): CancelUnpaidOrder {
        $job = (new CancelUnpaidOrder($this->order->fresh()))->withFakeQueueInteractions();
        $job->job->attempts = $attempts;
        app()->call([$job, 'handle']);

        return $job;
    };

    $run(1)->assertNotReleased();
    $this->travelTo($this->order->payment_due_at->addMinute());

    // Midtrans tidak menjawab: ditunda, lalu dibatalkan juga setelah beberapa kali.
    $run(1)->assertReleased(300);
    expect($this->order->fresh()->status)->toBe(OrderStatus::Pending);

    $gateway->status = transaction('settlement');
    $run(2)->assertNotReleased();
    expect($this->order->fresh()->status)->toBe(OrderStatus::Paid);

    $this->order = placeOrder($this->customer, $this->product);
    attempt($this->order);
    $gateway->status = 500;
    $this->travelTo($this->order->payment_due_at->addMinute());
    $run(4)->assertNotReleased();
    expect($this->order->fresh()->status)->toBe(OrderStatus::Cancelled);
});

test('staff see flagged payments and settle them once', function () {
    fakeMidtrans(transaction('settlement'));
    $attempt = attempt();
    $attempt->update(['status' => PaymentAttemptStatus::Paid, 'issue' => PaymentIssue::AlreadyPaid, 'paid_at' => now()]);
    $resolve = route('admin.payment-attempts.resolve', $attempt);

    $this->actingAs($this->customer, 'web')->post($resolve, ['resolution' => 'Uji'])->assertForbidden();
    $this->actingAs($this->staff, 'web')->get(route('admin.payments.index', ['state' => 'attention']))->assertOk()
        ->assertSee('Pesanan dibayar dua kali')->assertSee($attempt->reference);
    $this->get(route('admin.orders.show', $this->order))->assertOk()->assertSee('Kembalikan salah satu pembayaran.');

    $this->post($resolve, [])->assertSessionHasErrors('resolution');
    $this->post($resolve, ['resolution' => 'Dana dikembalikan'])->assertSessionHas('success');
    $this->post($resolve, ['resolution' => 'Kedua'])->assertSessionHas('error');

    expect($attempt->fresh()->resolution)->toBe('Dana dikembalikan')->and($attempt->fresh()->resolved_by)->toBe($this->staff->id);
    $this->get(route('admin.payments.index', ['state' => 'attention']))->assertOk()->assertDontSee($attempt->reference);
    $this->get(route('admin.orders.show', $this->order))->assertOk()->assertSee('Dana dikembalikan');
});

test('staff can ask Midtrans again from the order page', function () {
    $gateway = fakeMidtrans(500);
    attempt();
    $check = route('admin.orders.payment.check', $this->order);

    $this->actingAs($this->staff, 'web')->post($check)->assertSessionHas('error');
    $gateway->status = transaction('settlement');
    $this->post($check)->assertSessionHas('success');

    $this->get(route('admin.orders.show', $this->order))->assertOk()->assertSee('Online lewat Midtrans')->assertSee('Otomatis oleh Midtrans')->assertDontSee('Belum ada bukti transfer');
});
