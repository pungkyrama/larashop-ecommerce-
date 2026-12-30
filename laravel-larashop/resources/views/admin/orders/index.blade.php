@php
    $query = array_filter([
        'search' => $filters['search'],
        'payment' => $filters['payment'],
        'date_by' => $filters['date_by'] === 'paid_at' ? 'paid_at' : null,
        'from' => $filters['from']?->toDateString(),
        'to' => $filters['to']?->toDateString(),
    ]);
    $tabs = [
        ['value' => null, 'label' => 'Semua', 'count' => $statusCounts->sum()],
        ...array_map(fn ($case) => ['value' => $case->value, 'label' => $case->label(), 'count' => $statusCounts[$case->value] ?? 0], App\Enums\OrderStatus::cases()),
        ['value' => 'sold', 'label' => 'Terbayar & Tidak Batal', 'count' => $soldCount],
    ];
@endphp

<x-layouts.admin title="Pesanan">
    <x-page-header title="Pesanan" description="Pantau dan proses pesanan pelanggan." />

    {{-- Tab filter status --}}
    <nav aria-label="Status pesanan" class="-mx-4 flex gap-2 overflow-x-auto px-4 py-1 sm:mx-0 sm:flex-wrap sm:px-0">
        @foreach ($tabs as $tab)
            <a href="{{ route('admin.orders.index', array_filter(['status' => $tab['value'], ...$query])) }}" class="tab" @if ($status === $tab['value']) aria-current="true" @endif>
                {{ $tab['label'] }} <span class="opacity-75">{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="card overflow-hidden">
        <form class="grid grid-cols-1 gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 xl:flex xl:items-end">
            <input type="hidden" name="status" value="{{ $status }}">
            <label class="filter-label xl:flex-1">Cari
                <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Invoice atau nama pelanggan" maxlength="100" class="form-input mt-1">
            </label>
            <label class="filter-label">Pembayaran
                <select name="payment" class="form-input mt-1">
                    <option value="">Semua</option>
                    @foreach ($paymentStates as $value => $label)
                        <option value="{{ $value }}" @selected($filters['payment'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="filter-label">Tanggal
                <select name="date_by" class="form-input mt-1">
                    <option value="created_at">Dibuat</option>
                    <option value="paid_at" @selected($filters['date_by'] === 'paid_at')>Dibayar</option>
                </select>
            </label>
            <div class="grid grid-cols-2 gap-3">
                <label class="filter-label">Dari
                    <input type="date" name="from" value="{{ $filters['from']?->toDateString() }}" class="form-input mt-1">
                </label>
                <label class="filter-label">Sampai
                    <input type="date" name="to" value="{{ $filters['to']?->toDateString() }}" class="form-input mt-1">
                </label>
            </div>
            <div class="flex gap-2">
                <button class="btn btn-secondary">Terapkan</button>
                @if ($query)
                    <a href="{{ route('admin.orders.index', array_filter(['status' => $status])) }}" class="btn text-slate-600 hover:underline">Hapus filter</a>
                @endif
            </div>
        </form>

        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3 text-sm text-slate-600">
            <p><strong class="text-slate-900">{{ number_format($orders->total(), 0, ',', '.') }} pesanan</strong> · nilai {{ rupiah($total) }}, termasuk ongkir</p>
            @can('export-reports')
                <a href="{{ route('admin.orders.export', array_filter(['status' => $status, ...$query])) }}" class="btn btn-secondary btn-sm"><i data-lucide="download" class="size-4"></i> Unduh CSV</a>
            @endcan
        </div>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Invoice</th><th class="max-lg:hidden">Pelanggan</th><th class="max-xl:hidden">Barang</th><th>Total</th><th class="max-md:hidden">Pembayaran</th><th class="max-sm:hidden">Status</th><th class="max-lg:hidden">Dibuat</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($orders as $order)
                        <tr>
                            <td>
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-brand hover:underline">{{ $order->invoice_number }}</a>
                                <span class="block text-xs text-slate-500 lg:hidden">{{ $order->user->name }} · {{ $order->created_at->translatedFormat('j M, H:i') }}</span>
                                <span class="mt-1 block sm:hidden"><x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge></span>
                            </td>
                            <td class="max-lg:hidden">{{ $order->user->name }}</td>
                            <td class="max-xl:hidden">{{ $order->items_count }} jenis</td>
                            <td class="font-medium whitespace-nowrap">{{ rupiah($order->total) }}</td>
                            <td class="max-md:hidden"><x-payment-badge :payment="$order->payment" /></td>
                            <td class="max-sm:hidden"><x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge></td>
                            <td class="whitespace-nowrap text-slate-600 max-lg:hidden">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-500">Tidak ada pesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $orders->onEachSide(1)->links() }}</div>
    </div>
</x-layouts.admin>
