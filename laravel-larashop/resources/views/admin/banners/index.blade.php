<x-layouts.admin title="Banner">
    <x-page-header title="Banner" description="Slide selebar layar di beranda toko. Kategori pada slide pertama juga tampil paling depan di beranda.">
        <x-slot:actions>
            <a href="{{ route('admin.banners.create') }}" class="btn btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Banner</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($banners as $banner)
            @php
                [$color, $label] = match ($banner->state) {
                    'live' => ['green', 'Tayang'],
                    'scheduled' => ['blue', 'Terjadwal'],
                    'ended' => ['red', 'Berakhir'],
                    'off' => ['slate', 'Nonaktif'],
                };
            @endphp
            <div class="card overflow-hidden">
                <img src="{{ $banner->image_url }}" alt="" class="aspect-video w-full object-cover">
                <div class="space-y-3 p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold">{{ $banner->title }}</p>
                            <p class="text-sm text-slate-500">{{ $banner->subtitle }}</p>
                        </div>
                        <x-badge :color="$color">{{ $label }}</x-badge>
                    </div>
                    @if ($banner->starts_at || $banner->ends_at)
                        <dl class="grid grid-cols-[auto_1fr] gap-x-3 text-sm text-slate-600">
                            @if ($banner->starts_at)
                                <dt>Mulai</dt><dd>{{ $banner->starts_at->translatedFormat('j M Y, H:i') }}</dd>
                            @endif
                            @if ($banner->ends_at)
                                <dt>Berakhir</dt><dd>{{ $banner->ends_at->translatedFormat('j M Y, H:i') }}</dd>
                            @endif
                        </dl>
                    @endif
                    <div class="flex items-center justify-between border-t border-slate-100 pt-3 text-sm text-slate-500">
                        <span>Urutan #{{ $banner->sort_order }}</span>
                        <div>
                            <x-edit-button :href="route('admin.banners.edit', $banner)" />
                            <x-delete-button :action="route('admin.banners.destroy', $banner)" />
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="card p-10 text-center text-slate-500 sm:col-span-2 xl:col-span-3">Belum ada banner.</div>
        @endforelse
    </div>

    {{ $banners->onEachSide(1)->links() }}
</x-layouts.admin>
