<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(protected OrderService $orderService) {}

    public function checkCoupon(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string']]);

        $cart = $request->user()->cart()->firstOrCreate()->load('items.product');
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
        ]);

        $order = $this->orderService->checkout($request->user(), $data);

        return (new OrderResource($order->load(['items.product', 'courier', 'coupon', 'payment', 'shipment', 'histories'])))
            ->additional(['message' => 'Pesanan berhasil dibuat. Silakan lakukan pembayaran.'])
            ->response()
            ->setStatusCode(201);
    }
}
