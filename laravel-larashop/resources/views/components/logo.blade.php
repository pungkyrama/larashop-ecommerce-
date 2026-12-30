@props(['symbol' => false, 'variant' => null])

{{-- variant "negative" untuk latar hijau tua, selain itu untuk latar terang --}}
@php
    $file = ($symbol ? 'symbol' : 'larashop').($variant === 'negative' ? '-negative' : '');
@endphp

<img src="{{ asset("images/logo/{$file}.svg") }}" alt="{{ config('app.name') }}" width="{{ $symbol ? 48 : 211 }}" height="48" {{ $attributes->class('w-auto') }}>
