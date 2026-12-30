<x-layouts.admin title="Detail Pesanan">
    <x-page-header :title="$order->invoice_number" description="Dibuat {{ $order->created_at->translatedFormat('l, d F Y H:i') }}">
        <x-slot:actions>
            <x-badge :color="$order->status->color()" class="px-3 py-1 text-sm">{{ $order->status->label() }}</x-badge>
            <a href="{{ route('admin.orders.index') }}" class="btn btn-secondary">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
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
                                            @if ($item->product)
                                                <img src="{{ $item->product->thumbnail_url }}" alt="" class="size-10 rounded-lg object-cover">
                                            @endif
                                            <span class="font-medium text-slate-900">{{ $item->product_name }}</span>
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
                        <dt class="text-slate-500">Diskon @if ($order->coupon) <x-badge color="indigo">{{ $order->coupon->code }}</x-badge> @endif</dt>
                        <dd class="text-rose-600">-{{ rupiah($order->discount) }}</dd>
                    </div>
                    <div class="flex justify-between"><dt class="text-slate-500">Ongkir ({{ $order->courier?->name }} {{ $order->courier?->service }})</dt><dd>{{ rupiah($order->shipping_cost) }}</dd></div>
                    <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-semibold"><dt>Total</dt><dd>{{ rupiah($order->total) }}</dd></div>
                </dl>
            </div>

            {{-- Pembayaran (One-to-One) --}}
            <div class="card p-6">
                <h3 class="font-semibold">Pembayaran</h3>
                @php $payment = $order->payment; @endphp
                <div class="mt-4 grid gap-6 sm:grid-cols-2">
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between"><dt class="text-slate-500">Metode</dt><dd>Transfer Bank</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Bank Pengirim</dt><dd>{{ $payment->bank_name ?? '-' }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Atas Nama</dt><dd>{{ $payment->account_name ?? '-' }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Status</dt>
                            <dd>
                                <x-badge :color="match ($payment?->status) { 'verified' => 'green', 'rejected' => 'red', default => 'yellow' }">
                                    {{ match ($payment?->status) { 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak', default => 'Menunggu' } }}
                                </x-badge>
                            </dd>
                        </div>
                        @if ($payment?->verifier)
                            <div class="flex justify-between"><dt class="text-slate-500">Diproses oleh</dt><dd>{{ $payment->verifier->name }}</dd></div>
                        @endif
                    </dl>

                    <div>
                        @if ($payment?->proof)
                            <a href="{{ route('admin.orders.payment.proof', $order) }}" target="_blank">
                                <img src="{{ route('admin.orders.payment.proof', $order) }}" alt="Bukti transfer" class="max-h-56 rounded-xl ring-1 ring-slate-200">
                            </a>
                        @else
                            <div class="grid h-40 place-items-center rounded-xl border-2 border-dashed border-slate-200 text-sm text-slate-400">Belum ada bukti transfer</div>
                        @endif
                    </div>
                </div>

                @if ($order->isPending() && $payment?->isWaitingForReview())
                    <div class="mt-6 flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row">
                        <form method="POST" action="{{ route('admin.orders.payment.verify', $order) }}" data-confirm="Verifikasi pembayaran ini?">
                            @csrf
                            <input type="hidden" name="proof_version" value="{{ $payment->proof_version }}">
                            <button class="btn btn-primary"><i data-lucide="badge-check" class="size-4"></i> Verifikasi Pembayaran</button>
                        </form>
                        <form method="POST" action="{{ route('admin.orders.payment.reject', $order) }}" class="flex flex-1 gap-2">
                            @csrf
                            <input type="hidden" name="proof_version" value="{{ $payment->proof_version }}">
                            <input name="reason" placeholder="Alasan penolakan..." maxlength="200" class="form-input" required>
                            <button class="btn btn-danger">Tolak</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>

        <div class="space-y-6">
            {{-- Ubah status --}}
            @if ($order->status->nextStatuses())
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="card space-y-4 p-6">
                    @csrf
                    @method('PATCH')
                    <h3 class="font-semibold">Ubah Status</h3>
                    <x-form.select name="status" :options="collect($order->status->nextStatuses())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" />
                    <x-form.input name="tracking_number" label="No. Resi" hint="Wajib diisi jika status Dikirim" :value="$order->shipment?->tracking_number" />
                    <x-form.input name="note" label="Catatan (opsional)" />
                    <button class="btn btn-primary w-full">Simpan Status</button>
                </form>
            @endif

            {{-- Customer & pengiriman --}}
            <div class="card space-y-4 p-6 text-sm">
                <h3 class="font-semibold">Customer</h3>
                <div class="flex items-center gap-3">
                    <img src="{{ $order->user->avatar_url }}" alt="" class="size-10 rounded-full">
                    <div>
                        <p class="font-medium">{{ $order->user->name }}</p>
                        <p class="text-slate-500">{{ $order->user->email }}</p>
                    </div>
                </div>
                <div class="border-t border-slate-100 pt-4">
                    <p class="font-medium">{{ $order->recipient_name }} · {{ $order->phone }}</p>
                    <p class="mt-1 text-slate-500">{{ $order->shipping_address }}</p>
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
                            <span class="absolute top-1 -left-[25px] size-2.5 rounded-full bg-indigo-500 ring-4 ring-white"></span>
                            <p class="text-sm font-medium">{{ $history->status->label() }}</p>
                            <p class="text-sm text-slate-500">{{ $history->note }}</p>
                            <p class="mt-0.5 text-xs text-slate-400">{{ $history->created_at->translatedFormat('d M Y H:i') }} · {{ $history->user?->name ?? 'Sistem' }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
</x-layouts.admin>
