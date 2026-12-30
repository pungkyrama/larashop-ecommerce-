@props(['name', 'label' => null, 'current' => null, 'hint' => 'Format JPG, PNG, atau WEBP. Maks 2 MB.'])

<div>
    @if ($label)
        <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    @endif

    <div class="flex items-center gap-4">
        <img id="preview-{{ $name }}" src="{{ $current }}" alt=""
            @class(['size-20 rounded-xl border border-slate-200 object-cover', 'hidden' => ! $current])>

        <input type="file" id="{{ $name }}" name="{{ $name }}" accept="image/*" data-preview="#preview-{{ $name }}" @if (! $label) aria-label="Pilih foto" @endif
            {{ $attributes->class(['block w-full text-sm text-slate-500 file:mr-4 file:rounded-lg file:border-0 file:bg-brand/5 file:px-4 file:py-2 file:text-sm file:font-medium file:text-brand hover:file:bg-brand/10']) }}>
    </div>

    <p class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @error($name)
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>
