<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CartResource;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index(Request $request)
    {
        return new CartResource($this->cart($request));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $product = Product::active()->findOrFail($data['product_id']);
        $cart = $request->user()->cart()->firstOrCreate();

        $item = $cart->items()->firstOrNew(['product_id' => $product->id]);
        $quantity = $item->quantity + $data['quantity'];

        $this->ensureStock($product, $quantity);

        $item->quantity = $quantity;
        $item->save();

        return (new CartResource($this->cart($request)))
            ->additional(['message' => "{$product->name} ditambahkan ke keranjang."]);
    }

    public function update(Request $request, CartItem $item)
    {
        $this->authorizeItem($request, $item);

        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1']]);

        $this->ensureStock($item->product, $data['quantity']);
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

    protected function ensureStock(Product $product, int $quantity): void
    {
        if ($quantity > $product->stock) {
            throw ValidationException::withMessages([
                'quantity' => "Stok {$product->name} hanya tersisa {$product->stock}.",
            ]);
        }
    }
}
