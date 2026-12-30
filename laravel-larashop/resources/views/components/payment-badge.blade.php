@props(['payment'])

@php
    [$color, $label] = match (true) {
        $payment?->status === 'verified' => ['green', 'Terverifikasi'],
        $payment?->status === 'rejected' => ['red', 'Ditolak'],
        filled($payment?->proof) => ['blue', 'Menunggu diperiksa'],
        default => ['slate', 'Belum ada bukti'],
    };
@endphp

<x-badge :color="$color">{{ $label }}</x-badge>
