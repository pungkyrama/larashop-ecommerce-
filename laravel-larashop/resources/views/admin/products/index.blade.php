<x-layouts.admin title="Produk">
    <x-page-header title="Produk" description="Kelola katalog produk toko.">
        <x-slot:actions>
            @can('create', App\Models\Product::class)
                <a href="{{ route('admin.products.create') }}" class="btn btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Produk</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <form class="flex flex-wrap gap-3 border-b border-slate-100 p-4">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama / SKU..." class="form-input max-w-xs">
            <select name="category" class="form-input w-auto">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $slug => $name)
                    <option value="{{ $slug }}" @selected(request('category') === $slug)>{{ $name }}</option>
                @endforeach
            </select>
            <select name="stock" class="form-input w-auto">
                <option value="">Semua Stok</option>
                <option value="low" @selected(request('stock') === 'low')>Stok Menipis</option>
            </select>
            <button class="btn btn-secondary">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $product->thumbnail_url }}" alt="" class="size-12 rounded-lg object-cover">
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $product->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $product->sku }} · {{ $product->brand?->name ?? 'Tanpa brand' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $product->category->name }}</td>
                            <td class="font-medium">{{ rupiah($product->price) }}</td>
                            <td>
                                <x-badge :color="$product->stock <= config('shop.low_stock_threshold') ? 'red' : 'slate'">{{ $product->stock }}</x-badge>
                            </td>
                            <td class="space-x-1">
                                <x-badge :color="$product->is_active ? 'green' : 'slate'">{{ $product->is_active ? 'Aktif' : 'Draft' }}</x-badge>
                                @if ($product->is_featured)
                                    <x-badge color="yellow">Unggulan</x-badge>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @can('update', $product)
                                    <x-edit-button :href="route('admin.products.edit', $product)" />
                                @endcan
                                {{-- Tombol hapus hanya muncul untuk admin (ProductPolicy@delete) --}}
                                @can('delete', $product)
                                    <x-delete-button :action="route('admin.products.destroy', $product)" message="Hapus produk {{ $product->name }}?" />
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-slate-500">Produk tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $products->links() }}</div>
    </div>
</x-layouts.admin>
