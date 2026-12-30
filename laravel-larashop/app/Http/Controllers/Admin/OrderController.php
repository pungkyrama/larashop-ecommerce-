<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Concerns\ReadsFilters;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OnlinePaymentService;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    use ReadsFilters;

    public const PAYMENT_STATES = [
        'review' => 'Menunggu diperiksa',
        'attention' => 'Online perlu ditindak',
        'unpaid' => 'Belum ada bukti',
        'rejected' => 'Bukti ditolak',
        'verified' => 'Terverifikasi',
    ];

    public function __construct(protected OrderService $orderService, protected OnlinePaymentService $onlinePayments) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Order::class);

        $filters = [
            'search' => $this->textFilter($request, 'search'),
            'payment' => $this->choiceFilter($request, 'payment', array_keys(self::PAYMENT_STATES)),
            'date_by' => $this->choiceFilter($request, 'date_by', ['created_at', 'paid_at'], 'created_at'),
            'from' => $this->dateFilter($request, 'from'),
            'to' => $this->dateFilter($request, 'to'),
        ];
        $status = $this->choiceFilter($request, 'status', ['sold', ...array_column(OrderStatus::cases(), 'value')]);

        $filtered = fn (): Builder => Order::query()
            ->betweenDates($filters['from'], $filters['to'], $filters['date_by'])
            ->when($filters['payment'], fn (Builder $query, string $state) => $query->paymentState($state))
            ->when($filters['search'], function (Builder $query, string $search) {
                $keyword = $this->likeKeyword($search);

                $query->where(fn (Builder $q) => $q->whereRaw("invoice_number like ? escape '!'", [$keyword])
                    ->orWhereHas('user', fn (Builder $user) => $user->whereRaw("name like ? escape '!'", [$keyword])));
            });

        $listed = $filtered()
            ->when($status === 'sold', fn (Builder $query) => $query->sold())
            ->when($status && $status !== 'sold', fn (Builder $query) => $query->where('status', $status));

        return view('admin.orders.index', [
            'total' => (int) (clone $listed)->sum('total'),
            'orders' => $listed->with(['user', 'payment'])->withCount('items')->latest()->latest('id')->paginate(10)->withQueryString(),
            // Jumlah di setiap tab mengikuti filter yang sedang dipakai.
            'statusCounts' => $filtered()->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'soldCount' => $filtered()->sold()->count(),
            'status' => $status,
            'filters' => $filters,
            'paymentStates' => self::PAYMENT_STATES,
        ]);
    }

    public function show(Order $order)
    {
        Gate::authorize('view', $order);

        $order->load(['user', 'items.product', 'items.variant.image', 'coupon', 'payment.verifier', 'paymentAttempts.resolver', 'shipment', 'histories.user', 'returns.items.orderItem', 'returns.reviewer', 'returns.receiver', 'returns.refunder']);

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

        if ($order->isPending() && $data['status'] === OrderStatus::Cancelled->value) {
            $this->onlinePayments->close($order);

            if (! $order->refresh()->isPending()) {
                return back()->with('error', 'Pesanan ini baru saja dibayar online, jadi belum dibatalkan. Periksa lagi sebelum melanjutkan.');
            }
        }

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

        // Tagihan online yang masih terbuka ditutup, supaya pesanan ini tidak dibayar dua kali.
        $this->onlinePayments->close($order);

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
