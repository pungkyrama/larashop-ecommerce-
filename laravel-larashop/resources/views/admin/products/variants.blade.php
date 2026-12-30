<x-layouts.admin title="Varian Produk">
    <x-page-header :title="'Varian '.$product->name" :description="$product->sku">
        <x-slot:actions>
            <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-secondary">Edit produk</a>
            <a href="{{ route('admin.inventory.show', $product) }}" class="btn btn-secondary">Stok</a>
        </x-slot:actions>
    </x-page-header>

    @error('version')
        <p role="alert" class="rounded-xl bg-amber-50 p-4 text-sm font-semibold text-amber-900 ring-1 ring-amber-600/20">{{ $message }}</p>
    @enderror
    @error('variant')
        <p role="alert" class="rounded-xl bg-amber-50 p-4 text-sm font-semibold text-amber-900 ring-1 ring-amber-600/20">{{ $message }}</p>
    @enderror

    @if ($product->variants->isNotEmpty())
        <form method="POST" action="{{ route('admin.products.variants.update', $product) }}" class="card overflow-hidden">
            @csrf
            @method('PUT')
            <input type="hidden" name="version" value="{{ $version }}">
            <div class="px-5 py-5 sm:px-6">
                <h3 class="font-semibold">{{ $product->variants->count() }} Varian</h3>
                <p class="mt-1 text-sm text-slate-600">
                    Varian yang nonaktif tidak bisa dibeli dan stoknya tidak dihitung.
                    @if ($photos === [])
                        Untuk memberi foto sendiri pada varian, tambahkan dulu fotonya ke galeri di halaman edit produk.
                    @endif
                </p>
            </div>
            <ul class="divide-y divide-slate-100 border-t border-slate-100">
                @foreach ($product->variants as $variant)
                    @php $field = "variants[{$variant->id}]"; @endphp
                    <li class="space-y-4 px-5 py-5 sm:px-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h4 class="font-medium">{{ $variant->label }}</h4>
                            <div class="flex items-center gap-3 text-sm">
                                <a href="{{ route('admin.inventory.show', [$product, 'variant' => $variant]) }}" class="font-medium text-brand hover:underline">Stok {{ $variant->stock }}<span class="sr-only">, ubah stok {{ $variant->label }}</span></a>
                                @if ($variant->stock === 0)
                                    <button form="delete-variant-{{ $variant->id }}" class="min-h-9 font-medium text-rose-700 hover:underline">Hapus<span class="sr-only"> varian {{ $variant->label }}</span></button>
                                @endif
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-[2fr_1fr_1fr_1fr_auto]">
                            <x-form.input name="{{ $field }}[sku]" label="SKU" :value="$variant->sku" maxlength="50" required />
                            <x-form.input name="{{ $field }}[price]" type="number" label="Harga (Rp)" :value="$variant->price" min="0" required />
                            <x-form.input name="{{ $field }}[weight]" type="number" label="Berat (gram)" :value="$variant->weight" min="0" required />
                            @if ($photos !== [])
                                <x-form.select name="{{ $field }}[product_image_id]" label="Foto" :options="$photos" :value="$variant->product_image_id" placeholder="Foto utama" />
                            @endif
                            <div class="flex items-end pb-2.5 xl:col-start-5"><x-form.checkbox name="{{ $field }}[is_active]" label="Aktif" :checked="$variant->is_active" /></div>
                        </div>
                    </li>
                @endforeach
            </ul>
            @if ($photos !== [])
                <div class="border-t border-slate-100 px-5 py-5 sm:px-6">
                    <p class="text-sm font-medium">Foto galeri</p>
                    <ul class="mt-2 flex flex-wrap gap-3 text-center text-xs text-slate-600">
                        @foreach ($product->images as $image)
                            <li><img src="{{ $image->url }}" alt="" width="64" height="64" class="size-16 rounded-lg object-cover ring-1 ring-slate-200">{{ $photos[$image->id] }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6"><button class="btn btn-primary">Simpan Varian</button></div>
        </form>

        {{-- Formulir hapus berada di luar formulir utama, karena formulir tidak boleh bersarang --}}
        @foreach ($product->variants->where('stock', 0) as $variant)
            <form id="delete-variant-{{ $variant->id }}" method="POST" action="{{ route('admin.products.variants.destroy', [$product, $variant]) }}" data-confirm="Hapus varian {{ $variant->label }}?">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    @endif

    <section class="card space-y-5 p-5 sm:p-6" id="tambah">
        <div>
            <h3 class="font-semibold">{{ $product->hasVariants() ? 'Tambah Varian' : 'Buat Varian' }}</h3>
            <p class="mt-1 text-sm text-slate-600">
                Tulis isi pilihan dan pisahkan dengan koma. Semua kombinasinya dibuatkan barisnya.
                @if ($names === [])
                    Pilihan kedua boleh dikosongkan.
                @endif
            </p>
        </div>

        <form action="{{ route('admin.products.variants.index', $product) }}#tambah" class="space-y-4">
            @foreach ($names === [] ? ['Pilihan 1', 'Pilihan 2'] : $names as $index => $name)
                @php
                    $typedName = $names[$index] ?? (string) str(is_string($value = request("names.{$index}")) ? $value : '')->squish();
                    $typedValues = is_string($value = request("values.{$index}")) ? $value : '';
                @endphp
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-[1fr_2fr]">
                    @if ($names === [])
                        <label class="form-label">{{ $name }}
                            <input name="names[{{ $index }}]" value="{{ $typedName }}" maxlength="30" placeholder="{{ ['Ukuran', 'Warna'][$index] }}" class="form-input mt-1.5 font-normal">
                        </label>
                    @endif
                    <label @class(['form-label', 'sm:col-span-2' => $names !== []])>Isi {{ $name }}
                        <input name="values[{{ $index }}]" value="{{ $typedValues }}" maxlength="500" placeholder="{{ ['S, M, L, XL', 'Putih, Hitam'][$index] }}" class="form-input mt-1.5 font-normal">
                    </label>
                </div>
            @endforeach
            @if ($problem)
                <p role="alert" class="form-error">{{ $problem }}</p>
            @endif
            <button class="btn btn-secondary">Buat Daftar Kombinasi</button>
        </form>

        @if ($combinations?->isEmpty())
            <p role="status" class="text-sm text-slate-700">Semua kombinasi itu sudah ada.</p>
        @elseif ($combinations)
            <form method="POST" action="{{ route('admin.products.variants.store', $product) }}" class="space-y-5 border-t border-slate-100 pt-5">
                @csrf
                @foreach (array_keys($choices) as $name)
                    <input type="hidden" name="names[]" value="{{ $name }}">
                @endforeach
                <p class="text-sm text-slate-700">
                    @if ($product->hasVariants())
                        Stok yang Anda isi dicatat sebagai stok awal varian.
                    @else
                        Stok produk sekarang <strong>{{ $product->stock }}</strong> unit. Bagi stok itu ke semua varian, jumlahnya harus tetap {{ $product->stock }}.
                    @endif
                </p>
                @foreach (['names', 'stock'] as $key)
                    @error($key)
                        <p role="alert" class="form-error">{{ $message }}</p>
                    @enderror
                @endforeach
                <ul class="space-y-5">
                    @foreach ($combinations as $index => $options)
                        @php
                            $field = "variants[{$index}]";
                            $suffix = collect($options)->map(fn ($option) => Str::upper(Str::slug($option['value'])))->implode('-');
                        @endphp
                        <li class="space-y-3 rounded-xl p-4 ring-1 ring-slate-200">
                            <h4 class="font-medium">{{ App\Models\ProductVariant::labelOf($options) }}</h4>
                            @foreach ($options as $option)
                                <input type="hidden" name="{{ $field }}[values][]" value="{{ $option['value'] }}">
                            @endforeach
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-[2fr_1fr_1fr_1fr]">
                                <x-form.input name="{{ $field }}[sku]" label="SKU" :value="Str::limit($product->sku.'-'.$suffix, 50, '')" maxlength="50" required />
                                <x-form.input name="{{ $field }}[price]" type="number" label="Harga (Rp)" :value="$product->price" min="0" required />
                                <x-form.input name="{{ $field }}[weight]" type="number" label="Berat (gram)" :value="$product->weight" min="0" required />
                                <x-form.input name="{{ $field }}[stock]" type="number" label="Stok" :value="$product->stock === 0 ? 0 : null" min="0" required />
                            </div>
                        </li>
                    @endforeach
                </ul>
                <button class="btn btn-primary">Simpan {{ $combinations->count() }} Varian</button>
            </form>
        @endif
    </section>
</x-layouts.admin>
