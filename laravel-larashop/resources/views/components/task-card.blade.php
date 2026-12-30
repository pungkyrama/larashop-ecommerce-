@props(['title', 'count', 'href', 'empty'])

<section class="card flex flex-col p-5 sm:p-6">
    <h3 class="flex items-center gap-2 font-semibold">
        {{ $title }}
        <x-badge :color="$count ? 'yellow' : 'slate'">{{ $count }}</x-badge>
    </h3>
    @if ($count)
        <ul class="mt-3 flex-1 divide-y divide-slate-100">{{ $slot }}</ul>
        <a href="{{ $href }}" class="mt-3 text-sm font-medium text-brand hover:underline">Lihat semua</a>
    @else
        <p class="mt-3 text-sm text-slate-500">{{ $empty }}</p>
    @endif
</section>
