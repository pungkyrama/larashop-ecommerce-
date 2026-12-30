<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Http\Controllers\Concerns\ReadsFilters;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\CsvExport;
use App\Services\OnlinePaymentService;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        $filters = $this->filters($request);
        $filtered = fn (): Builder => $this->filtered($filters);
        $listed = $this->listed($filters);

        return view('admin.orders.index', [
            'total' => (int) (clone $listed)->sum('total'),
            'orders' => $listed->with(['user', 'payment'])->withCount('items')->latest()->latest('id')->paginate(10)->withQueryString(),
            // Jumlah di setiap tab mengikuti filter yang sedang dipakai.
            'statusCounts' => $filtered()->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'soldCount' => $filtered()->sold()->count(),
            'status' => $filters['status'],
            'filters' => $filters,
            'paymentStates' => self::PAYMENT_STATES,
        ]);
    }

    /**
     * Isi daftar yang sedang disaring, tanpa kontak dan alamat pelanggan.
     */
    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('export-reports');

        $filters = $this->filters($request);
        Log::notice('Laporan pesanan diunduh', ['user_id' => $request->user()->id, 'filter' => array_filter(Arr::except($filters, 'search'))]);

        $orders = $this->listed($filters)
            ->with(['user:id,name', 'payment:id,order_id,method'])
            ->withSum(['returns as refunded' => fn (Builder $returns) => $returns->where('status', ReturnStatus::Refunded)], 'refund_amount')
            ->lazyByIdDesc();

        return CsvExport::download(
            'pesanan-'.now()->format('Y-m-d-His').'.csv',
            ['Invoice', 'Dibuat', 'Dibayar', 'Status', 'Pelanggan', 'Cara bayar', 'Subtotal', 'Diskon', 'Ongkir', 'Total', 'Dana retur'],
            $orders->map(fn (Order $order) => [
                $order->invoice_number,
                $order->created_at->format('Y-m-d H:i'),
                $order->paid_at?->format('Y-m-d H:i'),
                $order->status->label(),
                $order->user->name,
                $order->payment?->method === 'midtrans' ? 'Online' : 'Transfer bank',
                $order->subtotal,
                $order->discount,
                $order->shipping_cost,
                $order->total,
                (int) $order->refunded,
            ]),
        );
    }

    /**
     * @return array{status:string|null, search:string|null, payment:string|null, date_by:string, from:Carbon|null, to:Carbon|null}
     */
    private function filters(Request $request): array
    {
        return [
            'status' => $this->choiceFilter($request, 'status', ['sold', ...array_column(OrderStatus::cases(), 'value')]),
            'search' => $this->textFilter($request, 'search'),
            'payment' => $this->choiceFilter($request, 'payment', array_keys(self::PAYMENT_STATES)),
            'date_by' => $this->choiceFilter($request, 'date_by', ['created_at', 'paid_at'], 'created_at'),
            'from' => $this->dateFilter($request, 'from'),
            'to' => $this->dateFilter($request, 'to'),
        ];
    }

    /**
     * Semua filter selain status.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Order>
     */
    private function filtered(array $filters): Builder
    {
        return Order::query()
            ->betweenDates($filters['from'], $filters['to'], $filters['date_by'])
            ->when($filters['payment'], fn (Builder $query, string $state) => $query->paymentState($state))
            ->when($filters['search'], function (Builder $query, string $search) {
                $keyword = $this->likeKeyword($search);

                $query->where(fn (Builder $q) => $q->whereRaw("invoice_number like ? escape '!'", [$keyword])
                    ->orWhereHas('user', fn (Builder $user) => $user->whereRaw("name like ? escape '!'", [$keyword])));
            });
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Order>
     */
    private function listed(array $filters): Builder
    {
        $status = $filters['status'];

        return $this->filtered($filters)
            ->when($status === 'sold', fn (Builder $query) => $query->sold())
            ->when($status && $status !== 'sold', fn (Builder $query) => $query->where('status', $status));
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
