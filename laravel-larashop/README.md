# LaraShop: API dan panel admin

Aplikasi Laravel 13 yang melayani dua hal: API untuk [toko React](../react-larashop) dan panel admin berbasis Blade. Cara memasang keseluruhan proyek ada di [README utama](../README.md).

## Menjalankan

```bash
composer run setup
php artisan db:seed
php artisan storage:link
php artisan serve          # http://127.0.0.1:8100
php artisan queue:work     # di terminal lain
```

`composer run setup` memasang paket, menyiapkan `.env`, membuat tabel, dan membangun aset panel. Saat mengubah tampilan panel, jalankan juga `npm run dev`.

## Susunan kode

| Folder | Isi |
|---|---|
| `app/Services` | Aturan bisnis: pesanan, stok, ongkir, pembayaran, retur, dan laporan |
| `app/Http/Controllers/Api/V1` | API untuk toko |
| `app/Http/Controllers/Admin` | Halaman panel admin |
| `app/Policies` | Siapa boleh melihat atau mengubah apa |
| `app/Jobs`, `app/Mail` | Email dan pembatalan otomatis lewat antrean |
| `config/shop.php` | Batas bayar, batas retur, rekening, dan batas stok menipis |

## API

Semua alamat diawali `/api/v1`. Bagian yang memerlukan akun memakai token Sanctum di header `Authorization: Bearer`.

| Bagian | Alamat | Akun |
|---|---|---|
| Masuk dan daftar | `login`, `register`, `forgot-password`, `reset-password` | Tidak |
| Katalog | `products`, `categories`, `brands`, `tags`, `banners` | Tidak |
| Profil dan alamat | `me`, `addresses` | Ya |
| Keranjang dan favorit | `cart`, `wishlist` | Ya |
| Checkout | `shipping/quotes`, `coupons/check`, `checkout` | Ya |
| Pesanan dan retur | `orders`, `returns` | Ya |
| Notifikasi | `notifications` | Ya |

Daftar lengkapnya bisa dilihat dengan `php artisan route:list --path=api/v1`.

## Peran

- **Admin** mengelola semuanya, termasuk pemasaran, pengguna, dan unduhan laporan.
- **Staf** mengurus pekerjaan harian seperti pesanan, pembayaran, dan stok.
- **Pelanggan** berbelanja di toko dan tidak bisa membuka panel.

## Perintah tambahan

| Perintah | Kegunaan |
|---|---|
| `php artisan shop:backup --verify` | Cadangkan database MySQL dan berkas unggahan, lalu buktikan cadangannya bisa dipulihkan |
| `php artisan photos:small` | Buat salinan kecil foto kategori dan banner |
| `php artisan demo:refresh` | **Hapus semua data toko**, lalu isi dengan data contoh baru |
| `php artisan demo:advance-dates` | Majukan tanggal data contoh, supaya dashboard tidak kosong |

## Tes

```bash
php artisan test
vendor/bin/pint --dirty
```
