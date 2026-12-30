<x-mail::message>
# Halo, {{ $return->order->user->name }}

Status retur **{{ $return->number }}** untuk pesanan {{ $return->order->invoice_number }} saat ini: **{{ $return->status->label() }}**.

{{ $return->status->customerNote() }}

@if ($return->staff_note)
> {{ $return->staff_note }}
@endif

@if ($return->isActive())
Dana yang dikembalikan: **{{ rupiah($return->refund_amount) }}**
@endif

<x-mail::button :url="config('shop.frontend_url').'/orders/'.$return->order_id">
Lihat Detail Pesanan
</x-mail::button>

Salam,<br>
{{ config('app.name') }}
</x-mail::message>
