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

Silakan lakukan pembayaran dalam **{{ config('shop.payment_deadline_minutes') }} menit**, lalu unggah bukti transfer di halaman pesanan.

<x-mail::button :url="config('shop.frontend_url').'/orders/'.$order->id">
Lihat Pesanan
</x-mail::button>

Salam,<br>
{{ config('app.name') }}
</x-mail::message>
