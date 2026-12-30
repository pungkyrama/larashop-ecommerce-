@props(['title'])

<div role="group" aria-label="{{ $title }}" class="space-y-1 lg:mini:border-t lg:mini:border-white/10 lg:mini:pt-3">
    <p aria-hidden="true" class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-white/60 uppercase lg:mini:hidden">{{ $title }}</p>
    {{ $slot }}
</div>
