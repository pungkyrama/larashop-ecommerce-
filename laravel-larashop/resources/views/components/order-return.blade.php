@props(['return', 'withOrder' => false])

@php
    use App\Enums\ReturnStatus;

    $order = $return->order;
    $isRequested = $return->status === ReturnStatus::Requested;
    $isApproved = $return->status === ReturnStatus::Approved;
    $goods = $return->refund_amount - $return->shipping_refund;
@endphp

<section {{ $attributes }}>
    <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
        <div>
            <h3 class="font-semibold">Retur {{ $return->number }}</h3>
            <p class="text-sm text-slate-600">
                @if ($withOrder)
                    <a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-brand hover:underline">{{ $order->invoice_number }}</a> · {{ $order->user->name }} ·
                @endif
                diajukan {{ $return->created_at->translatedFormat('j M Y, H:i') }}
            </p>
        </div>
        <x-badge :color="$return->status->color()">{{ $return->status->label() }}</x-badge>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div class="space-y-4 text-sm">
            <dl class="space-y-3">
                <x-detail label="Alasan">{{ $return->reason->label() }}</x-detail>
                <x-detail label="Keterangan pembeli"><span class="font-normal whitespace-pre-line">{{ $return->description }}</span></x-detail>
            </dl>
            <div class="flex flex-wrap gap-2">
                @foreach ($return->photos as $index => $photo)
                    <a href="{{ route('admin.returns.photo', [$return, $index]) }}" target="_blank" rel="noopener" class="size-20 overflow-hidden rounded-lg bg-slate-50 ring-1 ring-slate-200 focus-visible:outline-2 focus-visible:outline-brand">
                        <img src="{{ route('admin.returns.photo', [$return, $index]) }}" alt="Foto {{ $index + 1 }} dari pembeli, buka ukuran penuh" loading="lazy" class="size-full object-cover">
                    </a>
                @endforeach
            </div>
        </div>

        <div class="space-y-4 text-sm">
            <ul class="divide-y divide-slate-100 rounded-lg ring-1 ring-slate-200">
                @foreach ($return->items as $item)
                    <li class="flex justify-between gap-3 px-3 py-2.5">
                        <span class="min-w-0">
                            <span class="font-medium break-words">{{ $item->orderItem->product_name }}</span>
                            @if ($item->orderItem->variant_label)
                                <span class="block text-slate-700">{{ $item->orderItem->variant_label }}</span>
                            @endif
                            <span class="block text-slate-500">
                                {{ $item->quantity }} dari {{ $item->orderItem->quantity }} unit @if ($item->restocked_quantity !== null) · {{ $item->restocked_quantity }} layak jual @endif
                            </span>
                        </span>
                        <span class="shrink-0">{{ rupiah($item->refund_amount) }}</span>
                    </li>
                @endforeach
            </ul>
            <dl class="space-y-1">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Harga barang setelah diskon</dt><dd class="whitespace-nowrap">{{ rupiah($goods) }}</dd></div>
                @if ($return->shipping_refund)
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Ongkir</dt><dd class="whitespace-nowrap">{{ rupiah($return->shipping_refund) }}</dd></div>
                @endif
                <div class="flex justify-between gap-3 font-semibold"><dt>Dana retur</dt><dd class="whitespace-nowrap">{{ rupiah($return->refund_amount) }}</dd></div>
            </dl>
        </div>
    </div>

    @if ($return->reviewed_at)
        <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 border-t border-slate-100 pt-4 text-sm sm:grid-cols-3">
            <x-detail :label="$return->status === ReturnStatus::Rejected ? 'Ditolak' : 'Disetujui'">{{ $return->reviewer?->name ?? 'Petugas yang sudah dihapus' }}, {{ $return->reviewed_at->translatedFormat('j M Y, H:i') }}</x-detail>
            @if ($return->received_at)
                <x-detail label="Barang diterima">{{ $return->receiver?->name ?? 'Petugas yang sudah dihapus' }}, {{ $return->received_at->translatedFormat('j M Y, H:i') }}</x-detail>
            @endif
            @if ($return->refunded_at)
                <x-detail label="Dana dikembalikan">{{ $return->refunder?->name ?? 'Petugas yang sudah dihapus' }}, {{ $return->refunded_at->translatedFormat('j M Y, H:i') }}. Referensi {{ $return->refund_reference }}</x-detail>
            @endif
            @if ($return->staff_note)
                <x-detail label="Catatan untuk pembeli">{{ $return->staff_note }}</x-detail>
            @endif
        </dl>
    @endif

    @if ($isRequested)
        <form method="POST" action="{{ route('admin.returns.approve', $return) }}" class="mt-5 space-y-4 border-t border-slate-100 pt-5">
            @csrf
            @if ($order->hasShippingRefund())
                <p class="text-sm text-slate-600">Ongkir pesanan ini sudah masuk di retur lain, jadi tidak dikembalikan lagi.</p>
            @elseif ($order->shipping_cost)
                <label class="flex items-start gap-3 text-sm">
                    <input type="checkbox" name="with_shipping" value="1" @checked($return->reason->isStoreFault()) class="mt-0.5 size-4 accent-brand">
                    <span>Kembalikan juga ongkir {{ rupiah($order->shipping_cost) }}. Pilih hanya jika kesalahannya dari toko.</span>
                </label>
            @endif
            <label class="filter-label block">Catatan untuk pembeli (opsional)
                <input name="note" maxlength="200" class="form-input mt-1">
            </label>
            <button class="btn btn-primary w-full sm:w-auto">Setujui Retur</button>
        </form>
    @endif

    @if ($isApproved)
        <form method="POST" action="{{ route('admin.returns.receive', $return) }}" class="mt-5 space-y-4 border-t border-slate-100 pt-5" data-confirm="Barang retur {{ $return->number }} sudah diperiksa? Stok bertambah sesuai jumlah layak jual dan tidak bisa diurungkan dari halaman ini.">
            @csrf
            <p class="text-sm text-slate-600">Isi setelah barang sampai dan diperiksa. Hanya unit yang layak jual masuk stok lagi.</p>
            @foreach ($return->items as $item)
                <label class="filter-label block">Unit layak jual: {{ $item->orderItem->product_name }}@if ($item->orderItem->variant_label), {{ $item->orderItem->variant_label }}@endif (0–{{ $item->quantity }})
                    <input type="number" name="sellable[{{ $item->id }}]" min="0" max="{{ $item->quantity }}" required inputmode="numeric" class="form-input mt-1 sm:max-w-40">
                </label>
            @endforeach
            <button class="btn btn-primary w-full sm:w-auto">Catat Barang Diterima</button>
        </form>
    @endif

    @if ($return->status === ReturnStatus::Received)
        @can('refund', $return)
            <form method="POST" action="{{ route('admin.returns.refund', $return) }}" class="mt-5 space-y-4 border-t border-slate-100 pt-5" data-confirm="Dana {{ rupiah($return->refund_amount) }} sudah ditransfer ke {{ $return->bank_name }} a.n. {{ $return->account_name }}?">
                @csrf
                <p class="text-sm">Transfer <strong>{{ rupiah($return->refund_amount) }}</strong> ke {{ $return->bank_name }} <span class="font-mono">{{ $return->account_number }}</span> a.n. {{ $return->account_name }}, lalu catat di sini. Aplikasi tidak mengirim uang.</p>
                <label class="filter-label block">Nomor referensi transfer
                    <input name="reference" maxlength="100" required class="form-input mt-1 sm:max-w-80">
                </label>
                <button class="btn btn-primary w-full sm:w-auto">Catat Dana Dikembalikan</button>
            </form>
        @else
            <p class="mt-5 border-t border-slate-100 pt-5 text-sm text-slate-600">Menunggu admin mentransfer dan mencatat pengembalian dananya.</p>
        @endcan
    @endif

    @if ($isRequested || $isApproved)
        <details class="mt-4 text-sm">
            <summary class="cursor-pointer font-medium text-rose-700">Tolak retur ini</summary>
            <form method="POST" action="{{ route('admin.returns.reject', $return) }}" class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-end">
                @csrf
                <label class="filter-label flex-1">Alasan, akan dibaca pembeli
                    <input name="reason" maxlength="200" required class="form-input mt-1">
                </label>
                <button class="btn btn-danger">Tolak</button>
            </form>
        </details>
    @endif
</section>
