@php
    $query = array_filter(['search' => $filters['search'], 'category' => $filters['category'], 'status' => $filters['status']]);
    $tabs = ['' => ['Semua', 'all'], 'out' => ['Habis', 'out'], 'low' => ['Menipis', 'low'], 'safe' => ['Aman', 'safe']];
    $threshold = config('shop.low_stock_threshold');
@endphp

<x-layouts.admin title="Stok">
    <x-page-header title="Stok" description="Menipis berarti tersisa 1–{{ $threshold }} unit. Setiap varian punya stok sendiri, dan setiap perubahan dicatat beserta petugasnya." />

    <nav aria-label="Keadaan stok" class="flex flex-wrap gap-2">
        @foreach ($tabs as $value => [$label, $key])
            <a href="{{ route('admin.inventory.index', array_filter(['stock' => $value, ...$query])) }}" class="tab" @if ((string) $filters['stock'] === $value) aria-current="true" @endif>
                {{ $label }} <span class="opacity-75">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="card overflow-hidden">
        <form class="grid grid-cols-1 gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:flex lg:items-end">
            <input type="hidden" name="stock" value="{{ $filters['stock'] }}">
            <label class="filter-label lg:flex-1">Cari
                <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Nama atau SKU" maxlength="100" class="form-input mt-1">
            </label>
            <label class="filter-label">Kategori
                <select name="category" class="form-input mt-1">
                    <option value="">Semua</option>
                    @foreach ($categories as $slug => $name)
                        <option value="{{ $slug }}" @selected($filters['category'] === $slug)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="filter-label">Status produk
                <select name="status" class="form-input mt-1">
                    <option value="">Semua</option>
                    <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                    <option value="draft" @selected($filters['status'] === 'draft')>Draft</option>
                </select>
            </label>
            <div class="flex items-end gap-2">
                <button class="btn btn-secondary">Terapkan</button>
                @if ($query)
                    <a href="{{ route('admin.inventory.index', array_filter(['stock' => $filters['stock']])) }}" class="btn text-slate-600 hover:underline">Hapus filter</a>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Produk</th><th class="max-md:hidden">SKU</th><th class="text-right">Stok</th><th class="text-right max-md:hidden">Terjual</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        @php $label = App\Models\ProductVariant::labelOf($item->variant_options); @endphp
                        <tr>
                            <td>
                                <span class="font-medium text-slate-900">{{ $item->name }}</span>
                                @if (! $item->is_active)
                                    <x-badge>Draft</x-badge>
                                @elseif (! $item->variant_active)
                                    <x-badge>Varian nonaktif</x-badge>
                                @endif
                                @if ($label)
                                    <span class="block text-slate-700">{{ $label }}</span>
                                @endif
                                <span class="block text-xs text-slate-500 md:hidden">{{ $item->stock_sku }} · {{ (int) $item->sold_quantity }} terjual</span>
                            </td>
                            <td class="whitespace-nowrap max-md:hidden">{{ $item->stock_sku }}</td>
                            <td class="text-right whitespace-nowrap">
                                <x-badge :color="match (true) { $item->stock_left === 0 => 'red', $item->stock_left <= $threshold => 'yellow', default => 'slate' }">{{ $item->stock_left === 0 ? 'Habis' : $item->stock_left }}</x-badge>
                            </td>
                            <td class="text-right tabular-nums max-md:hidden">{{ (int) $item->sold_quantity }}</td>
                            <td class="text-right"><a href="{{ route('admin.inventory.show', array_filter(['product' => $item, 'variant' => $item->variant_id])) }}" class="btn btn-secondary btn-sm">Ubah<span class="sr-only"> stok {{ $item->name }} {{ $label }}</span></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-slate-500">Tidak ada produk.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $items->onEachSide(1)->links() }}</div>
    </div>
</x-layouts.admin>
