<x-layouts.admin :title="$product->exists ? 'Edit Produk' : 'Tambah Produk'">
    <x-page-header :title="$product->exists ? 'Edit Produk' : 'Tambah Produk'" />

    <form method="POST" enctype="multipart/form-data"
        action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
        class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @csrf
        @if ($product->exists)
            @method('PUT')
            <input type="hidden" name="version" value="{{ $product->formVersion() }}">
        @endif

        @error('version')
            @php
                // Nilai terbaru dari petugas lain, supaya bisa dibandingkan dengan isian yang belum tersimpan.
                $latest = collect(['name' => 'Nama', 'sku' => 'SKU', 'price' => 'Harga', 'weight' => 'Berat', 'description' => 'Deskripsi'])
                    ->reject(fn ($label, $field) => $field === 'price' && $product->hasVariants())
                    ->filter(fn ($label, $field) => (string) old($field) !== (string) $product->{$field});
            @endphp
            <div role="alert" class="rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-600/20 lg:col-span-3">
                <p class="font-semibold">{{ $message }}</p>
                @if ($latest->isNotEmpty())
                    <p class="mt-2">Nilai yang tersimpan sekarang dan berbeda dari isian Anda:</p>
                    <ul class="mt-1 list-disc space-y-1 pl-5">
                        @foreach ($latest as $field => $label)
                            <li>{{ $label }}: {{ $field === 'price' ? rupiah($product->price) : Str::limit((string) $product->{$field}, 200) }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @enderror

        {{-- Kolom kiri --}}
        <div class="space-y-6 lg:col-span-2">
            <div class="card space-y-5 p-6">
                <h3 class="font-semibold">Informasi Produk</h3>
                <x-form.input name="name" label="Nama Produk" :value="$product->name" required />
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-form.input name="sku" label="SKU" :value="$product->sku" placeholder="SKU-0001" required />
                    <x-form.select name="category_id" label="Kategori" :options="$categories" :value="$product->category_id" placeholder="- Pilih Kategori -" required />
                    <x-form.select name="brand_id" label="Brand" :options="$brands" :value="$product->brand_id" placeholder="- Tanpa Brand -" />
                    <x-form.input name="weight" type="number" label="Berat (gram)" :value="$product->weight ?? 0" min="0" required />
                </div>
                <x-form.textarea name="description" label="Deskripsi" :value="$product->description" rows="6" />
            </div>

            <div class="card space-y-5 p-6">
                <h3 class="font-semibold">Galeri Foto <span class="text-sm font-normal text-slate-500">(maks. 5 foto sekaligus)</span></h3>

                @if ($product->exists && $product->images->isNotEmpty())
                    <div class="grid grid-cols-3 gap-3 sm:grid-cols-5">
                        @foreach ($product->images as $image)
                            <label class="group relative block cursor-pointer">
                                <img src="{{ $image->url }}" alt="" class="aspect-square w-full rounded-lg object-cover ring-1 ring-slate-200">
                                <span class="absolute inset-x-1 bottom-1 flex items-center gap-1 rounded bg-white/90 px-1.5 py-0.5 text-[11px] text-rose-600">
                                    <input type="checkbox" name="delete_images[]" value="{{ $image->id }}" class="accent-rose-600"> Hapus
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif

                <input type="file" name="images[]" multiple accept="image/*" aria-label="Tambah foto galeri"
                    class="block w-full text-sm text-slate-500 file:mr-4 file:rounded-lg file:border-0 file:bg-brand/5 file:px-4 file:py-2 file:text-sm file:font-medium file:text-brand hover:file:bg-brand/10">
                @error('images')
                    <p class="form-error">{{ $message }}</p>
                @enderror
                @error('images.*')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Kolom kanan --}}
        <div class="space-y-6">
            <div class="card space-y-5 p-6">
                <h3 class="font-semibold">Harga & Stok</h3>
                @if ($product->hasVariants())
                    <p class="text-sm">Harga <strong>{{ $product->price_label }}</strong></p>
                @else
                    <x-form.input name="price" type="number" label="Harga (Rp)" :value="$product->price" min="0" required />
                @endif
                @if ($product->exists)
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <p>Stok <strong>{{ $product->stock }}</strong></p>
                        <a href="{{ route('admin.inventory.show', $product) }}" class="font-medium text-brand hover:underline">Ubah stok</a>
                    </div>
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <p>{{ $product->hasVariants() ? 'Harga diatur di setiap varian' : 'Belum ada varian' }}</p>
                        <a href="{{ route('admin.products.variants.index', $product) }}" class="font-medium text-brand hover:underline">{{ $product->hasVariants() ? 'Ubah varian' : 'Buat varian' }}</a>
                    </div>
                @else
                    <x-form.input name="stock" type="number" label="Stok awal" :value="0" min="0" required />
                @endif
            </div>

            <div class="card space-y-5 p-6">
                <h3 class="font-semibold">Thumbnail</h3>
                <x-form.file name="thumbnail" :current="$product->exists ? $product->thumbnail_url : null" />
            </div>

            <div class="card space-y-3 p-6">
                <h3 class="font-semibold">Tag</h3>
                {{-- Many-to-Many: pilih banyak tag --}}
                @php $selectedTags = old('tags', $product->exists ? $product->tags->pluck('id')->all() : []); @endphp
                <div class="flex flex-wrap gap-2">
                    @foreach ($tags as $tag)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="tags[]" value="{{ $tag->id }}" class="peer sr-only" @checked(in_array($tag->id, $selectedTags))>
                            <span class="inline-block rounded-full px-3 py-1 text-xs font-medium text-slate-600 ring-1 ring-slate-300 peer-checked:bg-brand peer-checked:text-white peer-checked:ring-brand">
                                {{ $tag->name }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="card space-y-4 p-6">
                <x-form.checkbox name="is_active" label="Aktif" description="Tampilkan produk di toko" :checked="$product->is_active" />
                <x-form.checkbox name="is_featured" label="Produk Unggulan" description="Tampil di halaman beranda" :checked="$product->is_featured" />
            </div>

            <div class="flex gap-3">
                <a href="{{ route('admin.products.index') }}" class="btn btn-secondary flex-1">Batal</a>
                <button class="btn btn-primary flex-1">Simpan</button>
            </div>
        </div>
    </form>
</x-layouts.admin>
