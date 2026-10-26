@props(['name', 'label', 'checked' => false, 'description' => null])

<label class="flex cursor-pointer items-start gap-3">
    {{-- hidden input agar nilai "0" tetap terkirim saat checkbox tidak dicentang --}}
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked))
        class="mt-0.5 size-4 rounded border-slate-300 text-indigo-600 accent-indigo-600">
    <span>
        <span class="block text-sm font-medium text-slate-700">{{ $label }}</span>
        @if ($description)
            <span class="block text-xs text-slate-500">{{ $description }}</span>
        @endif
    </span>
</label>
