<?php

use App\Enums\OrderStatus;
use App\Jobs\CancelUnpaidOrder;
use App\Jobs\SendOrderStatusUpdate;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Queue::fake();

    $this->orders = app(OrderService::class);
    $this->admin = User::factory()->admin()->create();
    $this->customer = User::factory()->customer()->create();
    $this->product = Product::factory()->create(['price' => 50000, 'stock' => 10]);
});

function uploadProof(Order $order, string $path = 'payments/bukti-1.jpg'): void
{
    $order->payment->update(['proof' => $path, 'status' => 'pending']);
}

describe('payment review', function () {
    it('refuses to reject the payment of an order that is already paid', function (OrderStatus $status) {
        $order = placeOrder($this->customer, $this->product);
        uploadProof($order);
        $this->orders->verifyPayment($order, $this->admin);
        $order->update(['status' => $status]);
        $histories = $order->histories()->count();

        $this->actingAs($this->admin)
            ->post(route('admin.orders.payment.reject', $order), ['reason' => 'Salah klik'])
            ->assertRedirect()
            ->assertSessionHas('error');

        expect($order->fresh()->status)->toBe($status)
            ->and($order->payment()->value('status'))->toBe('verified')
            ->and($order->histories()->count())->toBe($histories);
    })->with([OrderStatus::Paid, OrderStatus::Completed]);

    it('refuses to verify a proof that was already rejected', function () {
        $order = placeOrder($this->customer, $this->product);
        uploadProof($order);
        $this->orders->rejectPayment($order, $this->admin, 'Bukti buram');

        $this->actingAs($this->admin)
            ->post(route('admin.orders.payment.verify', $order))
            ->assertRedirect()
            ->assertSessionHas('error');

        expect($order->fresh()->status)->toBe(OrderStatus::Pending)
            ->and($order->payment()->value('status'))->toBe('rejected');
    });

    it('refuses to reject an order without a proof', function () {
        $order = placeOrder($this->customer, $this->product);

        expect(fn () => $this->orders->rejectPayment($order, $this->admin, 'Belum ada bukti'))
            ->toThrow(ValidationException::class);

        expect($order->payment()->value('status'))->toBe('pending');
    });

    it('refuses a decision made on a proof the customer has since replaced', function (string $action) {
        $order = placeOrder($this->customer, $this->product);
        uploadProof($order, 'payments/bukti-lama.jpg');
        $seenVersion = $order->payment->proof_version;
        uploadProof($order, 'payments/bukti-baru.jpg');

        $this->actingAs($this->admin)
            ->post(route("admin.orders.payment.{$action}", $order), ['reason' => 'Buram', 'proof_version' => $seenVersion])
            ->assertRedirect()
            ->assertSessionHas('error');

        expect($order->payment()->value('status'))->toBe('pending');
    })->with(['verify', 'reject']);
});

describe('status changes', function () {
    it('restores the stock only once when two stale copies of an order are cancelled', function () {
        $order = placeOrder($this->customer, $this->product, 3);
        $first = Order::find($order->id);
        $second = Order::find($order->id);

        $this->orders->changeStatus($first, OrderStatus::Cancelled, $this->admin);

        expect(fn () => $this->orders->changeStatus($second, OrderStatus::Cancelled, $this->admin))
            ->toThrow(ValidationException::class, 'Status tidak bisa diubah dari Dibatalkan ke Dibatalkan.');

        expect($this->product->fresh()->stock)->toBe(10)
            ->and($order->histories()->where('status', OrderStatus::Cancelled)->count())->toBe(1);
        Queue::assertPushed(SendOrderStatusUpdate::class, 1);
    });

    it('refuses a customer cancellation that arrives after the payment was verified', function () {
        $order = placeOrder($this->customer, $this->product);
        uploadProof($order);
        $stale = Order::find($order->id);
        $this->orders->verifyPayment($order, $this->admin);

        expect(fn () => $this->orders->cancelByCustomer($stale, $this->customer))
            ->toThrow(ValidationException::class, 'Pesanan tidak bisa dibatalkan karena sudah berstatus Sudah Dibayar.');

        expect($order->fresh()->status)->toBe(OrderStatus::Paid)
            ->and($this->product->fresh()->stock)->toBe(9);
    });

    it('asks the shop to check for incoming funds when a customer cancels after sending a proof', function () {
        $order = placeOrder($this->customer, $this->product);
        uploadProof($order);

        $this->actingAs($this->customer, 'sanctum')->postJson("/api/v1/orders/{$order->id}/cancel")->assertOk();

        expect($order->histories()->first()->note)->toContain('periksa apakah dana sudah masuk');
    });

    it('does not mark an order as paid without a payment review', function () {
        $order = placeOrder($this->customer, $this->product);

        expect(fn () => $this->orders->changeStatus($order, OrderStatus::Paid, $this->admin))
            ->toThrow(ValidationException::class);

        expect($order->fresh()->status)->toBe(OrderStatus::Pending);
    });
});

