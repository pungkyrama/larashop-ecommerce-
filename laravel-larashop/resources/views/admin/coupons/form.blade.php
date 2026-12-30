<x-layouts.admin :title="$coupon->exists ? 'Edit Kupon' : 'Tambah Kupon'">
    <x-page-header :title="$coupon->exists ? 'Edit Kupon' : 'Tambah Kupon'" />

    <form method="POST" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="card max-w-3xl space-y-5 p-6">
        @csrf
        @if ($coupon->exists)
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-form.input name="code" label="Kode Kupon" :value="$coupon->code" placeholder="HEMAT10" class="uppercase" required />
            <x-form.select name="type" label="Tipe Potongan" :options="['fixed' => 'Nominal (Rp)', 'percent' => 'Persentase (%)']" :value="$coupon->type" />
            <x-form.input name="value" type="number" label="Nilai Potongan" :value="$coupon->value" hint="Isi nominal Rupiah atau angka persen" required />
            <x-form.input name="max_discount" type="number" label="Maks. Potongan (Rp)" :value="$coupon->max_discount" hint="Khusus tipe persen, kosongkan jika tanpa batas" />
            <x-form.input name="min_purchase" type="number" label="Minimal Belanja (Rp)" :value="$coupon->min_purchase" required />
            <x-form.input name="usage_limit" type="number" label="Kuota Pemakaian" :value="$coupon->usage_limit" hint="Kosongkan jika tanpa batas" />
            <x-form.input name="starts_at" type="datetime-local" label="Mulai Berlaku" :value="$coupon->starts_at?->format('Y-m-d\TH:i')" />
            <x-form.input name="expires_at" type="datetime-local" label="Berakhir" :value="$coupon->expires_at?->format('Y-m-d\TH:i')" />
        </div>
        <x-form.input name="description" label="Deskripsi" :value="$coupon->description" />
        <x-form.checkbox name="is_active" label="Aktif" :checked="$coupon->is_active" />

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.coupons.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.admin>
