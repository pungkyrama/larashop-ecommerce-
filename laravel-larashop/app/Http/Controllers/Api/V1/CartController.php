<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CartResource;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;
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
            'quantity' => ['required', 'integer', 'min:1', 'max:9999'],
        ]);

        $product = Product::active()->find($data['product_id'])
            ?? throw ValidationException::withMessages(['product_id' => 'Produk ini sedang tidak dijual.']);
        $this->cartService->add($request->user(), $product, $data['quantity']);

        return (new CartResource($this->cart($request)))
            ->additional(['message' => "{$product->name} ditambahkan ke keranjang."]);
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

    public function update(Request $request, CartItem $item)
    {
        $this->authorizeItem($request, $item);

        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:9999']]);

        $this->cartService->ensureStock($item->product, $data['quantity']);
        $item->update($data);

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
        return $request->user()->cart()->firstOrCreate()->load('items.product');
    }

    protected function authorizeItem(Request $request, CartItem $item): void
    {
        abort_unless($item->cart->user_id === $request->user()->id, 403, 'Item ini bukan milik Anda.');
    }

    /**
     * @return list<array{product_id:int, quantity:int}>
     */
    protected function guestItems(Request $request): array
    {
        return $request->validate([
            'items' => ['required', 'list', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:9999'],
        ])['items'];
    }
}
