<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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

    public function paymentProof(Order $order)
    {
        Gate::authorize('view', $order);

        return $order->payment->proofResponse();
    }

    public function updateStatus(Request $request, Order $order)
    {
        Gate::authorize('update', $order);

        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'tracking_number' => ['nullable', 'required_if:status,shipped', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->orderService->changeStatus($order, OrderStatus::from($data['status']), $request->user(), $data['note'] ?? null, $data['tracking_number'] ?? null);
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Status pesanan berhasil diperbarui.');
    }

    public function verifyPayment(Request $request, Order $order)
    {
        Gate::authorize('update', $order);

        $data = $request->validate(['proof_version' => ['nullable', 'string']]);

        try {
            $this->orderService->verifyPayment($order, $request->user(), $data['proof_version'] ?? null);
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Pembayaran berhasil diverifikasi.');
    }

    public function rejectPayment(Request $request, Order $order)
    {
        Gate::authorize('update', $order);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:200'],
            'proof_version' => ['nullable', 'string'],
        ]);

        try {
            $this->orderService->rejectPayment($order, $request->user(), $data['reason'], $data['proof_version'] ?? null);
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Bukti pembayaran ditolak. Customer dapat mengunggah ulang.');
    }
}
