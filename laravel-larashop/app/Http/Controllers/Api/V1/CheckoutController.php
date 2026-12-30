<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Cart;
use App\Models\CartItem;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(protected OrderService $orderService, protected CartService $cartService, protected ShippingService $shipping) {}

    /**
     * Ongkir semua layanan untuk satu alamat dan barang yang akan dipesan.
     */
    public function shippingQuotes(Request $request): JsonResponse
    {
        $data = $request->validate([
            'address_id' => ['required', 'integer'],
            ...$this->directRules(),
        ]);

        $address = $request->user()->addresses()->findOrFail($data['address_id']);
        $cart = $this->itemsToOrder($request, $data);

        if ($cart->items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Keranjang belanja masih kosong.']);
        }

        $grams = $cart->items->sum(fn (CartItem $item) => $item->unitWeight() * $item->quantity);

        return response()->json([
            'data' => [
                'origin' => config('shop.shipping_origin.city'),
                'zone' => $this->shipping->zone($address)->label(),
                'weight' => $grams,
                'kilograms' => ShippingService::kilograms($grams),
                'options' => $this->shipping->quotes($address, $grams),
            ],
        ]);
    }

    public function checkCoupon(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string'],
            ...$this->directRules(),
        ]);

        [$coupon, $discount] = $this->orderService->resolveCoupon($request->user(), $data['code'], $this->itemsToOrder($request, $data)->subtotal());

        return response()->json([
            'message' => 'Kupon berhasil dipakai.',
            'data' => [
                'code' => $coupon->code,
                'description' => $coupon->description,
                'discount' => $discount,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'address_id' => ['required', 'integer'],
            'courier_id' => ['required', 'integer'],
            'coupon_code' => ['nullable', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
            'checkout_id' => ['nullable', 'uuid'],
            'total' => ['nullable', 'integer'],
            ...$this->directRules(),
        ]);

        $order = $this->orderService->checkout($request->user(), $data);

        return (new OrderResource($order->load(['items.product', 'items.variant.image', 'coupon', 'payment', 'latestPaymentAttempt', 'shipment', 'histories'])))
            ->additional(['message' => 'Pesanan berhasil dibuat. Silakan lakukan pembayaran.'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * @param  array{direct?:array{product_id:int, variant_id?:int|null, quantity:int}|null}  $data
     */
    private function itemsToOrder(Request $request, array $data): Cart
    {
        return isset($data['direct'])
            ? $this->cartService->preview([$data['direct']])
            : $request->user()->cart()->firstOrCreate()->load(['items.product', 'items.variant']);
    }

    /**
     * "direct" dipakai tombol Beli Langsung: satu barang, tanpa menyentuh keranjang.
     *
     * @return array<string, list<string>>
     */
    private function directRules(): array
    {
        return [
            'direct' => ['nullable', 'array:product_id,variant_id,quantity'],
            'direct.product_id' => ['required_with:direct', 'integer', 'exists:products,id'],
            'direct.variant_id' => ['nullable', 'integer'],
            'direct.quantity' => ['required_with:direct', 'integer', 'min:1', 'max:9999'],
        ];
    }
}
