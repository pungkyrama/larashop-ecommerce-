@props(['href', 'icon', 'active' => false])

<a href="{{ $href }}" @class([
    'flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition',
    'bg-indigo-50 text-indigo-700' => $active,
    'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => ! $active,
])>
    <i data-lucide="{{ $icon }}" @class(['size-4', 'text-indigo-600' => $active, 'text-slate-400' => ! $active])></i>
    {{ $slot }}
</a>
