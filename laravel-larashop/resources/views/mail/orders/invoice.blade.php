<x-mail::message>
# Terima kasih, {{ $order->user->name }}!

Pesanan **{{ $order->invoice_number }}** berhasil dibuat. Berikut ringkasannya:

<x-mail::table>
| Produk | Qty | Subtotal |
|:-------|:---:|---------:|
@foreach ($order->items as $item)
| {{ $item->product_name }}{{ $item->variant_label ? " ({$item->variant_label})" : '' }} | {{ $item->quantity }} | {{ rupiah($item->subtotal) }} |
@endforeach
| **Subtotal** | | {{ rupiah($order->subtotal) }} |
| **Diskon** | | -{{ rupiah($order->discount) }} |
| **Ongkir{{ $order->courier_name ? " ({$order->courier_name})" : '' }}** | | {{ rupiah($order->shipping_cost) }} |
| **Total** | | **{{ rupiah($order->total) }}** |
</x-mail::table>

Selesaikan pembayaran sebelum **{{ $order->paymentDeadline()->translatedFormat('j F Y, H:i') }}** lewat halaman pesanan.

<x-mail::button :url="config('shop.frontend_url').'/orders/'.$order->id">
Lihat Pesanan
</x-mail::button>

Salam,<br>
{{ config('app.name') }}
</x-mail::message>
