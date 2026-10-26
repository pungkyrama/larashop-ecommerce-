<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orderService) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Order::class);

        $orders = Order::with(['user', 'payment'])
            ->withCount('items')
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->when($request->search, function ($query, $search) {
                $query->where(fn ($q) => $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereRelation('user', 'name', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $statusCounts = Order::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.orders.index', compact('orders', 'statusCounts'));
    }

    public function show(Order $order)
    {
        Gate::authorize('view', $order);

        $order->load(['user', 'items.product', 'courier', 'coupon', 'payment.verifier', 'shipment', 'histories.user']);

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        Gate::authorize('update', $order);

        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'tracking_number' => ['nullable', 'required_if:status,shipped', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $status = OrderStatus::from($data['status']);

        if (! $order->status->canTransitionTo($status)) {
            return back()->with('error', "Status tidak bisa diubah dari {$order->status->label()} ke {$status->label()}.");
        }

        $this->orderService->changeStatus($order, $status, $request->user(), $data['note'] ?? null, $data['tracking_number'] ?? null);

        return back()->with('success', 'Status pesanan berhasil diperbarui.');
    }

    public function verifyPayment(Request $request, Order $order)
    {
        Gate::authorize('update', $order);

        if (! $order->isPending() || blank($order->payment?->proof)) {
            return back()->with('error', 'Pembayaran ini tidak dapat diverifikasi.');
        }

        $this->orderService->verifyPayment($order, $request->user());

        return back()->with('success', 'Pembayaran berhasil diverifikasi.');
    }

    public function rejectPayment(Request $request, Order $order)
    {
        Gate::authorize('update', $order);

        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $this->orderService->rejectPayment($order, $request->user(), $data['reason']);

        return back()->with('success', 'Bukti pembayaran ditolak. Customer dapat mengunggah ulang.');
    }
}
