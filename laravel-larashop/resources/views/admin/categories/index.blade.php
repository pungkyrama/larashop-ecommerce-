<x-layouts.admin title="Kategori">
    <x-page-header title="Kategori" description="Kelompokkan produk berdasarkan kategori.">
        <x-slot:actions>
            <a href="{{ route('admin.categories.create') }}" class="btn btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Kategori</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <form class="flex gap-3 border-b border-slate-100 p-4">
            <input type="search" name="search" value="{{ request('search') }}" aria-label="Cari kategori" placeholder="Cari kategori..." class="form-input max-w-xs">
            <button class="btn btn-secondary">Cari</button>
        </form>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Kategori</th><th>Jumlah Produk</th><th>Status</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($categories as $category)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $category->image_url }}" alt="" class="size-10 rounded-lg object-cover">
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $category->name }}</p>
                                        <p class="text-xs text-slate-500">/{{ $category->slug }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $category->products_count }} produk</td>
                            <td>
                                <x-badge :color="$category->is_active ? 'green' : 'slate'">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <x-edit-button :href="route('admin.categories.edit', $category)" />
                                <x-delete-button :action="route('admin.categories.destroy', $category)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-10 text-center text-slate-500">Belum ada kategori.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $categories->onEachSide(1)->links() }}</div>
    </div>
</x-layouts.admin>
