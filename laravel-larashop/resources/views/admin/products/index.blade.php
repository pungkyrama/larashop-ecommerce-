<x-layouts.admin title="Produk">
    <x-page-header title="Produk" description="Kelola katalog produk toko.">
        <x-slot:actions>
            @can('create', App\Models\Product::class)
                <a href="{{ route('admin.products.create') }}" class="btn btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Produk</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <form class="grid grid-cols-1 gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 xl:flex xl:items-end">
            <label class="filter-label xl:flex-1">Cari
                <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Nama atau SKU" maxlength="100" class="form-input mt-1">
            </label>
            <label class="filter-label">Kategori
                <select name="category" class="form-input mt-1">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $slug => $name)
                        <option value="{{ $slug }}" @selected($filters['category'] === $slug)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="filter-label">Stok
                <select name="stock" class="form-input mt-1">
                    <option value="">Semua Stok</option>
                    @foreach (['out' => 'Habis', 'low' => 'Menipis', 'safe' => 'Aman'] as $value => $label)
                        <option value="{{ $value }}" @selected($filters['stock'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="filter-label">Status
                <select name="status" class="form-input mt-1">
                    <option value="">Semua Status</option>
                    @foreach (['active' => 'Aktif', 'draft' => 'Draft', 'featured' => 'Unggulan'] as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex items-end gap-2">
                <button class="btn btn-secondary">Terapkan</button>
                @if (array_filter($filters))
                    <a href="{{ route('admin.products.index') }}" class="btn text-slate-600 hover:underline">Hapus filter</a>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Produk</th><th class="max-lg:hidden">Kategori</th><th class="max-md:hidden">Harga</th><th class="max-sm:hidden">Stok</th><th class="max-md:hidden">Status</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($products as $product)
                        @php $stockColor = match (true) { $product->stock === 0 => 'red', $product->stock <= config('shop.low_stock_threshold') => 'yellow', default => 'slate' }; @endphp
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $product->thumbnail_url }}" alt="" loading="lazy" width="48" height="48" class="size-12 shrink-0 rounded-lg object-cover">
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-900">{{ $product->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $product->sku }} · {{ $product->brand?->name ?? 'Tanpa brand' }}</p>
                                        <p class="mt-1 text-xs text-slate-600 md:hidden">
                                            {{ $product->price_label }}
                                            <span class="sm:hidden">· stok {{ $product->stock }}</span>
                                            @unless ($product->is_active)
                                                · Draft
                                            @endunless
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="max-lg:hidden">{{ $product->category->name }}</td>
                            <td class="font-medium whitespace-nowrap max-md:hidden">{{ $product->price_label }}</td>
                            <td class="max-sm:hidden">
                                <a href="{{ route('admin.inventory.show', $product) }}" title="Ubah stok" class="rounded-md focus-visible:outline-2 focus-visible:outline-brand">
                                    <x-badge :color="$stockColor">{{ $product->stock === 0 ? 'Habis' : $product->stock }}</x-badge>
                                </a>
                                @if ($product->variants_count)
                                    <span class="block text-xs whitespace-nowrap text-slate-500">{{ $product->variants_count }} varian</span>
                                @endif
                            </td>
                            <td class="space-x-1 max-md:hidden">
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
        <div class="border-t border-slate-100 p-4">{{ $products->onEachSide(1)->links() }}</div>
    </div>
</x-layouts.admin>
