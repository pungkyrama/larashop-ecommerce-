@php
    $dates = ['from' => $from->toDateString(), 'to' => $to->toDateString()];
    $ordersUrl = fn (array $filter = []) => route('admin.orders.index', [...$filter, ...$dates]);
    $soldUrl = $ordersUrl(['status' => 'sold', 'date_by' => 'paid_at']);

    // Batas atas sumbu dibulatkan: 1, 2, atau 5 kali kelipatan sepuluh.
    $highest = max($series->max('total'), 1);
    $power = 10 ** floor(log10($highest));
    $axisMax = collect([1, 2, 5, 10])->map(fn ($step) => $step * $power)->first(fn ($value) => $value >= $highest);
    $short = fn (float $value) => match (true) {
        $value >= 1e9 => 'Rp '.str_replace('.', ',', (string) round($value / 1e9, 1)).' M',
        $value >= 1e6 => 'Rp '.str_replace('.', ',', (string) round($value / 1e6, 1)).' jt',
        $value >= 1e3 => 'Rp '.str_replace('.', ',', (string) round($value / 1e3, 1)).' rb',
        default => 'Rp '.round($value),
    };
    // Paling banyak sekitar enam label tanggal, supaya tidak bertabrakan di ponsel.
    $labelEvery = (int) ceil($series->count() / 6);
    $mostOrders = max($orderGroups->max('count'), 1);
@endphp

