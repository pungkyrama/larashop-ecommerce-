<?php

use App\Models\Product;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('admin can view reviews list with filters', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $review = Review::latest()->first();

    $this->actingAs($admin)
        ->get(route('admin.reviews.index'))
        ->assertOk()
        ->assertSee('Ulasan Produk');

    if ($review) {
        $this->actingAs($admin)
            ->get(route('admin.reviews.index', ['rating' => $review->rating, 'approved' => $review->is_approved ? '1' : '0']))
            ->assertOk()
            ->assertSee($review->user->name);
    }
});

test('customer cannot access admin reviews', function () {
    $customer = User::whereRelation('role', 'slug', Role::CUSTOMER)->first();

    $this->actingAs($customer)
        ->get(route('admin.reviews.index'))
        ->assertForbidden();
});

test('admin can toggle review approval status', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $review = Review::first();

    if (! $review) {
        $customer = User::whereRelation('role', 'slug', Role::CUSTOMER)->first();
        $product = Product::first();
        $review = Review::factory()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'is_approved' => true,
        ]);
    }

    $initialStatus = $review->is_approved;

    $this->actingAs($admin)
        ->patch(route('admin.reviews.toggle', $review))
        ->assertRedirect()
        ->assertSessionHas('success');

    $review->refresh();
    expect($review->is_approved)->toBe(! $initialStatus);
});

test('admin can delete review', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $review = Review::first();

    if (! $review) {
        $customer = User::whereRelation('role', 'slug', Role::CUSTOMER)->first();
        $product = Product::first();
        $review = Review::factory()->create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);
    }

    $reviewId = $review->id;

    $this->actingAs($admin)
        ->delete(route('admin.reviews.destroy', $review))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(Review::find($reviewId))->toBeNull();
});
