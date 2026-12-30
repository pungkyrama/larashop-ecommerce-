{{-- Slide beranda yang tampil sebelum JavaScript siap. React lalu menggantinya, jadi susunan dan class-nya harus sama
     dengan react-larashop/src/components/Hero.jsx. --}}
@if ($banners)
@php($product = $banners[0]['product'])
<div class="hero">
<picture class="hero-photo"><source media="(max-width: 767px)" srcset="{{ $banners[0]['image_small_url'] }}"><img src="{{ $banners[0]['image_url'] }}" alt="" fetchpriority="high"></picture>
<div class="container-page flex flex-col justify-end gap-6 pt-28 pb-6 md:gap-11 md:pb-11">
<div class="grid">
@foreach ($banners as $banner)
<div class="hero-slide" @if (! $loop->first) inert @endif>
<p class="min-h-6 font-semibold text-gold">{{ $banner['category']['name'] ?? '' }}</p>
<h2 class="hero-title mt-2 max-w-[9em] break-words">{{ $banner['title'] }}</h2>
<p class="mt-3 max-w-lg text-white/88 md:mt-4 md:text-lg">{{ $banner['subtitle'] }}</p>
<div class="mt-5 flex flex-wrap gap-3 md:mt-7">
<a href="{{ $banner['link'] ?: '/products' }}" class="btn btn-gold min-h-12 px-6 md:text-base">Belanja sekarang <span class="size-5"></span></a>
<a href="/products" class="btn btn-ghost min-h-12 px-6 md:text-base">Semua produk</a>
</div>
</div>
@endforeach
</div>
<div class="flex flex-col-reverse gap-4 md:min-h-21 md:flex-row md:items-end md:justify-between">
@if (count($banners) > 1)
<div class="min-h-11"></div>
@endif
<div class="min-h-21 md:ml-auto">
@if ($product)
<div class="relative flex items-center gap-3.5 rounded-2xl bg-white p-2.5 text-ink md:max-w-sm">
<img src="{{ $product['thumbnail_url'] }}" alt="" width="64" height="64" fetchpriority="low" class="size-16 shrink-0 rounded-xl object-cover">
<div class="min-w-0 flex-1">
<a href="/products/{{ $product['slug'] }}" class="block truncate text-sm font-semibold outline-none after:absolute after:inset-0 after:rounded-2xl focus-visible:after:outline-2 focus-visible:after:outline-offset-2 focus-visible:after:outline-gold">{{ $product['name'] }}</a>
<p class="mt-0.5 font-bold">{{ $product['max_price'] > $product['price'] ? 'Mulai ' : '' }}{{ rupiah($product['price']) }}</p>
</div>
<span class="size-11 shrink-0"></span>
</div>
@endif
</div>
</div>
</div>
</div>
@endif
<script>window.storeBanners = {{ Js::from(['data' => $banners]) }}</script>
