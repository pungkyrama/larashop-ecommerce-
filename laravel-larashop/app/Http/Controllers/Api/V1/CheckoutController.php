<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(protected OrderService $orderService, protected CartService $cartService) {}

    public function checkCoupon(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string'],
            ...$this->directRules(),
        ]);

        $cart = isset($data['direct'])
            ? $this->cartService->preview([$data['direct']])
            : $request->user()->cart()->firstOrCreate()->load(['items.product', 'items.variant']);
        [$coupon, $discount] = $this->orderService->resolveCoupon($request->user(), $data['code'], $cart->subtotal());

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
            ...$this->directRules(),
        ]);

        $order = $this->orderService->checkout($request->user(), $data);

        return (new OrderResource($order->load(['items.product', 'items.variant.image', 'courier', 'coupon', 'payment', 'shipment', 'histories'])))
            ->additional(['message' => 'Pesanan berhasil dibuat. Silakan lakukan pembayaran.'])
            ->response()
            ->setStatusCode(201);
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
