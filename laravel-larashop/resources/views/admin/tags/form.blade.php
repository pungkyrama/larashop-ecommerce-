<x-layouts.admin :title="$tag->exists ? 'Edit Tag' : 'Tambah Tag'">
    <x-page-header :title="$tag->exists ? 'Edit Tag' : 'Tambah Tag'" />

    <form method="POST" action="{{ $tag->exists ? route('admin.tags.update', $tag) : route('admin.tags.store') }}" class="card max-w-xl space-y-5 p-6">
        @csrf
        @if ($tag->exists)
            @method('PUT')
        @endif

        <x-form.input name="name" label="Nama Tag" :value="$tag->name" required />

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.tags.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.admin>
