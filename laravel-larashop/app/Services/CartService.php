<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function add(User $user, Product $product, int $quantity): void
    {
        $this->withLockedCart($user, function (Cart $cart) use ($product, $quantity) {
            $item = $cart->items()->firstOrNew(['product_id' => $product->id]);
            $item->quantity += $quantity;

            $this->ensureStock($product, $item->quantity);
            $item->save();
        });
    }

    public function ensureStock(Product $product, int $quantity): void
    {
        if ($quantity > $product->stock) {
            throw ValidationException::withMessages([
                'quantity' => "Stok {$product->name} hanya tersisa {$product->stock}.",
            ]);
        }
    }

    /**
     * Keranjang tamu yang tidak disimpan. Nama, harga, dan stok dibaca dari database, bukan dari kiriman browser.
     *
     * @param  list<array{product_id:int, quantity:int}>  $items
     */
    public function preview(array $items): Cart
    {
        $products = $this->products($items);

        return (new Cart)->setRelation('items', collect($items)->map(
            fn (array $item) => (new CartItem($item))->setRelation('product', $products->get($item['product_id']))
        ));
    }

    /**
     * Gabungkan keranjang tamu ke keranjang akun. Barang yang tidak bisa ditambahkan utuh tidak diubah, tetapi dilaporkan.
     *
     * @param  list<array{product_id:int, quantity:int}>  $items
     * @return list<array<string, mixed>>
     */
    public function merge(User $user, string $mergeId, array $items): array
    {
        return $this->withLockedCart($user, function (Cart $cart) use ($user, $mergeId, $items) {
            if ($merged = $user->cartMerges()->where('merge_id', $mergeId)->first()) {
                return $merged->conflicts;
            }

            $products = $this->products($items);
            $lines = $cart->items()->get()->keyBy('product_id');
            $conflicts = [];

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);
                $line = $lines->get($item['product_id']) ?? $cart->items()->make(['product_id' => $item['product_id'], 'quantity' => 0]);
                $quantity = $line->quantity + $item['quantity'];

                if (! $product?->is_active || $quantity > $product->stock) {
                    $conflicts[] = $this->conflict($product, $item, $line->quantity);

                    continue;
                }

                $line->quantity = $quantity;
                $line->save();
            }

            $user->cartMerges()->create(['merge_id' => $mergeId, 'conflicts' => $conflicts]);

            return $conflicts;
        });
    }

    /**
     * @param  array{product_id:int, quantity:int}  $item
     * @return array<string, mixed>
     */
    private function conflict(?Product $product, array $item, int $inCart): array
    {
        return [
            'product_id' => $item['product_id'],
            'name' => $product?->name,
            'slug' => $product?->is_active ? $product->slug : null,
            'thumbnail_url' => $product?->thumbnail_url,
            'reason' => match (true) {
                ! $product => 'missing',
                ! $product->is_active => 'inactive',
                default => 'stock',
            },
            'requested' => $item['quantity'],
            'in_cart' => $inCart,
            'available' => $product?->is_active ? $product->stock : 0,
        ];
    }

    /**
     * Kunci dulu baru baca isinya, supaya dua permintaan bersamaan melihat hasil satu sama lain.
     *
     * @template T
     *
     * @param  callable(Cart): T  $callback
     * @return T
     */
    private function withLockedCart(User $user, callable $callback): mixed
    {
        $cartId = $user->cart()->firstOrCreate()->id;

        return DB::transaction(fn () => $callback(Cart::lockForUpdate()->findOrFail($cartId)));
    }

    /**
     * @param  list<array{product_id:int, quantity:int}>  $items
     * @return Collection<int, Product>
     */
    private function products(array $items): Collection
    {
        return Product::whereKey(array_column($items, 'product_id'))->get()->keyBy('id');
    }
}
