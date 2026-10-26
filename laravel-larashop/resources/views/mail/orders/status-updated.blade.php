<x-mail::message>
# Halo, {{ $order->user->name }}

Status pesanan **{{ $order->invoice_number }}** saat ini: **{{ $order->status->label() }}**.

@if ($order->histories->first()?->note)
> {{ $order->histories->first()->note }}
@endif

@if ($order->shipment?->tracking_number)
Nomor resi: **{{ $order->shipment->tracking_number }}**
@endif

<x-mail::button :url="config('shop.frontend_url').'/orders/'.$order->id">
Lihat Detail Pesanan
</x-mail::button>

Salam,<br>
{{ config('app.name') }}
</x-mail::message>