describe('checkout', function () {
    it('uses the same price for the order subtotal and its items when the price changes mid-checkout', function () {
        // Harga naik setelah keranjang dibaca, tepat sebelum produk dikunci.
        $changed = false;
        Product::retrieved(function (Product $product) use (&$changed) {
            if (! $changed) {
                $changed = true;
                Product::whereKey($product->id)->update(['price' => 80000]);
            }
        });

        $order = placeOrder($this->customer, $this->product, 2);

        expect($order->items()->sum('subtotal'))->toEqual($order->subtotal)
            ->and($order->payment->amount)->toBe($order->total);
    });

    it('refuses a second checkout of a cart that was just ordered', function () {
        $order = placeOrder($this->customer, $this->product, 2);

        $this->actingAs($this->customer, 'sanctum')
            ->postJson('/api/v1/checkout', [
                'address_id' => $this->customer->addresses()->value('id'),
                'courier_id' => $order->courier_id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cart' => 'Keranjang belanja masih kosong.']);

        expect($this->product->fresh()->stock)->toBe(8)
            ->and($this->customer->orders()->count())->toBe(1);
    });
});

describe('payment deadline', function () {
    beforeEach(function () {
        config(['shop.payment_deadline_minutes' => 60]);
        $this->freezeSecond();
    });

    it('cancels an unpaid order once its deadline has passed', function () {
        $order = placeOrder($this->customer, $this->product, 2);
        $job = new CancelUnpaidOrder($order);

        $this->travel(59)->minutes();
        app()->call([$job, 'handle']);
        expect($order->fresh()->status)->toBe(OrderStatus::Pending);

        $this->travel(1)->minutes();
        app()->call([$job, 'handle']);
        expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
            ->and($this->product->fresh()->stock)->toBe(10);

        app()->call([$job, 'handle']);
        expect($this->product->fresh()->stock)->toBe(10);
    });

    it('keeps the deadline of existing orders when the configuration changes', function () {
        $order = placeOrder($this->customer, $this->product);
        config(['shop.payment_deadline_minutes' => 5]);

        $this->travel(30)->minutes();
        app()->call([new CancelUnpaidOrder($order), 'handle']);

        expect($order->fresh()->status)->toBe(OrderStatus::Pending);
    });

    it('does not cancel an order whose proof is waiting for review', function () {
        $order = placeOrder($this->customer, $this->product);
        uploadProof($order);

        $this->travel(2)->hours();
        app()->call([new CancelUnpaidOrder($order), 'handle']);

        expect($order->fresh()->status)->toBe(OrderStatus::Pending);
    });

    it('gives a rejected proof a new deadline and cancels the order after it', function () {
        $order = placeOrder($this->customer, $this->product, 2);
        uploadProof($order);

        $this->travel(3)->hours();
        $this->orders->rejectPayment($order, $this->admin, 'Bukti buram');
        Queue::assertPushed(CancelUnpaidOrder::class, fn ($job) => $job->delay?->equalTo(now()->addMinutes(60)));

        $this->travel(59)->minutes();
        app()->call([new CancelUnpaidOrder($order), 'handle']);
        expect($order->fresh()->status)->toBe(OrderStatus::Pending);

        $this->travel(1)->minutes();
        app()->call([new CancelUnpaidOrder($order), 'handle']);
        expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
            ->and($this->product->fresh()->stock)->toBe(10);
    });

    it('does not cancel an order that was paid after its proof had been rejected', function () {
        $order = placeOrder($this->customer, $this->product);
        uploadProof($order);
        $this->orders->rejectPayment($order, $this->admin, 'Bukti buram');
        uploadProof($order, 'payments/bukti-2.jpg');
        $this->orders->verifyPayment($order, $this->admin);

        $this->travel(5)->hours();
        app()->call([new CancelUnpaidOrder($order), 'handle']);

        expect($order->fresh()->status)->toBe(OrderStatus::Paid);
    });
});
