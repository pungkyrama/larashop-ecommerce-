<x-layouts.admin title="Ubah Stok">
    <x-page-header :title="$product->name" :description="$product->sku">
        <x-slot:actions>
            <a href="{{ route('admin.inventory.index') }}" class="btn btn-secondary">Daftar stok</a>
            <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-secondary">Edit produk</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('admin.inventory.store', $product) }}" class="card space-y-5 p-5 sm:p-6">
            @csrf
            <input type="hidden" name="seen_stock" value="{{ $product->stock }}">
            <div>
                <p class="text-sm text-slate-600">Stok sekarang</p>
                <p class="text-3xl font-semibold">{{ $product->stock }}</p>
            </div>

            <fieldset>
                <legend class="form-label">Jenis perubahan</legend>
                <div class="space-y-2 text-sm">
                    @foreach (['add' => 'Tambah stok', 'subtract' => 'Kurangi stok', 'set' => 'Tetapkan jumlah hasil hitung ulang'] as $value => $label)
                        <label class="flex items-center gap-2">
                            <input type="radio" name="mode" value="{{ $value }}" class="size-4 accent-brand" required @checked(old('mode', 'add') === $value)> {{ $label }}
                        </label>
                    @endforeach
                </div>
                @error('mode')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </fieldset>

            <x-form.input name="amount" type="number" label="Jumlah" min="0" max="1000000" inputmode="numeric" required />
            <x-form.select name="reason" label="Alasan" :options="$reasons" placeholder="Pilih alasan" required />
            <x-form.input name="note" label="Keterangan" maxlength="200" hint="Wajib diisi jika alasannya Lainnya." />
            <button class="btn btn-primary w-full">Simpan Perubahan Stok</button>
        </form>

        <section class="card overflow-hidden lg:col-span-2">
            <h3 class="px-5 pt-5 font-semibold sm:px-6">Riwayat Stok</h3>
            <p class="px-5 pb-4 text-sm text-slate-600 sm:px-6">Pencatatan dimulai 30 Desember 2026. Perubahan sebelum itu tidak tersimpan.</p>
            <ul class="divide-y divide-slate-100 border-t border-slate-100">
                @forelse ($movements as $movement)
                    <li class="flex items-start gap-4 px-5 py-4 text-sm sm:px-6">
                        <span @class(['w-12 shrink-0 text-right font-semibold tabular-nums', 'text-emerald-700' => $movement->change > 0, 'text-rose-700' => $movement->change < 0])>{{ $movement->change > 0 ? '+' : '' }}{{ $movement->change }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">
                                {{ $movement->reason->label() }}
                                @if ($movement->order)
                                    · <a href="{{ route('admin.orders.show', $movement->order) }}" class="text-brand hover:underline">{{ $movement->order->invoice_number }}</a>
                                @endif
                            </p>
                            @if ($movement->note)
                                <p class="break-words text-slate-600">{{ $movement->note }}</p>
                            @endif
                            <p class="text-xs text-slate-500">{{ $movement->created_at->translatedFormat('j M Y, H:i') }} · {{ $movement->user?->name ?? 'Sistem' }}</p>
                        </div>
                        <span class="shrink-0 text-slate-600">Sisa <strong class="text-slate-900 tabular-nums">{{ $movement->stock_after }}</strong></span>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-500 sm:px-6">Belum ada perubahan stok yang tercatat.</li>
                @endforelse
            </ul>
            @if ($movements->hasPages())
                <div class="border-t border-slate-100 p-4">{{ $movements->onEachSide(1)->links() }}</div>
            @endif
        </section>
    </div>
</x-layouts.admin>
