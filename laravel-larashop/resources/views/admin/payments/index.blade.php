<x-layouts.admin title="Pembayaran">
    <x-page-header title="Pembayaran" description="Cocokkan bukti transfer dengan mutasi rekening toko sebelum memverifikasi." />

    <nav aria-label="Keadaan pembayaran" class="-mx-4 flex gap-2 overflow-x-auto px-4 py-1 sm:mx-0 sm:flex-wrap sm:px-0">
        @foreach ($states as $key => $label)
            <a href="{{ route('admin.payments.index', ['state' => $key]) }}" class="tab" @if ($key === $state) aria-current="true" @endif>
                {{ $label }} <span class="opacity-75">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    <ul class="space-y-4">
        @forelse ($orders as $order)
            @php $payment = $order->payment; @endphp
            <li class="card grid grid-cols-1 gap-5 p-5 sm:grid-cols-[10rem_1fr] sm:p-6">
                @if ($state === 'attention')
                    <div class="grid h-44 place-items-center rounded-xl bg-amber-50 px-3 text-center text-sm font-medium text-amber-900">Pembayaran online</div>
                @elseif ($payment->proof)
                    <a href="{{ route('admin.orders.payment.proof', $order) }}" target="_blank" rel="noopener" class="block h-44 overflow-hidden rounded-xl bg-slate-50 ring-1 ring-slate-200 focus-visible:outline-2 focus-visible:outline-brand">
                        <img src="{{ route('admin.orders.payment.proof', $order) }}" alt="Bukti transfer {{ $order->invoice_number }}, buka ukuran penuh" loading="lazy" class="size-full object-contain">
                    </a>
                @else
                    <div class="grid h-44 place-items-center rounded-xl border-2 border-dashed border-slate-200 px-3 text-center text-sm text-slate-500">{{ $payment->method === 'midtrans' ? 'Dibayar online' : 'Tidak ada bukti transfer' }}</div>
                @endif

                <div class="min-w-0 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                        <div>
                            <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-brand hover:underline">{{ $order->invoice_number }}</a>
                            <p class="text-sm text-slate-600">{{ $order->user->name }}</p>
                        </div>
                        <p class="text-xl font-semibold">{{ rupiah($payment->amount) }}</p>
                    </div>

                    <dl class="grid grid-cols-1 gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                        <x-detail label="Pengirim">{{ $payment->bank_name ? "{$payment->bank_name} a.n. {$payment->account_name}" : '-' }}</x-detail>
                        <x-detail label="Bukti diunggah">{{ $payment->proof_uploaded_at?->translatedFormat('j M Y, H:i') ?? '-' }}</x-detail>
                        @if (in_array($state, ['unpaid', 'rejected'], true))
                            <x-detail label="Batas bayar">{{ $order->paymentDeadline()->translatedFormat('j M Y, H:i') }}</x-detail>
                        @endif
                        @if ($payment->verified_at)
                            <x-detail label="Diperiksa">{{ $payment->verifier_name }}, {{ $payment->verified_at->translatedFormat('j M Y, H:i') }}</x-detail>
                        @endif
                        @if ($payment->rejection_reason)
                            <x-detail label="Alasan ditolak">{{ $payment->rejection_reason }}</x-detail>
                        @endif
                    </dl>

                    @if ($state === 'review')
                        <x-payment-review :order="$order" />
                    @endif
                    @if ($state === 'attention')
                        <x-online-payments :order="$order" class="border-t border-slate-100 pt-4" />
                    @endif
                </div>
            </li>
        @empty
            <li class="card p-10 text-center text-slate-600">
                {{ $state === 'review' ? 'Semua bukti sudah diperiksa.' : 'Tidak ada pembayaran di daftar ini.' }}
            </li>
        @endforelse
    </ul>

    {{ $orders->onEachSide(1)->links() }}
</x-layouts.admin>
