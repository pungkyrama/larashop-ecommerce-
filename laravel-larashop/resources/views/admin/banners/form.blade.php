<x-layouts.admin :title="$banner->exists ? 'Edit Banner' : 'Tambah Banner'">
    <x-page-header :title="$banner->exists ? 'Edit Banner' : 'Tambah Banner'" />

    <form method="POST" enctype="multipart/form-data"
        action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}"
        class="card max-w-2xl space-y-5 p-6">
        @csrf
        @if ($banner->exists)
            @method('PUT')
        @endif

        <x-form.input name="title" label="Judul" :value="$banner->title" required />
        <x-form.input name="subtitle" label="Sub Judul" :value="$banner->subtitle" />
        <x-form.file name="image" label="Gambar Banner" :current="$banner->exists ? $banner->image_url : null" hint="Tampil selebar layar di beranda. Pakai foto mendatar 1920 × 1080, di bawah 300 kB supaya cepat (maks 4 MB). Letakkan objeknya di sisi kanan, karena tulisan ada di kiri dan ponsel hanya menampilkan bagian kanan foto." />
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-form.input name="link" label="Link Tujuan" :value="$banner->link" placeholder="/products?category=elektronik" />
            <x-form.input name="sort_order" type="number" label="Urutan" :value="$banner->sort_order" min="0" required />
        </div>
        <x-form.checkbox name="is_active" label="Aktif" :checked="$banner->is_active" />

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.banners.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.admin>
