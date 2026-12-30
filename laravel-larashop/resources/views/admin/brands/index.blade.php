<x-layouts.admin title="Brand">
    <x-page-header title="Brand" description="Daftar merek produk.">
        <x-slot:actions>
            <a href="{{ route('admin.brands.create') }}" class="btn btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Brand</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <form class="flex gap-3 border-b border-slate-100 p-4">
            <input type="search" name="search" value="{{ request('search') }}" aria-label="Cari brand" placeholder="Cari brand..." class="form-input max-w-xs">
            <button class="btn btn-secondary">Cari</button>
        </form>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Brand</th><th>Deskripsi</th><th>Jumlah Produk</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($brands as $brand)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $brand->logo_url }}" alt="" class="size-10 rounded-lg object-cover">
                                    <p class="font-medium text-slate-900">{{ $brand->name }}</p>
                                </div>
                            </td>
                            <td class="max-w-xs truncate text-slate-500">{{ $brand->description ?? '-' }}</td>
                            <td>{{ $brand->products_count }} produk</td>
                            <td class="text-right whitespace-nowrap">
                                <x-edit-button :href="route('admin.brands.edit', $brand)" />
                                <x-delete-button :action="route('admin.brands.destroy', $brand)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-10 text-center text-slate-500">Belum ada brand.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $brands->onEachSide(1)->links() }}</div>
    </div>
</x-layouts.admin>
