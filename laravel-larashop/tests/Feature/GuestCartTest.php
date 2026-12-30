<?php

use App\Models\CartItem;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->customer = User::whereRelation('role', 'slug', Role::CUSTOMER)->first();
    [$this->first, $this->second] = Product::factory()->count(2)->create(['stock' => 10, 'price' => 50000, 'is_active' => true])->all();
});

function guestItems(array $quantities): array
{
    return collect($quantities)->map(fn (int $quantity, int $id) => ['product_id' => $id, 'quantity' => $quantity])->values()->all();
}

function cartQuantities(User $user): array
{
    return CartItem::whereRelation('cart', 'user_id', $user->id)->pluck('quantity', 'product_id')->all();
}

describe('preview', function () {
    it('returns names, prices and stock from the server without storing anything', function () {
        $before = CartItem::count();

        $this->postJson('/api/v1/cart/preview', ['items' => [
            ['product_id' => $this->first->id, 'quantity' => 2, 'price' => 1],
            ['product_id' => $this->second->id, 'quantity' => 1],
        ]])
            ->assertOk()
            ->assertJsonPath('data.total_quantity', 3)
            ->assertJsonPath('data.subtotal', 150000)
            ->assertJsonPath('data.items.0.id', $this->first->id)
            ->assertJsonPath('data.items.0.product.price', 50000)
            ->assertJsonPath('data.items.0.issue', null);

        expect(CartItem::count())->toBe($before);
    });

    it('marks lines that cannot be ordered', function () {
        $this->second->update(['is_active' => false]);

        $this->postJson('/api/v1/cart/preview', ['items' => guestItems([$this->first->id => 11, $this->second->id => 1, 999999 => 1])])
            ->assertOk()
            ->assertJsonPath('data.items.0.issue', ['code' => 'stock', 'message' => 'Stok hanya tersisa 10.'])
            ->assertJsonPath('data.items.1.issue.code', 'inactive')
            ->assertJsonPath('data.items.2.issue.code', 'missing')
            ->assertJsonPath('data.items.2.product', null);
    });

    it('rejects malformed items', function (mixed $items, string $field) {
        $this->postJson('/api/v1/cart/preview', ['items' => $items])->assertJsonValidationErrors($field);
    })->with([
        'empty' => [[], 'items'],
        'text' => ['abc', 'items'],
        'zero' => [[['product_id' => 1, 'quantity' => 0]], 'items.0.quantity'],
        'negative' => [[['product_id' => 1, 'quantity' => -2]], 'items.0.quantity'],
        'same product twice' => [[['product_id' => 1, 'quantity' => 1], ['product_id' => 1, 'quantity' => 1]], 'items.0.product_id'],
        'too many lines' => [array_map(fn (int $id) => ['product_id' => $id, 'quantity' => 1], range(1, 51)), 'items'],
    ]);
});

describe('merge', function () {
    it('requires login', function () {
        $this->postJson('/api/v1/cart/merge', ['merge_id' => Str::uuid(), 'items' => guestItems([$this->first->id => 1])])
            ->assertUnauthorized();
    });

    it('adds quantities once even when the same merge is sent again', function () {
        $this->customer->cart()->firstOrCreate()->items()->create(['product_id' => $this->first->id, 'quantity' => 1]);
        $payload = ['merge_id' => (string) Str::uuid(), 'items' => guestItems([$this->first->id => 2, $this->second->id => 1])];

        foreach (range(1, 2) as $attempt) {
            $this->actingAs($this->customer, 'sanctum')
                ->postJson('/api/v1/cart/merge', $payload)
                ->assertOk()
                ->assertJsonPath('merge_id', $payload['merge_id'])
                ->assertJsonPath('conflicts', [])
                ->assertJsonPath('data.total_quantity', 4)
                ->assertJsonCount(2, 'data.items');
        }

        expect(cartQuantities($this->customer))->toBe([$this->first->id => 3, $this->second->id => 1]);
    });

    it('reports lines it cannot add in full and leaves them unchanged', function () {
        $this->customer->cart()->firstOrCreate()->items()->create(['product_id' => $this->first->id, 'quantity' => 9]);
        $this->second->update(['is_active' => false]);
        $third = Product::factory()->create(['stock' => 5]);

        $payload = ['merge_id' => (string) Str::uuid(), 'items' => guestItems([$this->first->id => 2, $this->second->id => 1, $third->id => 1, 999999 => 1])];
        $response = $this->actingAs($this->customer, 'sanctum')->postJson('/api/v1/cart/merge', $payload)->assertOk();

        expect($response->json('conflicts'))->toHaveCount(3)
            ->and($response->json('conflicts.0'))->toMatchArray(['product_id' => $this->first->id, 'reason' => 'stock', 'requested' => 2, 'in_cart' => 9, 'available' => 10])
            ->and($response->json('conflicts.1'))->toMatchArray(['reason' => 'inactive', 'available' => 0, 'slug' => null])
            ->and($response->json('conflicts.2'))->toMatchArray(['reason' => 'missing', 'name' => null]);
        expect(cartQuantities($this->customer))->toBe([$this->first->id => 9, $third->id => 1]);

        // Respons pertama bisa hilang di jalan, jadi laporan yang sama harus muncul lagi.
        expect($this->postJson('/api/v1/cart/merge', $payload)->json('conflicts'))->toBe($response->json('conflicts'));
    });

    it('keeps the same merge id separate for each account', function () {
        $other = User::factory()->create(['role_id' => $this->customer->role_id]);
        $payload = ['merge_id' => (string) Str::uuid(), 'items' => guestItems([$this->first->id => 1])];

        $this->actingAs($this->customer, 'sanctum')->postJson('/api/v1/cart/merge', $payload)->assertOk();
        expect(cartQuantities($other))->toBe([]);

        $this->actingAs($other, 'sanctum')->postJson('/api/v1/cart/merge', $payload)->assertOk();
        expect(cartQuantities($other))->toBe([$this->first->id => 1]);
        expect(cartQuantities($this->customer))->toBe([$this->first->id => 1]);
    });
});

it('shows a problem on an account cart when stock drops after the item was added', function () {
    $this->customer->cart()->firstOrCreate()->items()->create(['product_id' => $this->first->id, 'quantity' => 4]);
    $this->first->update(['stock' => 3]);

    $this->actingAs($this->customer, 'sanctum')
        ->getJson('/api/v1/cart')
        ->assertOk()
        ->assertJsonPath('data.items.0.issue.message', 'Stok hanya tersisa 3.');
});
