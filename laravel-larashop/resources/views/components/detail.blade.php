@props(['label'])

<div>
    <dt class="text-xs text-slate-500">{{ $label }}</dt>
    <dd class="font-medium break-words">{{ $slot }}</dd>
</div>
