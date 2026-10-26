<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('admin can view orders list and filter by status and search', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $order = Order::latest()->first();

    $this->actingAs($admin)
        ->get(route('admin.orders.index'))
        ->assertOk()
        ->assertSee('Pesanan')
        ->assertSee($order->invoice_number);

    $this->actingAs($admin)
        ->get(route('admin.orders.index', ['status' => $order->status->value, 'search' => $order->invoice_number]))
        ->assertOk()
        ->assertSee($order->invoice_number);
});

test('customer cannot access admin orders', function () {
    $customer = User::whereRelation('role', 'slug', Role::CUSTOMER)->first();

    $this->actingAs($customer)
        ->get(route('admin.orders.index'))
        ->assertForbidden();
});

test('admin can view order detail', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $order = Order::first();

    $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertSee($order->invoice_number)
        ->assertSee($order->recipient_name);
});

test('admin can update order status to shipped with tracking number', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $order = Order::where('status', OrderStatus::Processing)->first();

    if (! $order) {
        $order = Order::first();
        $order->update(['status' => OrderStatus::Processing]);
    }

    $this->actingAs($admin)
        ->patch(route('admin.orders.status', $order), [
            'status' => OrderStatus::Shipped->value,
            'tracking_number' => 'RESI12345678',
            'note' => 'Paket telah dikirimkan via kurir',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Shipped);
    expect($order->shipment->tracking_number)->toBe('RESI12345678');
    expect($order->histories()->where('status', OrderStatus::Shipped)->exists())->toBeTrue();
});

test('admin cannot change order to invalid status transition', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $order = Order::where('status', OrderStatus::Pending)->first();

    if (! $order) {
        $order = Order::first();
        $order->update(['status' => OrderStatus::Pending]);
    }

    $this->actingAs($admin)
        ->patch(route('admin.orders.status', $order), [
            'status' => OrderStatus::Completed->value,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Pending);
});

test('admin can verify payment for pending order with proof', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $order = Order::where('status', OrderStatus::Pending)->first();

    if (! $order) {
        $order = Order::first();
        $order->update(['status' => OrderStatus::Pending]);
    }

    $order->payment()->updateOrCreate([], [
        'amount' => $order->total,
        'proof' => 'payments/proof.jpg',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.orders.payment.verify', $order))
        ->assertRedirect()
        ->assertSessionHas('success');

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Paid);
    expect($order->payment->status)->toBe('verified');
    expect($order->payment->verified_by)->toBe($admin->id);
});

test('admin can reject payment for pending order', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $order = Order::where('status', OrderStatus::Pending)->first();

    if (! $order) {
        $order = Order::first();
        $order->update(['status' => OrderStatus::Pending]);
    }

    $order->payment()->updateOrCreate([], [
        'amount' => $order->total,
        'proof' => 'payments/proof.jpg',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.orders.payment.reject', $order), [
            'reason' => 'Foto bukti transfer buram tidak terbaca',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $order->refresh();
    expect($order->payment->status)->toBe('rejected');
    expect($order->payment->verified_by)->toBe($admin->id);
});
