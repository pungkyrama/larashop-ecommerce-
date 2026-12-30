@props(['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null])

{{-- $options = ['value' => 'Label', ...]. Nama array dibaca seperti di x-form.input --}}
@php $field = str_replace(['[', ']'], ['.', ''], $name); @endphp
<div>
    @if ($label)
        <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    @endif

    <select id="{{ $name }}" name="{{ $name }}" {{ $attributes->class(['form-input', 'ring-rose-500' => $errors->has($field)]) }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) old($field, $value) === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>

    @error($field)
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>
