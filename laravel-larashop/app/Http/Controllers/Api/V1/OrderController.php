<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    use HandlesUploads;

    public function __construct(protected OrderService $orderService) {}

    public function index(Request $request)
    {
        $request->validate(['status' => ['nullable', Rule::enum(OrderStatus::class)]]);

        $orders = $request->user()->orders()
            ->with(['items.product'])
            ->withCount('items')
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    public function show(Order $order)
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load(['items.product', 'courier', 'coupon', 'payment', 'shipment', 'histories']));
    }

    public function pay(Request $request, Order $order)
    {
        Gate::authorize('pay', $order);

        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:50'],
            'account_name' => ['required', 'string', 'max:100'],
            'proof' => ['required', 'image', 'max:2048'],
        ]);

        $order->payment->update([
            'bank_name' => $data['bank_name'],
            'account_name' => $data['account_name'],
            'proof' => $this->uploadFile($request, 'proof', 'payments', $order->payment->proof),
            'status' => 'pending',
        ]);

        $order->histories()->create([
            'status' => $order->status,
            'user_id' => $request->user()->id,
            'note' => 'Bukti pembayaran diunggah, menunggu verifikasi admin',
        ]);

        return $this->show($order)->additional(['message' => 'Bukti pembayaran berhasil diunggah.']);
    }

    public function cancel(Request $request, Order $order)
    {
        Gate::authorize('cancel', $order);

        $this->orderService->changeStatus($order, OrderStatus::Cancelled, $request->user(), 'Dibatalkan oleh pembeli');

        return $this->show($order)->additional(['message' => 'Pesanan berhasil dibatalkan.']);
    }

    public function complete(Request $request, Order $order)
    {
        Gate::authorize('complete', $order);

        $this->orderService->changeStatus($order, OrderStatus::Completed, $request->user(), 'Pesanan diterima oleh pembeli');

        return $this->show($order)->additional(['message' => 'Terima kasih! Pesanan telah selesai.']);
    }
}
