<x-layouts.admin title="Pesanan">
    <x-page-header title="Pesanan" description="Pantau dan proses pesanan pelanggan." />

    {{-- Tab filter status --}}
    <div class="flex gap-2 overflow-x-auto pb-1">
        <a href="{{ route('admin.orders.index') }}" @class(['btn btn-sm whitespace-nowrap', 'btn-primary' => ! request('status'), 'btn-secondary' => request('status')])>
            Semua <span class="opacity-70">{{ $statusCounts->sum() }}</span>
        </a>
        @foreach (App\Enums\OrderStatus::cases() as $status)
            <a href="{{ route('admin.orders.index', ['status' => $status->value]) }}"
                @class(['btn btn-sm whitespace-nowrap', 'btn-primary' => request('status') === $status->value, 'btn-secondary' => request('status') !== $status->value])>
                {{ $status->label() }} <span class="opacity-70">{{ $statusCounts[$status->value] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <div class="card overflow-hidden">
        <form class="flex gap-3 border-b border-slate-100 p-4">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari invoice / nama customer..." class="form-input max-w-sm">
            <button class="btn btn-secondary">Cari</button>
        </form>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Invoice</th><th>Customer</th><th>Item</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Tanggal</th><th></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($orders as $order)
                        <tr>
                            <td class="font-medium text-slate-900">{{ $order->invoice_number }}</td>
                            <td>{{ $order->user->name }}</td>
                            <td>{{ $order->items_count }} item</td>
                            <td class="font-medium">{{ rupiah($order->total) }}</td>
                            <td>
                                @php $payment = $order->payment; @endphp
                                @if ($payment?->status === 'verified')
                                    <x-badge color="green">Terverifikasi</x-badge>
                                @elseif ($payment?->status === 'rejected')
                                    <x-badge color="red">Ditolak</x-badge>
                                @elseif ($payment?->proof)
                                    <x-badge color="blue">Perlu dicek</x-badge>
                                @else
                                    <x-badge>Belum bayar</x-badge>
                                @endif
                            </td>
                            <td><x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge></td>
                            <td class="whitespace-nowrap text-slate-500">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</td>
                            <td class="text-right">
                                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-secondary btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-slate-500">Tidak ada pesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $orders->links() }}</div>
    </div>
</x-layouts.admin>
