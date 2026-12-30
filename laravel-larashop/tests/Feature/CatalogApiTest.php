<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->customer = User::factory()->customer()->create();
    $this->category = Category::factory()->create();
});

test('product cards show favorites of the signed-in user only', function () {
    [$favorite, $other] = Product::factory()->count(2)->for($this->category)->create();
    $favorite->wishlistedBy()->attach($this->customer);

    $flags = fn ($response) => collect($response->assertOk()->json('data'))->pluck('is_wishlisted', 'id')->all();

    expect($flags($this->getJson('/api/v1/products')))->toEqualCanonicalizing([$favorite->id => false, $other->id => false]);

    $token = $this->customer->createToken('test')->plainTextToken;
    $signedIn = $flags($this->withToken($token)->getJson('/api/v1/products'));

    expect($signedIn[$favorite->id])->toBeTrue();
    expect($signedIn[$other->id])->toBeFalse();

    $related = $this->withToken($token)->getJson("/api/v1/products/{$other->slug}")->assertOk()->json('related.0');

    expect($related['id'])->toBe($favorite->id);
    expect($related['is_wishlisted'])->toBeTrue();
});

test('product cards count approved reviews only', function () {
    [$product, $other] = Product::factory()->count(2)->for($this->category)->create();
    Review::factory()->for($product)->for($this->customer)->create(['rating' => 4, 'is_approved' => true]);
    Review::factory()->for($product)->for(User::factory()->customer())->create(['rating' => 1, 'is_approved' => false]);

    $related = $this->getJson("/api/v1/products/{$other->slug}")->assertOk()->json('related.0');

    expect($related['reviews_count'])->toBe(1);
    expect($related['rating'])->toEqual(4);
});

test('every product appears exactly once across pages when values are equal', function (string $sort) {
    Product::factory()->count(9)->for($this->category)->create(['price' => 50000, 'created_at' => now()]);

    $ids = collect(range(1, 3))->flatMap(
        fn (int $page) => $this->getJson("/api/v1/products?sort={$sort}&per_page=3&page={$page}")->assertOk()->json('data.*.id'),
    );

    expect($ids->all())->toBe(Product::orderByDesc('id')->pluck('id')->all());
})->with(['', 'popular', 'price_asc', 'price_desc']);
