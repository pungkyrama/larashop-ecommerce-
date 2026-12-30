<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use App\Services\Midtrans;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF);
    }

    public function view(User $user, Order $order): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF) || $order->user_id === $user->id;
    }

    public function update(User $user, Order $order): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF);
    }

    public function pay(User $user, Order $order): bool
    {
        return $order->user_id === $user->id
            && $order->isPending()
            && $order->payment?->status !== 'verified';
    }

    public function payOnline(User $user, Order $order): bool
    {
        return $this->pay($user, $order)
            && ! $order->payment?->isWaitingForReview()
            && app(Midtrans::class)->isEnabled();
    }

    public function cancel(User $user, Order $order): bool
    {
        return $order->user_id === $user->id && $order->isPending();
    }

    public function complete(User $user, Order $order): bool
    {
        return $order->user_id === $user->id && $order->status === OrderStatus::Shipped;
    }

    public function requestReturn(User $user, Order $order): bool
    {
        return $order->user_id === $user->id && $order->acceptsReturn();
    }
}
