@php
    // Kembali ke daftar dengan filter yang sama, jika petugas datang dari sana.
    $previous = url()->previous();
    $backUrl = Str::startsWith($previous, [route('admin.orders.index').'?', route('admin.payments.index')]) ? $previous : route('admin.orders.index');
    $payment = $order->payment;
    $nextStatus = collect($order->status->nextStatuses())->first(fn ($status) => $status !== App\Enums\OrderStatus::Cancelled);
    $canCancel = $order->status->canTransitionTo(App\Enums\OrderStatus::Cancelled);
@endphp

<x-layouts.admin title="Detail Pesanan">
    <x-page-header :title="$order->invoice_number" description="Dibuat {{ $order->created_at->translatedFormat('l, d F Y H:i') }}">
        <x-slot:actions>
            <x-badge :color="$order->status->color()" class="px-3 py-1 text-sm">{{ $order->status->label() }}</x-badge>
            <a href="{{ $backUrl }}" class="btn btn-secondary">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Item pesanan --}}
            <div class="card overflow-hidden">
                <h3 class="px-6 pt-5 font-semibold">Item Pesanan</h3>
                <div class="overflow-x-auto">
                    <table class="table-base mt-3">
                        <thead><tr><th>Produk</th><th>Harga</th><th>Qty</th><th class="text-right">Subtotal</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>
                                        <div class="flex items-center gap-3">
                                            @if ($item->thumbnail_url)
                                                <img src="{{ $item->thumbnail_url }}" alt="" class="size-10 rounded-lg object-cover">
                                            @endif
                                            <div>
                                                <span class="font-medium text-slate-900">{{ $item->product_name }}</span>
                                                @if ($item->variant_label)
                                                    <span class="block text-slate-700">{{ $item->variant_label }}</span>
                                                @endif
                                                @if ($item->sku)
                                                    <span class="block text-xs text-slate-500">{{ $item->sku }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ rupiah($item->price) }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td class="text-right">{{ rupiah($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <dl class="space-y-2 border-t border-slate-100 px-6 py-4 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd>{{ rupiah($order->subtotal) }}</dd></div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Diskon @if ($order->coupon) <x-badge color="brand">{{ $order->coupon->code }}</x-badge> @endif</dt>
                        <dd class="text-rose-600">-{{ rupiah($order->discount) }}</dd>
                    </div>
                    <div class="flex justify-between"><dt class="text-slate-500">Ongkir{{ $order->courier_name ? " ({$order->courier_name})" : '' }}</dt><dd>{{ rupiah($order->shipping_cost) }}</dd></div>
                    <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-semibold"><dt>Total</dt><dd>{{ rupiah($order->total) }}</dd></div>
                </dl>
            </div>

            {{-- Pembayaran (One-to-One) --}}
            <div class="card p-5 sm:p-6">
                <h3 class="flex flex-wrap items-center gap-2 font-semibold">Pembayaran <x-payment-badge :payment="$payment" /></h3>
                <div class="mt-4 grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <dl class="grid grid-cols-2 content-start gap-4 text-sm sm:grid-cols-1">
                        <x-detail label="Jumlah">{{ rupiah($payment?->amount) }}</x-detail>
                        <x-detail label="Metode">{{ $payment?->method === 'midtrans' ? 'Online lewat Midtrans' : 'Transfer Bank' }}</x-detail>
                        <x-detail label="Pengirim">{{ $payment?->bank_name ? "{$payment->bank_name} a.n. {$payment->account_name}" : '-' }}</x-detail>
                        @if ($payment?->proof_uploaded_at)
                            <x-detail label="Bukti diunggah">{{ $payment->proof_uploaded_at->translatedFormat('j M Y, H:i') }}</x-detail>
                        @endif
                        @if ($order->isPending() && ! $payment?->isWaitingForReview())
                            <x-detail label="Batas bayar">{{ $order->paymentDeadline()->translatedFormat('j M Y, H:i') }}</x-detail>
                        @endif
                        @if ($payment?->verified_at)
                            <x-detail label="Diperiksa">{{ $payment->verifier_name }}, {{ $payment->verified_at->translatedFormat('j M Y, H:i') }}</x-detail>
                        @endif
                        @if ($payment?->rejection_reason)
                            <x-detail label="Alasan ditolak">{{ $payment->rejection_reason }}</x-detail>
                        @endif
                    </dl>

                    <div>
                        @if ($payment?->proof)
                            <a href="{{ route('admin.orders.payment.proof', $order) }}" target="_blank" rel="noopener">
                                <img src="{{ route('admin.orders.payment.proof', $order) }}" alt="Bukti transfer, buka ukuran penuh" class="max-h-56 rounded-xl ring-1 ring-slate-200">
                            </a>
                        @else
                            <div class="grid h-40 place-items-center rounded-xl border-2 border-dashed border-slate-200 text-sm text-slate-500">{{ $payment?->method === 'midtrans' ? 'Dibayar online' : 'Belum ada bukti transfer' }}</div>
                        @endif
                    </div>
                </div>

                @if ($order->isPending() && $payment?->isWaitingForReview())
                    <x-payment-review :order="$order" class="mt-6 border-t border-slate-100 pt-5" />
                @endif

                <x-online-payments :order="$order" class="mt-6 border-t border-slate-100 pt-5" />
            </div>

            @foreach ($order->returns as $return)
                <x-order-return :return="$return" class="card p-5 sm:p-6" />
            @endforeach
        </div>

        <div class="space-y-6">
            {{-- Tindakan berikutnya yang sah untuk status sekarang --}}
            @if ($nextStatus || $canCancel)
                <div class="card space-y-5 p-5 sm:p-6">
                    <h3 class="font-semibold">Tindakan</h3>
                    @if ($order->isPending())
                        <p class="text-sm text-slate-600">Pesanan diproses setelah pembayarannya diverifikasi.</p>
                    @endif
                    @if ($nextStatus)
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="space-y-4">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $nextStatus->value }}">
                            @if ($nextStatus === App\Enums\OrderStatus::Shipped)
                                <x-form.input name="tracking_number" label="Nomor resi" maxlength="50" required />
                            @endif
                            <x-form.input name="note" label="Catatan (opsional)" maxlength="255" />
                            <button class="btn btn-primary w-full">Ubah Menjadi {{ $nextStatus->label() }}</button>
                        </form>
                    @endif
                    @if ($canCancel)
                        <details class="text-sm">
                            <summary class="cursor-pointer font-medium text-rose-700">Batalkan pesanan</summary>
                            <form method="POST" action="{{ route('admin.orders.status', $order) }}" data-confirm="Batalkan {{ $order->invoice_number }}? Stok akan dikembalikan dan pembatalan tidak bisa diurungkan." class="mt-3 space-y-3">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="cancelled">
                                <label class="filter-label">Alasan pembatalan
                                    <input name="note" maxlength="255" required class="form-input mt-1">
                                </label>
                                @if ($order->paid_at)
                                    <p class="text-amber-800">Pesanan ini sudah dibayar. Pengembalian dana dilakukan di luar aplikasi.</p>
                                @endif
                                <button class="btn btn-danger w-full">Batalkan Pesanan</button>
                            </form>
                        </details>
                    @endif
                </div>
            @endif

            {{-- Customer & pengiriman --}}
            <div class="card space-y-4 p-6 text-sm">
                <h3 class="font-semibold">Pelanggan</h3>
                <div class="flex items-center gap-3">
                    <img src="{{ $order->user->avatar_url }}" alt="" class="size-10 rounded-full">
                    <div>
                        <p class="font-medium">{{ $order->user->name }}</p>
                        <p class="break-all text-slate-600">{{ $order->user->email }}</p>
                    </div>
                </div>
                <div class="border-t border-slate-100 pt-4">
                    <p class="font-medium">{{ $order->recipient_name }} · {{ $order->phone }}</p>
                    <p class="mt-1 text-slate-500">{{ $order->shipping_address }}</p>
                    @if ($order->courier_name)
                        <p class="mt-2">{{ $order->courier_name }}@if ($order->shipping_estimate), estimasi {{ $order->shipping_estimate }}@endif</p>
                    @endif
                    @if ($grams = $order->shippingWeight())
                        <p class="text-slate-500">Berat {{ number_format($grams, 0, ',', '.') }} gram, dihitung {{ App\Services\ShippingService::kilograms($grams) }} kg</p>
                    @endif
                    @if ($order->notes)
                        <p class="mt-3 rounded-lg bg-amber-50 p-3 text-amber-800">Catatan: {{ $order->notes }}</p>
                    @endif
                </div>
                @if ($order->shipment?->tracking_number)
                    <div class="border-t border-slate-100 pt-4">
                        <p class="text-slate-500">No. Resi</p>
                        <p class="font-mono font-semibold">{{ $order->shipment->tracking_number }}</p>
                    </div>
                @endif
            </div>

            {{-- Riwayat status (One-to-Many) --}}
            <div class="card p-6">
                <h3 class="font-semibold">Riwayat</h3>
                <ol class="mt-4 space-y-5 border-l border-slate-200 pl-5">
                    @foreach ($order->histories as $history)
                        <li class="relative">
                            <span class="absolute top-1 -left-[25px] size-2.5 rounded-full bg-brand/50 ring-4 ring-white"></span>
                            <p class="text-sm font-medium">{{ $history->status->label() }}</p>
                            <p class="text-sm text-slate-500">{{ $history->note }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $history->created_at->translatedFormat('d M Y H:i') }} · {{ $history->user?->name ?? 'Sistem' }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
</x-layouts.admin>
