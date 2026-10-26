<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Product;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ReviewPolicy
{
    /**
     * Customer hanya boleh mengulas produk yang SUDAH dibeli (pesanan selesai)
     * dan belum pernah diulas sebelumnya.
     */
    public function create(User $user, Product $product): Response
    {
        $hasPurchased = $user->orders()
            ->where('status', OrderStatus::Completed)
            ->whereHas('items', fn ($query) => $query->where('product_id', $product->id))
            ->exists();

        if (! $hasPurchased) {
            return Response::deny('Anda hanya bisa mengulas produk dari pesanan yang sudah selesai.');
        }

        if ($user->reviews()->where('product_id', $product->id)->exists()) {
            return Response::deny('Anda sudah memberikan ulasan untuk produk ini.');
        }

        return Response::allow();
    }

    public function update(User $user, Review $review): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF);
    }

    public function delete(User $user, Review $review): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF);
    }
}
