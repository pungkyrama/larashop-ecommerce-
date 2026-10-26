<x-layouts.admin title="Dashboard">
    <x-page-header title="Selamat datang, {{ auth()->user()->name }} 👋" description="Ringkasan performa toko Anda hari ini." />

    {{-- Kartu statistik --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Total Pendapatan" :value="rupiah($stats['revenue'])" icon="wallet" color="green" hint="Dari pesanan yang sudah dibayar" />
        <x-stat-card label="Total Pesanan" :value="$stats['orders']" icon="receipt" hint="{{ $stats['pending_orders'] }} menunggu pembayaran" />
        <x-stat-card label="Produk" :value="$stats['products']" icon="package" color="yellow" hint="{{ $stats['low_stock'] }} produk stok menipis" />
        <x-stat-card label="Pelanggan" :value="$stats['customers']" icon="users" color="blue" hint="Customer terdaftar" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Grafik batang sederhana (tanpa library) --}}
        <div class="card p-6 lg:col-span-2">
            <h3 class="font-semibold">Penjualan 7 Hari Terakhir</h3>
            <p class="text-sm text-slate-500">Total {{ rupiah($chart->sum('total')) }}</p>

            @php $max = max($chart->max('total'), 1); @endphp
            <div class="mt-6 flex h-56 items-end gap-3">
                @foreach ($chart as $day)
                    <div class="group flex flex-1 flex-col items-center gap-2">
                        <span class="text-[10px] text-slate-400 opacity-0 transition group-hover:opacity-100">{{ rupiah($day['total']) }}</span>
                        <div class="w-full rounded-t-lg bg-indigo-500/90 transition group-hover:bg-indigo-600"
                            style="height: {{ max(($day['total'] / $max) * 180, 4) }}px"></div>
                        <span class="text-xs text-slate-500">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Produk terlaris --}}
        <div class="card p-6">
            <h3 class="font-semibold">Produk Terlaris</h3>
            <ul class="mt-4 space-y-4">
                @forelse ($topProducts as $index => $item)
                    <li class="flex items-center gap-3">
                        <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-slate-100 text-xs font-semibold text-slate-600">#{{ $index + 1 }}</span>
                        <p class="flex-1 truncate text-sm font-medium">{{ $item->product_name }}</p>
                        <span class="text-sm text-slate-500">{{ $item->sold }} terjual</span>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Belum ada penjualan.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Pesanan terbaru --}}
        <div class="card overflow-hidden lg:col-span-2">
            <div class="flex items-center justify-between px-6 py-4">
                <h3 class="font-semibold">Pesanan Terbaru</h3>
                <a href="{{ route('admin.orders.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Lihat semua</a>
            </div>
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr><th>Invoice</th><th>Customer</th><th>Total</th><th>Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($recentOrders as $order)
                            <tr>
                                <td><a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-indigo-600 hover:underline">{{ $order->invoice_number }}</a></td>
                                <td>{{ $order->user->name }}</td>
                                <td>{{ rupiah($order->total) }}</td>
                                <td><x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Stok menipis --}}
        <div class="card p-6">
            <h3 class="font-semibold">Stok Menipis</h3>
            <ul class="mt-4 divide-y divide-slate-100">
                @forelse ($lowStockProducts as $product)
                    <li class="flex items-center gap-3 py-3">
                        <img src="{{ $product->thumbnail_url }}" alt="" class="size-10 rounded-lg object-cover">
                        <a href="{{ route('admin.products.edit', $product) }}" class="flex-1 truncate text-sm font-medium hover:text-indigo-600">{{ $product->name }}</a>
                        <x-badge :color="$product->stock === 0 ? 'red' : 'yellow'">{{ $product->stock }} pcs</x-badge>
                    </li>
                @empty
                    <li class="py-3 text-sm text-slate-500">Semua stok aman 🎉</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-layouts.admin>
