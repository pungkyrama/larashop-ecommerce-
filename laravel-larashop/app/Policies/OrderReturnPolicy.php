<?php

namespace App\Policies;

use App\Enums\ReturnStatus;
use App\Models\OrderReturn;
use App\Models\Role;
use App\Models\User;

class OrderReturnPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF);
    }

    public function view(User $user, OrderReturn $return): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF);
    }

    public function update(User $user, OrderReturn $return): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF);
    }

    /**
     * Hanya admin yang boleh mencatat uang keluar.
     */
    public function refund(User $user, OrderReturn $return): bool
    {
        return $user->isAdmin();
    }

    public function cancel(User $user, OrderReturn $return): bool
    {
        return $return->order->user_id === $user->id && $return->status === ReturnStatus::Requested;
    }
}
