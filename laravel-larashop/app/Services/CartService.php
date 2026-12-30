<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    /**
     * @throws ValidationException jika barang tidak dijual, varian belum dipilih, atau stok kurang
     */
    public function add(User $user, int $productId, ?int $variantId, int $quantity): CartItem
    {
        return $this->withLockedCart($user, function (Cart $cart) use ($productId, $variantId, $quantity) {
            $item = $cart->items()->firstOrNew(['product_id' => $productId, 'variant_id' => $variantId]);
            $item->quantity += $quantity;

            $this->ensureOrderable($item);
            $item->save();

            return $item;
        });
    }

    public function ensureOrderable(CartItem $item): void
    {
        $issue = $item->issue();

        if ($issue && $issue['code'] !== 'stock') {
            throw ValidationException::withMessages($issue['code'] === 'variant'
                ? ['variant_id' => $issue['message']]
                : ['product_id' => 'Produk ini sedang tidak dijual.']);
        }

        $this->ensureStock($item);
    }

    public function ensureStock(CartItem $item): void
    {
        if ($item->quantity > $item->available()) {
            throw ValidationException::withMessages([
                'quantity' => "Stok {$item->name()} hanya tersisa {$item->available()}.",
            ]);
        }
    }

    /**
     * Keranjang tamu yang tidak disimpan. Nama, harga, dan stok dibaca dari database, bukan dari kiriman browser.
     *
     * @param  list<array{product_id:int, variant_id?:int|null, quantity:int}>  $items
     */
    public function preview(array $items): Cart
    {
        return (new Cart)->setRelation('items', $this->lines($items));
    }

    /**
     * Gabungkan keranjang tamu ke keranjang akun. Barang yang tidak bisa ditambahkan utuh tidak diubah, tetapi dilaporkan.
     *
     * @param  list<array{product_id:int, variant_id?:int|null, quantity:int}>  $items
     * @return list<array<string, mixed>>
     */
    public function merge(User $user, string $mergeId, array $items): array
    {
        return $this->withLockedCart($user, function (Cart $cart) use ($user, $mergeId, $items) {
            if ($merged = $user->cartMerges()->where('merge_id', $mergeId)->first()) {
                return $merged->conflicts;
            }

            $current = $cart->items()->get()->keyBy(fn (CartItem $line) => CartItem::lineKey($line->product_id, $line->variant_id));
            $conflicts = [];

            foreach ($this->lines($items) as $line) {
                $requested = $line->quantity;
                $existing = $current->get(CartItem::lineKey($line->product_id, $line->variant_id));
                $line->quantity += $existing->quantity ?? 0;

                if ($issue = $line->issue()) {
                    $conflicts[] = $this->conflict($line, $issue['code'], $requested, $existing->quantity ?? 0);

                    continue;
                }

                $existing ? $existing->update(['quantity' => $line->quantity]) : $cart->items()->save($line);
            }

            $user->cartMerges()->create(['merge_id' => $mergeId, 'conflicts' => $conflicts]);

            return $conflicts;
        });
    }

    /**
     * Masukkan lagi isi satu pesanan ke keranjang, dengan harga dan stok sekarang.
     *
     * Jumlah di keranjang dijadikan paling sedikit sebanyak di pesanan, jadi menekan tombolnya dua kali tidak menggandakan barang.
     *
     * @return array{ready:int, conflicts:list<array<string, mixed>>}
     */
    public function reorder(User $user, Order $order): array
    {
        return $this->withLockedCart($user, function (Cart $cart) use ($order) {
            $current = $cart->items()->get()->keyBy(fn (CartItem $line) => CartItem::lineKey($line->product_id, $line->variant_id));
            $conflicts = [];
            $ready = 0;

            foreach ($order->items()->with(['product', 'variant.image'])->get() as $item) {
                $existing = $item->product_id ? $current->get(CartItem::lineKey($item->product_id, $item->variant_id)) : null;

                if ($existing && $existing->quantity >= $item->quantity) {
                    $ready++;

                    continue;
                }

                $line = (new CartItem($item->only(['product_id', 'variant_id', 'quantity'])))
                    ->setRelation('product', $item->product)
                    ->setRelation('variant', $item->variant);
                // Varian yang dipesan dulu sudah dihapus. Jangan diganti diam-diam dengan barang tanpa varian.
                $reason = $line->issue()['code'] ?? ($item->variant_options && ! $item->variant ? 'variant' : null);

                if ($reason) {
                    $conflicts[] = [
                        ...$this->conflict($line, $reason, $item->quantity, $existing->quantity ?? 0),
                        'name' => $item->product_name,
                        'variant_label' => $item->variant_label,
                    ];

                    continue;
                }

                $existing ? $existing->update(['quantity' => $item->quantity]) : $cart->items()->save($line);
                $ready++;
            }

            return ['ready' => $ready, 'conflicts' => $conflicts];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function conflict(CartItem $line, string $reason, int $requested, int $inCart): array
    {
        return [
            'product_id' => $line->product_id,
            'variant_id' => $line->variant_id,
            'name' => $line->product?->name,
            'variant_label' => $line->variant?->label,
            'slug' => $line->product?->is_active ? $line->product->slug : null,
            'thumbnail_url' => $line->thumbnailUrl(),
            'reason' => $reason,
            'requested' => $requested,
            'in_cart' => $inCart,
            'available' => $reason === 'stock' ? $line->available() : 0,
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

        return DB::transaction(fn () => $callback(Cart::lockForUpdate()->findOrFail($cartId)), OrderService::ATTEMPTS);
    }

    /**
     * Baris keranjang yang belum disimpan, lengkap dengan produk dan variannya.
     *
     * @param  list<array{product_id:int, variant_id?:int|null, quantity:int}>  $items
     * @return Collection<int, CartItem>
     */
    private function lines(array $items): Collection
    {
        return (new Collection($items))
            ->map(fn (array $item) => new CartItem(['product_id' => (int) $item['product_id'], 'variant_id' => $item['variant_id'] ?? null, 'quantity' => (int) $item['quantity']]))
            ->load(['product', 'variant.image']);
    }
}
