<x-layouts.admin :title="$brand->exists ? 'Edit Brand' : 'Tambah Brand'">
    <x-page-header :title="$brand->exists ? 'Edit Brand' : 'Tambah Brand'" />

    <form method="POST" enctype="multipart/form-data"
        action="{{ $brand->exists ? route('admin.brands.update', $brand) : route('admin.brands.store') }}"
        class="card max-w-2xl space-y-5 p-6">
        @csrf
        @if ($brand->exists)
            @method('PUT')
        @endif

        <x-form.input name="name" label="Nama Brand" :value="$brand->name" required />
        <x-form.textarea name="description" label="Deskripsi" :value="$brand->description" />
        <x-form.file name="logo" label="Logo" :current="$brand->logo ? $brand->logo_url : null" />

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.brands.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.admin>
