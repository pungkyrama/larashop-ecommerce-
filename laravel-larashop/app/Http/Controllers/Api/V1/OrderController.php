<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Enums\ReturnReason;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Services\OnlinePaymentService;
use App\Services\OrderService;
use App\Services\ReturnService;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orderService, protected OnlinePaymentService $onlinePayments) {}

    public function index(Request $request)
    {
        $request->validate(['status' => ['nullable', Rule::enum(OrderStatus::class)]]);

        $orders = $request->user()->orders()
            ->with(['items.product', 'items.variant.image', 'payment'])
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

        return new OrderResource($order->load(['items.product', 'items.variant.image', 'coupon', 'payment', 'latestPaymentAttempt', 'shipment', 'histories', 'returns.items.orderItem']));
    }

    public function pay(Request $request, Order $order)
    {
        Gate::authorize('pay', $order);

        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:50'],
            'account_name' => ['required', 'string', 'max:100'],
            'proof' => ['required', 'image', 'max:2048'],
        ]);

        $this->orderService->submitProof($order, $request->user(), $request->file('proof'), Arr::only($data, ['bank_name', 'account_name']));

        return $this->show($order)->additional(['message' => 'Bukti pembayaran berhasil diunggah.']);
    }

    public function payOnline(Order $order): JsonResponse
    {
        Gate::authorize('payOnline', $order);

        return response()->json(['data' => ['redirect_url' => $this->onlinePayments->open($order)]]);
    }

    public function checkOnlinePayment(Order $order)
    {
        Gate::authorize('view', $order);

        try {
            $this->onlinePayments->sync($order);
        } catch (HttpClientException $exception) {
            report($exception);

            throw ValidationException::withMessages(['payment' => 'Status pembayaran belum bisa diperiksa. Coba lagi sebentar lagi.']);
        }

        return $this->show($order->refresh());
    }

    public function paymentProof(Order $order)
    {
        Gate::authorize('view', $order);

        return $order->payment->proofResponse();
    }

    public function cancel(Request $request, Order $order)
    {
        Gate::authorize('cancel', $order);

        // Tagihannya ditutup dulu, supaya tidak bisa dibayar lagi. Jika ternyata sudah dibayar, pembatalan ditolak.
        $this->onlinePayments->close($order);
        $this->orderService->cancelByCustomer($order->refresh(), $request->user());

        return $this->show($order)->additional(['message' => 'Pesanan berhasil dibatalkan.']);
    }

    public function complete(Request $request, Order $order)
    {
        Gate::authorize('complete', $order);

        $this->orderService->changeStatus($order, OrderStatus::Completed, $request->user(), 'Pesanan diterima oleh pembeli');

        return $this->show($order)->additional(['message' => 'Terima kasih! Pesanan telah selesai.']);
    }

    public function requestReturn(Request $request, Order $order, ReturnService $returns)
    {
        Gate::authorize('requestReturn', $order);

        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'reason' => ['required', Rule::enum(ReturnReason::class)],
            'description' => ['required', 'string', 'max:1000'],
            'photos' => ['required', 'array', 'max:4'],
            'photos.*' => ['image', 'max:5120'],
            'bank_name' => ['required', 'string', 'max:50'],
            'account_number' => ['required', 'string', 'regex:/^[0-9 -]{5,30}$/'],
            'account_name' => ['required', 'string', 'max:100'],
        ], [
            'items.required' => 'Pilih paling sedikit satu barang.',
            'photos.required' => 'Unggah paling sedikit satu foto barang.',
            'photos.max' => 'Paling banyak empat foto.',
            'photos.*.image' => 'Berkas harus berupa foto JPG, PNG, atau WebP.',
            'photos.*.max' => 'Setiap foto paling besar 5 MB.',
            'account_number.regex' => 'Nomor rekening hanya berisi angka.',
        ], [
            'reason' => 'alasan', 'description' => 'keterangan', 'bank_name' => 'nama bank',
            'account_number' => 'nomor rekening', 'account_name' => 'nama pemilik rekening',
        ]);

        $return = $returns->request($order, Arr::except($data, 'photos'), array_values($request->file('photos')));

        return $this->show($order)->additional(['message' => "Retur {$return->number} berhasil diajukan."]);
    }

    public function cancelReturn(OrderReturn $return, ReturnService $returns)
    {
        Gate::authorize('cancel', $return);

        $returns->cancel($return);

        return $this->show($return->order)->additional(['message' => 'Pengajuan retur dibatalkan.']);
    }
}
