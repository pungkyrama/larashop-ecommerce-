@props(['href', 'title', 'subtitle', 'value' => null])

<li>
    <a href="{{ $href }}" class="-mx-2 flex items-center gap-3 rounded-lg px-2 py-2.5 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-brand">
        <span class="min-w-0 flex-1">
            <span class="block truncate text-sm font-medium">{{ $title }}</span>
            <span class="block truncate text-xs text-slate-500">{{ $subtitle }}</span>
        </span>
        <span class="shrink-0 text-sm font-medium">{{ $value }}{{ $slot }}</span>
    </a>
</li>
