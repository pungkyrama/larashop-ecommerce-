@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null])

{{-- Nama array seperti variants[3][sku] dibaca sebagai variants.3.sku oleh old() dan daftar kesalahan --}}
@php $field = str_replace(['[', ']'], ['.', ''], $name); @endphp

<div>
    @if ($label)
        <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    @endif

    <input type="{{ $type }}" id="{{ $name }}" name="{{ $name }}"
        value="{{ $type === 'password' ? $value : old($field, $value) }}"
        {{ $attributes->class(['form-input', 'ring-rose-500' => $errors->has($field)]) }}>

    @if ($hint)
        <p class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @error($field)
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>
