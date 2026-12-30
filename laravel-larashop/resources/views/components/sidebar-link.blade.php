@props(['href', 'icon', 'active' => false, 'count' => 0, 'countLabel' => ''])

{{-- title: nama menu tetap terbaca saat sidebar hanya menampilkan ikon --}}
<a href="{{ $href }}" title="{{ $slot }}" @if ($active) aria-current="page" @endif {{ $attributes->class([
    'relative flex min-h-10 items-center gap-3 rounded-lg px-3 py-2 font-medium transition focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-gold lg:mini:justify-center lg:mini:px-0',
    'bg-white/12 text-white before:absolute before:inset-y-2 before:left-0 before:w-1 before:rounded-full before:bg-gold' => $active,
    'text-white/80 hover:bg-white/8 hover:text-white' => ! $active,
]) }}>
    <i data-lucide="{{ $icon }}" @class(['size-4 shrink-0 lg:mini:size-5', 'text-gold' => $active])></i>
    <span class="lg:mini:sr-only">{{ $slot }}</span>
    @if ($count)
        <span class="ml-auto min-w-5 rounded-full bg-gold px-1.5 text-center text-xs leading-5 font-semibold text-ink lg:mini:absolute lg:mini:top-0 lg:mini:right-1 lg:mini:ml-0">
            {{ $count }}<span class="sr-only"> {{ $countLabel }}</span>
        </span>
    @endif
</a>
