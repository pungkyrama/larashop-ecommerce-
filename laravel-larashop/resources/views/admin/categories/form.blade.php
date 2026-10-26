{{-- Satu view untuk Tambah & Edit: dibedakan dengan $category->exists --}}
<x-layouts.admin :title="$category->exists ? 'Edit Kategori' : 'Tambah Kategori'">
    <x-page-header :title="$category->exists ? 'Edit Kategori' : 'Tambah Kategori'" />

    <form method="POST" enctype="multipart/form-data"
        action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
        class="card max-w-2xl space-y-5 p-6">
        @csrf
        @if ($category->exists)
            @method('PUT')
        @endif

        <x-form.input name="name" label="Nama Kategori" :value="$category->name" required />
        <x-form.textarea name="description" label="Deskripsi" :value="$category->description" />
        <x-form.file name="image" label="Gambar" :current="$category->image ? $category->image_url : null" />
        <x-form.checkbox name="is_active" label="Aktif" description="Kategori tampil di aplikasi toko" :checked="$category->is_active" />

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.admin>
