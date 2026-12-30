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
            <x-form.input name="cost" type="number" label="Ongkir (Rp)" :value="$courier->cost" min="0" required />
            <x-form.input name="estimate" label="Estimasi" :value="$courier->estimate" placeholder="2-3 hari" required />
        </div>
        <x-form.checkbox name="is_active" label="Aktif" description="Bisa dipilih saat checkout" :checked="$courier->is_active" />

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.couriers.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.admin>
