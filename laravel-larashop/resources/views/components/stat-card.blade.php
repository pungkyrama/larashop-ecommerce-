@props(['label', 'value', 'icon', 'hint' => null, 'color' => 'indigo'])

@php
    $iconColors = [
        'indigo' => 'bg-indigo-50 text-indigo-600',
        'green' => 'bg-emerald-50 text-emerald-600',
        'yellow' => 'bg-amber-50 text-amber-600',
        'blue' => 'bg-sky-50 text-sky-600',
    ];
@endphp

<div class="card p-5">
    <div class="flex items-start justify-between">
        <div>
            <p class="text-sm text-slate-500">{{ $label }}</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight">{{ $value }}</p>
        </div>
        <span class="grid size-10 place-items-center rounded-xl {{ $iconColors[$color] }}">
            <i data-lucide="{{ $icon }}" class="size-5"></i>
        </span>
    </div>
    @if ($hint)
        <p class="mt-3 text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>
