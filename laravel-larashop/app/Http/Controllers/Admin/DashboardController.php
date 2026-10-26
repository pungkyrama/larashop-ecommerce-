<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $paidStatuses = [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed];

        $stats = [
            'revenue' => Order::whereIn('status', $paidStatuses)->sum('total'),
            'orders' => Order::count(),
            'pending_orders' => Order::where('status', OrderStatus::Pending)->count(),
            'products' => Product::count(),
            'low_stock' => Product::lowStock()->count(),
            'customers' => User::whereRelation('role', 'slug', Role::CUSTOMER)->count(),
        ];

        $sales = Order::whereIn('status', $paidStatuses)
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('DATE(created_at) as date, SUM(total) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        $chart = collect(range(6, 0))->map(function (int $daysAgo) use ($sales) {
            $date = now()->subDays($daysAgo);

            return [
                'label' => $date->translatedFormat('D'),
                'total' => (int) ($sales[$date->toDateString()] ?? 0),
            ];
        });

        $recentOrders = Order::with('user')->latest()->take(6)->get();
        $lowStockProducts = Product::lowStock()->orderBy('stock')->take(5)->get();
        $topProducts = OrderItem::selectRaw('product_name, SUM(quantity) as sold')
            ->groupBy('product_name')
            ->orderByDesc('sold')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'chart', 'recentOrders', 'lowStockProducts', 'topProducts'));
    }
}
