<x-layouts.admin title="Tag">
    <x-page-header title="Tag" description="Label untuk memudahkan pencarian produk.">
        <x-slot:actions>
            <a href="{{ route('admin.tags.create') }}" class="btn btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Tag</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <form class="flex gap-3 border-b border-slate-100 p-4">
            <input type="search" name="search" value="{{ request('search') }}" aria-label="Cari tag" placeholder="Cari tag..." class="form-input max-w-xs">
            <button class="btn btn-secondary">Cari</button>
        </form>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Nama Tag</th><th>Slug</th><th>Dipakai di</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tags as $tag)
                        <tr>
                            <td><x-badge color="brand"># {{ $tag->name }}</x-badge></td>
                            <td class="text-slate-500">{{ $tag->slug }}</td>
                            <td>{{ $tag->products_count }} produk</td>
                            <td class="text-right whitespace-nowrap">
                                <x-edit-button :href="route('admin.tags.edit', $tag)" />
                                <x-delete-button :action="route('admin.tags.destroy', $tag)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-10 text-center text-slate-500">Belum ada tag.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $tags->onEachSide(1)->links() }}</div>
    </div>
</x-layouts.admin>
