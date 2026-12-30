<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Concerns\ReadsFilters;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturn;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\CsvExport;
use App\Services\SalesReport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    use ReadsFilters;

    private const RANGES = ['today' => 'Hari Ini', '7' => '7 Hari Terakhir', '30' => '30 Hari Terakhir', '90' => '90 Hari Terakhir', 'month' => 'Bulan Ini'];

    public function __invoke(Request $request)
    {
        [$range, $from, $to] = $this->range($request);
        $report = new SalesReport($from, $to);

        return view('admin.dashboard', [
            'ranges' => self::RANGES,
            'range' => $range,
            'from' => $from,
            'to' => $to,
            'title' => self::RANGES[$range] ?? $from->translatedFormat('j M Y').' – '.$to->translatedFormat('j M Y'),
            'revenue' => $report->revenue(),
            'refundable' => $report->paidThenCancelled(),
            'refunds' => $report->refunds(),
            'openReturns' => OrderReturn::needsAction()->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'series' => $report->series(),
            'orderGroups' => $report->orderGroups(),
            'topProducts' => $report->topProducts(),
            'customers' => [
                'registered' => User::whereRelation('role', 'slug', Role::CUSTOMER)->count(),
                'new' => $report->newCustomers(),
            ],
            'stock' => [
                'out' => Product::stockItems()->stockItemOnSale()->stockItemState('out')->count(),
                'low' => Product::stockItems()->stockItemOnSale()->stockItemState('low')->count(),
            ],
            'waitingProofs' => Order::with(['user', 'payment'])
                ->paymentState('review')
                ->orderBy(Payment::select('proof_uploaded_at')->whereColumn('order_id', 'orders.id'))
                ->take(5)
                ->get(),
            'waitingProofsCount' => Order::paymentState('review')->count(),
            'toShip' => Order::with('user')->whereIn('status', [OrderStatus::Paid, OrderStatus::Processing])->orderBy('paid_at')->take(5)->get(),
            'toShipCount' => Order::whereIn('status', [OrderStatus::Paid, OrderStatus::Processing])->count(),
            'lowStockItems' => Product::stockItems()
                ->stockItemOnSale()
                ->withCasts(['variant_options' => 'array', 'stock_left' => 'integer'])
                ->stockItemState('short')
                ->orderBy('stock_left')
                ->orderBy('products.name')
                ->orderBy('product_variants.sort_order')
                ->take(5)
                ->get(),
            'recentOrders' => Order::with('user')->latest()->latest('id')->take(6)->get(),
        ]);
    }

    /**
     * Semua produk yang terjual dalam rentang yang sama dengan dashboard.
     */
    public function exportProducts(Request $request): StreamedResponse
    {
        Gate::authorize('export-reports');

        [, $from, $to] = $this->range($request);
        $dates = $from->toDateString().'-sampai-'.$to->toDateString();
        Log::notice('Laporan produk terjual diunduh', ['user_id' => $request->user()->id, 'rentang' => $dates]);

        return CsvExport::download(
            "produk-terjual-{$dates}.csv",
            ['Produk', 'SKU', 'Terjual', 'Nilai penjualan sebelum diskon'],
            (new SalesReport($from, $to))->topProducts(null)->map(fn (OrderItem $item) => [
                $item->product?->name ?? $item->product_name,
                $item->product?->sku ?? 'Produk sudah dihapus',
                (int) $item->sold,
                (int) $item->revenue,
            ]),
        );
    }

    /**
     * @return array{0:string, 1:Carbon, 2:Carbon}
     */
    private function range(Request $request): array
    {
        $from = $this->dateFilter($request, 'from');
        $to = $this->dateFilter($request, 'to');

        if ($from && $to) {
            [$from, $to] = $from->gt($to) ? [$to, $from] : [$from, $to];

            // Paling panjang satu tahun, supaya grafiknya tetap terbaca.
            return ['custom', $from->max($to->copy()->subYear()->addDay()), $to];
        }

        $range = $this->choiceFilter($request, 'range', array_map('strval', array_keys(self::RANGES)), '7');
        $today = today();

        return [$range, match ($range) {
            'today' => $today->copy(),
            'month' => $today->copy()->startOfMonth(),
            default => $today->copy()->subDays((int) $range - 1),
        }, $today];
    }
}