<x-layouts.admin title="Dashboard">
    <x-page-header title="Selamat datang, {{ auth()->user()->name }}" :description="'Data per '.now()->translatedFormat('j F Y, H:i').'.'" />

    {{-- Rentang tanggal berlaku untuk angka bertanda periode, grafik, dan produk terlaris --}}
    <div class="flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between">
        <nav aria-label="Rentang tanggal" class="flex flex-wrap gap-2">
            @foreach ($ranges as $key => $label)
                <a href="{{ route('admin.dashboard', ['range' => $key]) }}" class="tab" @if ((string) $key === $range) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <form class="flex flex-wrap items-end gap-2">
            <label class="text-xs font-medium text-slate-600">Dari
                <input type="date" name="from" value="{{ $dates['from'] }}" max="{{ today()->toDateString() }}" required class="form-input mt-1">
            </label>
            <label class="text-xs font-medium text-slate-600">Sampai
                <input type="date" name="to" value="{{ $dates['to'] }}" max="{{ today()->toDateString() }}" required class="form-input mt-1">
            </label>
            <button class="btn btn-secondary">Terapkan</button>
        </form>
    </div>

    {{-- Kartu statistik --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Total Pendapatan" :value="rupiah($revenue['total'])" icon="wallet" :period="$title" :href="$soldUrl">
            {{ $revenue['orders'] }} pesanan dibayar, termasuk ongkir {{ rupiah($revenue['shipping']) }}. Pesanan batal tidak dihitung.
        </x-stat-card>
        <x-stat-card label="Pesanan Dibuat" :value="number_format($orderGroups->sum('count'), 0, ',', '.')" icon="receipt" :period="$title" :href="$ordersUrl()">
            {{ $orderGroups->last()['count'] }} di antaranya dibatalkan.
        </x-stat-card>
        <x-stat-card label="Pembeli" :value="number_format($revenue['buyers'], 0, ',', '.')" icon="users" :period="$title" :href="auth()->user()->can('viewAny', App\Models\User::class) ? route('admin.users.index', ['role' => 'customer']) : null">
            {{ $customers['new'] }} pelanggan baru. Saat ini {{ $customers['registered'] }} pelanggan terdaftar.
        </x-stat-card>
        <x-stat-card label="Stok Habis" :value="$stock['out']" icon="boxes" period="Saat ini" :href="route('admin.inventory.index', ['stock' => 'out', 'status' => 'active'])">
            {{ $stock['low'] }} barang lain menipis (1–{{ config('shop.low_stock_threshold') }} unit). Setiap varian dihitung satu, hanya yang dijual.
        </x-stat-card>
    </div>

    @if ($refundable['orders'])
        <p class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-600/20">
            {{ $refundable['orders'] }} pesanan senilai {{ rupiah($refundable['total']) }} sudah dibayar lalu dibatalkan dalam periode ini, jadi tidak masuk pendapatan. Periksa pengembalian dananya.
            <a href="{{ $ordersUrl(['status' => 'cancelled', 'payment' => 'verified', 'date_by' => 'paid_at']) }}" class="font-semibold underline underline-offset-2">Lihat pesanan</a>
        </p>
    @endif

    @if ($refunds['returns'])
        <p class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700 ring-1 ring-slate-200">
            {{ rupiah($refunds['total']) }} dikembalikan lewat {{ $refunds['returns'] }} retur dalam periode ini. Angka pendapatan di atas belum dikurangi dana ini.
            <a href="{{ route('admin.returns.index', ['status' => 'refunded']) }}" class="font-semibold underline underline-offset-2">Lihat retur</a>
        </p>
    @endif

    @if ($openReturns->isNotEmpty())
        <p class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-600/20">
            Retur saat ini: {{ $openReturns->get('requested', 0) }} menunggu ditinjau, {{ $openReturns->get('received', 0) }} menunggu dana dikembalikan.
            <a href="{{ route('admin.returns.index', ['status' => $openReturns->has('requested') ? 'requested' : 'received']) }}" class="font-semibold underline underline-offset-2">Buka retur</a>
        </p>
    @endif

    {{-- Yang perlu dikerjakan sekarang --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-task-card title="Bukti Menunggu Diperiksa" :count="$waitingProofsCount" :href="route('admin.payments.index')" empty="Tidak ada bukti yang menunggu.">
            @foreach ($waitingProofs as $order)
                <x-task-item :href="route('admin.orders.show', $order)" :title="$order->invoice_number" :subtitle="$order->user->name.' · diunggah '.$order->payment->proof_uploaded_at?->diffForHumans()" :value="rupiah($order->total)" />
            @endforeach
        </x-task-card>

        <x-task-card title="Perlu Dikirim" :count="$toShipCount" :href="route('admin.orders.index', ['status' => 'processing'])" empty="Tidak ada pesanan yang perlu dikirim.">
            @foreach ($toShip as $order)
                <x-task-item :href="route('admin.orders.show', $order)" :title="$order->invoice_number" :subtitle="$order->user->name.' · dibayar '.$order->paid_at?->diffForHumans()">
                    <x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge>
                </x-task-item>
            @endforeach
        </x-task-card>

        <x-task-card title="Stok Menipis atau Habis" :count="$stock['out'] + $stock['low']" :href="route('admin.inventory.index', ['status' => 'active'])" empty="Semua stok aman.">
            @foreach ($lowStockItems as $item)
                <x-task-item :href="route('admin.inventory.show', array_filter(['product' => $item, 'variant' => $item->variant_id]))" :title="$item->name" :subtitle="App\Models\ProductVariant::labelOf($item->variant_options) ?? $item->stock_sku">
                    <x-badge :color="$item->stock_left === 0 ? 'red' : 'yellow'">{{ $item->stock_left === 0 ? 'Habis' : $item->stock_left.' unit' }}</x-badge>
                </x-task-item>
            @endforeach
        </x-task-card>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Grafik batang sederhana (tanpa library) --}}
        <section class="card p-5 sm:p-6 lg:col-span-2">
            <h3 class="font-semibold">Penjualan {{ $title }}</h3>
            <p class="text-sm text-slate-600">Total {{ rupiah($revenue['total']) }}, menurut tanggal pembayaran diverifikasi</p>

            @if ($revenue['orders'] === 0)
                <p class="mt-6 grid h-52 place-items-center rounded-xl bg-slate-50 px-6 text-center text-sm text-slate-600">Belum ada pembayaran yang diverifikasi dalam periode ini.</p>
            @else
                <div class="mt-6 flex gap-2">
                    <div aria-hidden="true" class="relative h-52 w-12 shrink-0 text-right text-[11px] text-slate-500 tabular-nums">
                        @foreach ([1, 0.5, 0] as $tick)
                            <span class="absolute right-0 -translate-y-1/2 whitespace-nowrap" style="top: {{ (1 - $tick) * 100 }}%">{{ $short($axisMax * $tick) }}</span>
                        @endforeach
                    </div>
                    <div class="min-w-0 flex-1">
                        <div data-chart tabindex="0" role="group" aria-label="Grafik penjualan. Gunakan tombol panah kiri dan kanan untuk membaca nilainya." class="relative h-52 rounded focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand">
                            @foreach ([0, 50, 100] as $line)
                                <div class="absolute inset-x-0 h-px bg-slate-200" style="top: {{ $line }}%"></div>
                            @endforeach
                            <div class="absolute inset-0 flex">
                                @foreach ($series as $point)
                                    <div data-bar data-value="{{ rupiah($point['total']) }}" data-name="{{ $point['title'] }} · {{ $point['orders'] }} pesanan" class="group flex h-full flex-1 items-end justify-center px-px">
                                        <div class="w-full max-w-6 rounded-t bg-brand transition-opacity group-data-active:opacity-70" style="height: {{ round($point['total'] / $axisMax * 100, 2) }}%"></div>
                                    </div>
                                @endforeach
                            </div>
                            <div data-tooltip aria-live="polite" class="pointer-events-none invisible absolute -top-2 z-10 w-max max-w-full -translate-x-1/2 -translate-y-full rounded-lg bg-ink px-3 py-2 text-xs text-white shadow-lg">
                                <strong data-value class="block text-sm"></strong>
                                <span data-name></span>
                            </div>
                        </div>
                        <div aria-hidden="true" class="mt-2 flex text-[11px] text-slate-500">
                            @foreach ($series as $index => $point)
                                <span class="relative h-4 flex-1">
                                    @if ($index % $labelEvery === 0)
                                        <span class="absolute left-1/2 -translate-x-1/2 whitespace-nowrap">{{ $point['label'] }}</span>
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <details class="mt-4 text-sm">
                <summary class="cursor-pointer font-medium text-brand">Lihat sebagai tabel</summary>
                <div class="mt-3 max-h-72 overflow-auto rounded-lg border border-slate-200">
                    <table class="table-base">
                        <thead><tr><th>Tanggal</th><th class="text-right">Pesanan</th><th class="text-right">Pendapatan</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 tabular-nums">
                            @foreach ($series as $point)
                                <tr><td>{{ $point['title'] }}</td><td class="text-right">{{ $point['orders'] }}</td><td class="text-right whitespace-nowrap">{{ rupiah($point['total']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </section>

        {{-- Keadaan pesanan --}}
        <section class="card p-5 sm:p-6">
            <h3 class="font-semibold">Status Pesanan</h3>
            <p class="text-sm text-slate-600">{{ $orderGroups->sum('count') }} pesanan dibuat, {{ mb_strtolower($title) }}</p>
            <ul class="mt-4 space-y-1">
                @foreach ($orderGroups as $group)
                    <li>
                        <a href="{{ $ordersUrl($group['filter']) }}" class="block rounded-lg px-2 py-1.5 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-brand">
                            <span class="flex justify-between gap-3 text-sm"><span class="text-slate-700">{{ $group['label'] }}</span><span class="font-semibold tabular-nums">{{ $group['count'] }}</span></span>
                            <span aria-hidden="true" class="mt-1 block h-2 rounded-r bg-slate-100"><span class="block h-2 rounded-r bg-brand" style="width: {{ round($group['count'] / $mostOrders * 100, 1) }}%"></span></span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Pesanan terbaru --}}
        <section class="card overflow-hidden lg:col-span-2">
            <div class="flex items-center justify-between px-5 py-4 sm:px-6">
                <h3 class="font-semibold">Pesanan Terbaru</h3>
                <a href="{{ route('admin.orders.index') }}" class="text-sm font-medium text-brand hover:underline">Lihat semua</a>
            </div>
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr><th>Invoice</th><th class="max-md:hidden">Pelanggan</th><th>Total</th><th class="max-sm:hidden">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentOrders as $order)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-brand hover:underline">{{ $order->invoice_number }}</a>
                                    <span class="block text-xs text-slate-500 md:hidden">{{ $order->user->name }}</span>
                                    <span class="mt-1 block sm:hidden"><x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge></span>
                                </td>
                                <td class="max-md:hidden">{{ $order->user->name }}</td>
                                <td class="whitespace-nowrap">{{ rupiah($order->total) }}</td>
                                <td class="max-sm:hidden"><x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-10 text-center text-slate-500">Belum ada pesanan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Produk terlaris --}}
        <section class="card p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="font-semibold">Produk Terlaris</h3>
                    <p class="text-sm text-slate-600">Dari pesanan yang sudah dibayar, {{ mb_strtolower($title) }}</p>
                </div>
                @can('export-reports')
                    <a href="{{ route('admin.dashboard.products.export', $dates) }}" aria-label="Unduh CSV semua produk terjual" class="btn btn-secondary btn-sm"><i data-lucide="download" class="size-4"></i> CSV</a>
                @endcan
            </div>
            <ol class="mt-4 space-y-4">
                @forelse ($topProducts as $item)
                    <li class="flex items-center gap-3">
                        <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-slate-100 text-xs font-semibold text-slate-600">{{ $loop->iteration }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ $item->product?->name ?? $item->product_name }}</p>
                            <p class="text-xs text-slate-500">{{ $item->product?->sku ?? 'Produk sudah dihapus' }}</p>
                        </div>
                        <span class="shrink-0 text-sm text-slate-600">{{ $item->sold }} terjual</span>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Belum ada penjualan.</li>
                @endforelse
            </ol>
        </section>
    </div>
</x-layouts.admin>
