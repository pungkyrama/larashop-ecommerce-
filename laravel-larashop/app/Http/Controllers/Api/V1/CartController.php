<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CartResource;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function __construct(protected CartService $cartService) {}

    public function index(Request $request)
    {
        return new CartResource($this->cart($request));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:9999'],
        ]);

        $item = $this->cartService->add($request->user(), $data['product_id'], $data['variant_id'] ?? null, $data['quantity']);

        return (new CartResource($this->cart($request)))
            ->additional(['message' => "{$item->name()} ditambahkan ke keranjang."]);
    }

    /**
     * Isi keranjang tamu. Tidak menyimpan apa pun.
     */
    public function preview(Request $request)
    {
        return new CartResource($this->cartService->preview($this->guestItems($request)));
    }

    /**
     * Gabungkan keranjang tamu setelah login. Aman dikirim ulang dengan merge_id yang sama.
     */
    public function merge(Request $request)
    {
        $mergeId = $request->validate(['merge_id' => ['required', 'uuid']])['merge_id'];
        $conflicts = $this->cartService->merge($request->user(), $mergeId, $this->guestItems($request));

        return (new CartResource($this->cart($request)))
            ->additional(['merge_id' => $mergeId, 'conflicts' => $conflicts]);
    }

    /**
     * "Beli lagi". Barang yang tidak bisa ditambahkan dilaporkan, bukan diam-diam dilewati.
     */
    public function reorder(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        ['ready' => $ready, 'conflicts' => $conflicts] = $this->cartService->reorder($request->user(), $order);

        return (new CartResource($this->cart($request)))->additional([
            'conflicts' => $conflicts,
            'message' => match (true) {
                $conflicts === [] => 'Barang dari pesanan ini sudah ada di keranjang.',
                $ready === 0 => 'Barang dari pesanan ini belum bisa ditambahkan. Lihat alasannya di keranjang.',
                default => 'Sebagian barang sudah ada di keranjang. Periksa yang belum bisa ditambahkan.',
            },
        ]);
    }

    public function update(Request $request, CartItem $item)
    {
        $this->authorizeItem($request, $item);

        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:9999']]);

        $this->cartService->ensureStock($item->fill($data));
        $item->save();

        return new CartResource($this->cart($request));
    }

    public function destroy(Request $request, CartItem $item)
    {
        $this->authorizeItem($request, $item);

        $item->delete();

        return new CartResource($this->cart($request));
    }

    protected function cart(Request $request): Cart
    {
        return $request->user()->cart()->firstOrCreate()->load(['items.product', 'items.variant.image']);
    }

    protected function authorizeItem(Request $request, CartItem $item): void
    {
        abort_unless($item->cart->user_id === $request->user()->id, 403, 'Item ini bukan milik Anda.');
    }

    /**
     * @return list<array{product_id:int, variant_id?:int|null, quantity:int}>
     */
    protected function guestItems(Request $request): array
    {
        $items = $request->validate([
            'items' => ['required', 'list', 'max:50'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.variant_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:9999'],
        ])['items'];

        // Produk yang sama boleh muncul lagi hanya jika variannya berbeda.
        $repeated = collect($items)
            ->groupBy(fn (array $item) => CartItem::lineKey((int) $item['product_id'], $item['variant_id'] ?? null), preserveKeys: true)
            ->filter(fn (Collection $group) => $group->count() > 1)
            ->flatMap(fn (Collection $group) => $group->keys());

        if ($repeated->isNotEmpty()) {
            throw ValidationException::withMessages(
                $repeated->mapWithKeys(fn (int $index) => ["items.{$index}.product_id" => 'Barang ini dikirim lebih dari sekali.'])->all()
            );
        }

        return $items;
    }
}
