<x-layouts.admin :title="$courier->exists ? 'Edit Kurir' : 'Tambah Kurir'">
    <x-page-header :title="$courier->exists ? 'Edit Kurir' : 'Tambah Kurir'" />

    <form method="POST" action="{{ $courier->exists ? route('admin.couriers.update', $courier) : route('admin.couriers.store') }}" class="card max-w-2xl space-y-5 p-6">
        @csrf
        @if ($courier->exists)
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-form.input name="name" label="Nama Kurir" :value="$courier->name" placeholder="JNE" required />
            <x-form.input name="service" label="Layanan" :value="$courier->service" placeholder="REG" required />
            <x-form.input name="code" label="Kode Unik" :value="$courier->code" placeholder="jne-reg" required />
        </div>

        <section class="border-t border-slate-100 pt-5">
            <h3 class="font-semibold">Tarif per kilogram</h3>
            <p class="mt-1 text-sm text-slate-500">
                Asal kirim {{ config('shop.shipping_origin.city') }}. Berat dibulatkan ke atas per kilogram, minimal 1 kg.
                Kosongkan tarif dan estimasi jika kurir ini tidak melayani suatu wilayah.
            </p>
            @error('rates')
                <p role="alert" class="form-error">{{ $message }}</p>
            @enderror

            <div class="mt-4 divide-y divide-slate-100">
                @foreach (App\Enums\ShippingZone::cases() as $zone)
                    @php $rate = $courier->rates[$zone->value] ?? null; @endphp
                    <div class="grid grid-cols-2 items-start gap-x-4 gap-y-2 py-3 sm:grid-cols-[minmax(0,1fr)_9rem_9rem]">
                        <p class="col-span-2 text-sm font-medium text-slate-700 sm:col-span-1 sm:pt-2">{{ $zone->label() }}</p>
                        <x-form.input name="rates[{{ $zone->value }}][cost]" type="number" :value="$rate['cost'] ?? null" min="0" max="1000000" placeholder="Rp per kg" aria-label="Tarif per kg ke {{ $zone->label() }}" />
                        <x-form.input name="rates[{{ $zone->value }}][estimate]" :value="$rate['estimate'] ?? null" maxlength="50" placeholder="2-3 hari" aria-label="Estimasi ke {{ $zone->label() }}" />
                    </div>
                @endforeach
            </div>
        </section>

        <x-form.checkbox name="is_active" label="Aktif" description="Bisa dipilih saat checkout" :checked="$courier->is_active" />

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.couriers.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.admin>
