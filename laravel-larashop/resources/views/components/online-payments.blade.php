@props(['order'])

@if ($order->paymentAttempts->isNotEmpty())
    <section {{ $attributes }}>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h4 class="text-sm font-semibold">Pembayaran online</h4>
            <form method="POST" action="{{ route('admin.orders.payment.check', $order) }}">
                @csrf
                <button class="btn btn-secondary">Periksa ke Midtrans</button>
            </form>
        </div>

        <ul class="mt-2 divide-y divide-slate-100 text-sm">
            @foreach ($order->paymentAttempts->sortByDesc('id') as $attempt)
                <li class="space-y-2 py-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-medium">{{ $attempt->method ?? 'Metode belum dipilih' }} · {{ rupiah($attempt->amount) }}</p>
                        <x-badge :color="$attempt->status->color()">{{ $attempt->status->label() }}</x-badge>
                    </div>
                    <p class="break-all text-slate-500">{{ $attempt->reference }}, dibuat {{ $attempt->created_at->translatedFormat('j M Y, H:i') }}</p>

                    @if ($attempt->hasOpenIssue())
                        <div class="space-y-3 rounded-lg bg-amber-50 p-4 text-amber-900">
                            <p><strong>{{ $attempt->issue->label() }}.</strong> {{ $attempt->issue->instruction() }}</p>
                            <form method="POST" action="{{ route('admin.payment-attempts.resolve', $attempt) }}" class="flex flex-col gap-2 sm:flex-row sm:items-end">
                                @csrf
                                <label class="filter-label flex-1">Tindakan yang sudah dilakukan
                                    <input name="resolution" maxlength="200" required placeholder="Contoh: dana dikembalikan ke rekening pembeli" class="form-input mt-1">
                                </label>
                                <button class="btn btn-primary">Tandai Selesai</button>
                            </form>
                        </div>
                    @elseif ($attempt->issue)
                        <p class="text-slate-600">
                            {{ $attempt->issue->label() }}. Ditangani {{ $attempt->resolver?->name ?? 'petugas yang sudah dihapus' }},
                            {{ $attempt->resolved_at->translatedFormat('j M Y, H:i') }}: {{ $attempt->resolution }}
                        </p>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif
