@props(['label', 'value', 'icon', 'period', 'href' => null])

{{-- period membedakan jumlah selama rentang tanggal dan jumlah saat ini --}}
@php $tag = $href ? 'a' : 'div'; @endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['card block p-5', 'transition hover:border-brand/40 hover:shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand' => $href]) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-sm text-slate-600">{{ $label }}</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight break-words">{{ $value }}</p>
        </div>
        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand/5 text-brand">
            <i data-lucide="{{ $icon }}" class="size-5"></i>
        </span>
    </div>
    <p class="mt-1 text-xs font-medium text-slate-500">{{ $period }}</p>
    <p class="mt-3 text-xs text-slate-600">{{ $slot }}</p>
</{{ $tag }}>
