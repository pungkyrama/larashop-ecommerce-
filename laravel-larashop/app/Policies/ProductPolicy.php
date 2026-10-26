<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\Role;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF);
    }

    public function update(User $user, Product $product): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF);
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->isAdmin();
    }
}
