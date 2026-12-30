<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Queue::fake();
    Storage::fake('local');
    Order::query()->delete();

    $this->staff = User::whereRelation('role', 'slug', Role::STAFF)->first();
    $this->customer = User::whereRelation('role', 'slug', Role::CUSTOMER)->first();
    $this->product = Product::factory()->create(['stock' => 50]);
    $this->service = app(OrderService::class);
    $this->withProof = function (): Order {
        $order = placeOrder($this->customer, $this->product);

        return $this->service->submitProof($order, $this->customer, UploadedFile::fake()->image('bukti.jpg'), ['bank_name' => 'BCA', 'account_name' => 'Pembeli Uji']);
    };
});

function queueIds(string $state): array
{
    return test()->actingAs(test()->staff)->get(route('admin.payments.index', ['state' => $state]))->assertOk()->viewData('orders')->pluck('id')->all();
}

it('puts the proof that waited longest first', function () {
    $this->travelTo(now()->setTime(9, 0));
    $first = ($this->withProof)();
    $this->travel(1)->hours();
    $second = ($this->withProof)();
    $this->travel(1)->hours();
    ($this->withProof)()->payment->update(['proof_uploaded_at' => $first->payment->proof_uploaded_at->subHour()]);

    $response = $this->actingAs($this->staff)->get(route('admin.payments.index'))->assertOk();
    $ids = $response->viewData('orders')->pluck('id')->all();

    expect($ids)->toHaveCount(3)
        ->and($ids[1])->toBe($first->id)
        ->and($ids[2])->toBe($second->id);
    $response->assertSee('Pembeli Uji')->assertSee('pembayaran perlu diperiksa');
});

it('sorts every order into exactly one list', function () {
    $unpaid = placeOrder($this->customer, $this->product);
    $waiting = ($this->withProof)();
    $rejected = ($this->withProof)();
    $this->service->rejectPayment($rejected, $this->staff, 'Nominal tidak sesuai');
    $verified = ($this->withProof)();
    $this->service->verifyPayment($verified, $this->staff);
    $cancelled = ($this->withProof)();
    $this->service->cancelByCustomer($cancelled, $this->customer);

    expect(queueIds('unpaid'))->toBe([$unpaid->id])
        ->and(queueIds('review'))->toBe([$waiting->id])
        ->and(queueIds('rejected'))->toBe([$rejected->id])
        ->and(queueIds('verified'))->toBe([$verified->id]);

    $this->get(route('admin.payments.index', ['state' => 'rejected']))->assertSee('Nominal tidak sesuai')->assertSee($this->staff->name);
});

it('returns to the queue after a decision', function () {
    $order = ($this->withProof)();

    $this->actingAs($this->staff)
        ->from(route('admin.payments.index'))
        ->post(route('admin.orders.payment.verify', $order), ['proof_version' => $order->payment->proof_version])
        ->assertRedirect(route('admin.payments.index'))
        ->assertSessionHas('success');

    expect(queueIds('review'))->toBe([]);
});
