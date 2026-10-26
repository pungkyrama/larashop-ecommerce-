@props(['title' => 'Dashboard'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }} Admin</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-50 font-sans text-slate-900 antialiased">
    {{-- Backdrop untuk sidebar mobile --}}
    <div id="sidebar-backdrop" data-sidebar-toggle class="fixed inset-0 z-30 hidden bg-slate-900/40 lg:hidden"></div>

    {{-- ================= SIDEBAR ================= --}}
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-slate-200 bg-white transition-transform lg:translate-x-0">
        <div class="flex h-16 items-center gap-2 border-b border-slate-100 px-6">
            <span class="grid size-8 place-items-center rounded-lg bg-indigo-600 text-white"><i data-lucide="shopping-bag" class="size-4"></i></span>
            <span class="font-semibold">{{ config('app.name') }}</span>
            <span class="ml-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500 uppercase">Admin</span>
        </div>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-6 text-sm">
            <div class="space-y-1">
                <x-sidebar-link :href="route('admin.dashboard')" icon="layout-dashboard" :active="request()->routeIs('admin.dashboard')">Dashboard</x-sidebar-link>
            </div>

            <div class="space-y-1">
                <p class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Katalog</p>
                <x-sidebar-link :href="route('admin.products.index')" icon="package" :active="request()->routeIs('admin.products.*')">Produk</x-sidebar-link>
                <x-sidebar-link :href="route('admin.categories.index')" icon="layers" :active="request()->routeIs('admin.categories.*')">Kategori</x-sidebar-link>
                <x-sidebar-link :href="route('admin.brands.index')" icon="award" :active="request()->routeIs('admin.brands.*')">Brand</x-sidebar-link>
                <x-sidebar-link :href="route('admin.tags.index')" icon="tags" :active="request()->routeIs('admin.tags.*')">Tag</x-sidebar-link>
            </div>

            <div class="space-y-1">
                <p class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Penjualan</p>
                <x-sidebar-link :href="route('admin.orders.index')" icon="receipt" :active="request()->routeIs('admin.orders.*')">Pesanan</x-sidebar-link>
                <x-sidebar-link :href="route('admin.reviews.index')" icon="star" :active="request()->routeIs('admin.reviews.*')">Ulasan</x-sidebar-link>
                <x-sidebar-link :href="route('admin.couriers.index')" icon="truck" :active="request()->routeIs('admin.couriers.*')">Kurir</x-sidebar-link>
            </div>

            {{-- Menu ini hanya terlihat oleh admin (Gate "manage-marketing") --}}
            @can('manage-marketing')
                <div class="space-y-1">
                    <p class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Marketing</p>
                    <x-sidebar-link :href="route('admin.coupons.index')" icon="ticket-percent" :active="request()->routeIs('admin.coupons.*')">Kupon</x-sidebar-link>
                    <x-sidebar-link :href="route('admin.banners.index')" icon="image" :active="request()->routeIs('admin.banners.*')">Banner</x-sidebar-link>
                </div>
            @endcan

            {{-- Menu ini hanya terlihat jika lolos UserPolicy@viewAny --}}
            @can('viewAny', App\Models\User::class)
                <div class="space-y-1">
                    <p class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Pengaturan</p>
                    <x-sidebar-link :href="route('admin.users.index')" icon="users" :active="request()->routeIs('admin.users.*')">Pengguna</x-sidebar-link>
                </div>
            @endcan
        </nav>

        <div class="border-t border-slate-100 p-4">
            <a href="{{ config('shop.frontend_url') }}" target="_blank" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-slate-50 hover:text-slate-700">
                <i data-lucide="external-link" class="size-4"></i> Buka Toko (React)
            </a>
        </div>
    </aside>

    {{-- ================= KONTEN ================= --}}
    <div class="lg:pl-64">
        <header class="sticky top-0 z-20 flex h-16 items-center gap-4 border-b border-slate-200 bg-white/80 px-4 backdrop-blur sm:px-6">
            <button type="button" data-sidebar-toggle class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden">
                <i data-lucide="menu" class="size-5"></i>
            </button>
            <h1 class="text-base font-semibold">{{ $title }}</h1>

            <details class="relative ml-auto">
                <summary class="flex cursor-pointer list-none items-center gap-3 rounded-lg p-1.5 hover:bg-slate-100">
                    <img src="{{ auth()->user()->avatar_url }}" alt="" class="size-8 rounded-full object-cover">
                    <div class="hidden text-left sm:block">
                        <p class="text-sm leading-tight font-medium">{{ auth()->user()->name }}</p>
                        <p class="text-xs leading-tight text-slate-500">{{ auth()->user()->role?->name }}</p>
                    </div>
                    <i data-lucide="chevron-down" class="size-4 text-slate-400"></i>
                </summary>
                <div class="absolute right-0 mt-2 w-48 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 text-sm shadow-lg">
                    <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-2 px-4 py-2 hover:bg-slate-50">
                        <i data-lucide="user" class="size-4 text-slate-400"></i> Profil Saya
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="flex w-full items-center gap-2 px-4 py-2 text-rose-600 hover:bg-rose-50">
                            <i data-lucide="log-out" class="size-4"></i> Keluar
                        </button>
                    </form>
                </div>
            </details>
        </header>

        <main class="mx-auto max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</body>
</html>
