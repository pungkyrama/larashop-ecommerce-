@props(['title' => 'Dashboard'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }} Admin</title>
    <x-favicon />
    {{-- Dijalankan sebelum halaman tampil, supaya sidebar tidak berubah lebar sesudahnya --}}
    <script>document.documentElement.dataset.sidebar = localStorage.getItem('admin-sidebar') ?? 'full'</script>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-50 font-sans text-slate-900 antialiased">
    {{-- Backdrop untuk sidebar mobile --}}
    <div id="sidebar-backdrop" data-sidebar-close class="fixed inset-0 z-30 hidden bg-ink/50 lg:hidden"></div>

    {{-- ================= SIDEBAR ================= --}}
    {{-- visibility hanya dianimasikan saat menutup. Jika ikut saat membuka, tombol di dalamnya belum bisa difokus. --}}
    <aside id="sidebar" aria-label="Menu panel" class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-night text-white transition-[translate,visibility] duration-200 motion-reduce:transition-none max-lg:invisible max-lg:-translate-x-full max-lg:data-open:visible max-lg:data-open:translate-x-0 max-lg:data-open:transition-[translate] lg:mini:w-18">
        <div class="flex h-16 shrink-0 items-center gap-2 border-b border-white/10 px-5 lg:mini:justify-center lg:mini:px-0">
            <a href="{{ route('admin.dashboard') }}" class="rounded-md focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold">
                <x-logo variant="negative" class="h-8 lg:mini:hidden" />
                <x-logo variant="negative" symbol class="hidden h-9 lg:mini:block" />
            </a>
            <span class="ml-auto rounded-md bg-white/10 px-1.5 py-0.5 text-[10px] font-semibold text-gold uppercase lg:mini:hidden">Admin</span>
            <button type="button" data-sidebar-close aria-label="Tutup menu" class="-mr-2 rounded-lg p-2 text-white/80 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-gold lg:hidden">
                <i data-lucide="x" class="size-5"></i>
            </button>
        </div>

        <nav aria-label="Utama" class="flex-1 space-y-6 overflow-x-hidden overflow-y-auto [scrollbar-color:rgb(255_255_255/0.25)_transparent] [scrollbar-width:thin] px-3 py-6 text-sm lg:mini:space-y-3">
            <div class="space-y-1">
                <x-sidebar-link :href="route('admin.dashboard')" icon="layout-dashboard" :active="request()->routeIs('admin.dashboard')">Dashboard</x-sidebar-link>
            </div>

            <x-sidebar-group title="Penjualan">
                <x-sidebar-link :href="route('admin.orders.index')" icon="receipt" :active="request()->routeIs('admin.orders.*')">Pesanan</x-sidebar-link>
                <x-sidebar-link :href="route('admin.payments.index')" icon="credit-card" :active="request()->routeIs('admin.payments.*')" :count="$waitingPayments" count-label="pembayaran perlu diperiksa">Pembayaran</x-sidebar-link>
                <x-sidebar-link :href="route('admin.returns.index')" icon="undo-2" :active="request()->routeIs('admin.returns.*')" :count="$waitingReturns" count-label="retur perlu ditindak">Retur</x-sidebar-link>
                <x-sidebar-link :href="route('admin.reviews.index')" icon="star" :active="request()->routeIs('admin.reviews.*')" :count="$waitingPhotos" count-label="foto menunggu persetujuan">Ulasan</x-sidebar-link>
                <x-sidebar-link :href="route('admin.couriers.index')" icon="truck" :active="request()->routeIs('admin.couriers.*')">Kurir</x-sidebar-link>
            </x-sidebar-group>

            <x-sidebar-group title="Katalog">
                <x-sidebar-link :href="route('admin.products.index')" icon="package" :active="request()->routeIs('admin.products.*')">Produk</x-sidebar-link>
                <x-sidebar-link :href="route('admin.inventory.index')" icon="boxes" :active="request()->routeIs('admin.inventory.*')">Stok</x-sidebar-link>
                <x-sidebar-link :href="route('admin.categories.index')" icon="layers" :active="request()->routeIs('admin.categories.*')">Kategori</x-sidebar-link>
                <x-sidebar-link :href="route('admin.brands.index')" icon="award" :active="request()->routeIs('admin.brands.*')">Brand</x-sidebar-link>
                <x-sidebar-link :href="route('admin.tags.index')" icon="tags" :active="request()->routeIs('admin.tags.*')">Tag</x-sidebar-link>
            </x-sidebar-group>

            {{-- Menu ini hanya terlihat oleh admin (Gate "manage-marketing") --}}
            @can('manage-marketing')
                <x-sidebar-group title="Marketing">
                    <x-sidebar-link :href="route('admin.coupons.index')" icon="ticket-percent" :active="request()->routeIs('admin.coupons.*')">Kupon</x-sidebar-link>
                    <x-sidebar-link :href="route('admin.banners.index')" icon="image" :active="request()->routeIs('admin.banners.*')">Banner</x-sidebar-link>
                    <x-sidebar-link :href="route('admin.footer.edit')" icon="panel-bottom" :active="request()->routeIs('admin.footer.*')">Footer</x-sidebar-link>
                </x-sidebar-group>
            @endcan

            {{-- Menu ini hanya terlihat jika lolos UserPolicy@viewAny --}}
            @can('viewAny', App\Models\User::class)
                <x-sidebar-group title="Pengaturan">
                    <x-sidebar-link :href="route('admin.users.index')" icon="users" :active="request()->routeIs('admin.users.*')">Pengguna</x-sidebar-link>
                </x-sidebar-group>
            @endcan
        </nav>

        <div class="border-t border-white/10 p-3 text-sm">
            <x-sidebar-link :href="config('shop.frontend_url')" icon="external-link" target="_blank" rel="noopener">Buka Toko</x-sidebar-link>
        </div>
    </aside>

    {{-- ================= KONTEN ================= --}}
    <div id="page" class="lg:pl-64 lg:mini:pl-18">
        <header class="sticky top-0 z-20 flex h-16 items-center gap-2 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:gap-4 sm:px-6">
            <button type="button" data-sidebar-open aria-label="Buka menu" aria-expanded="false" aria-controls="sidebar" class="icon-btn lg:hidden">
                <i data-lucide="menu" class="size-5"></i>
            </button>
            <button type="button" data-sidebar-mini aria-label="Tampilkan nama menu" aria-expanded="true" aria-controls="sidebar" class="icon-btn hidden lg:inline-flex">
                <i data-lucide="panel-left" class="size-5"></i>
            </button>
            <h1 class="min-w-0 truncate text-base font-semibold">{{ $title }}</h1>

            <form action="{{ route('admin.search') }}" role="search" class="relative ml-auto hidden w-full max-w-xs md:block">
                <i data-lucide="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-500"></i>
                <input type="search" name="q" value="{{ request()->routeIs('admin.search') ? request()->string('q') : '' }}" aria-label="Cari produk, pesanan, atau pengguna" placeholder="Cari produk atau pesanan" maxlength="100" class="form-input pl-9">
            </form>
            <a href="{{ route('admin.search') }}" aria-label="Cari" class="icon-btn ml-auto md:hidden"><i data-lucide="search" class="size-5"></i></a>

            <a href="{{ route('admin.notifications.index') }}" aria-label="Notifikasi{{ $unreadNotifications ? ", {$unreadNotifications} belum dibaca" : '' }}" class="icon-btn relative" @if (request()->routeIs('admin.notifications.*')) aria-current="page" @endif>
                <i data-lucide="bell" class="size-5"></i>
                @if ($unreadNotifications)
                    <span aria-hidden="true" class="absolute -top-0.5 -right-0.5 min-w-5 rounded-full bg-brand px-1 text-center text-xs leading-5 font-semibold text-white">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
                @endif
            </a>

            <details data-dropdown class="relative">
                <summary aria-label="Menu akun {{ auth()->user()->name }}" class="flex cursor-pointer list-none items-center gap-3 rounded-lg p-1.5 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-brand [&::-webkit-details-marker]:hidden">
                    <img src="{{ auth()->user()->avatar_url }}" alt="" class="size-8 rounded-full object-cover">
                    <span class="hidden max-w-40 text-left lg:block">
                        <span class="block truncate text-sm leading-tight font-medium">{{ auth()->user()->name }}</span>
                        <span class="block truncate text-xs leading-tight text-slate-500">{{ auth()->user()->role?->name }}</span>
                    </span>
                    <i data-lucide="chevron-down" class="size-4 text-slate-500 max-sm:hidden"></i>
                </summary>
                <div class="absolute right-0 mt-2 w-48 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 text-sm shadow-lg">
                    <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-2 px-4 py-2.5 hover:bg-slate-50">
                        <i data-lucide="user" class="size-4 text-slate-500"></i> Profil Saya
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="flex w-full items-center gap-2 px-4 py-2.5 text-rose-700 hover:bg-rose-50">
                            <i data-lucide="log-out" class="size-4"></i> Keluar
                        </button>
                    </form>
                </div>
            </details>
        </header>

        <main class="mx-auto max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
            @if ($isSharedDemo)
                <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Anda memakai akun demo. Semua halaman bisa dibuka, tetapi perubahan tidak disimpan.</p>
            @endif
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</body>
</html>
