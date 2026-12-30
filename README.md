# LaraShop

Toko online multikategori dengan panel admin, dari memilih produk sampai retur dan pengembalian dana. Tokonya dibuat dengan React, sedangkan API dan panel adminnya dengan Laravel.

**[Buka toko](https://larashop.my.id)** · [Masuk sebagai pembeli demo](https://larashop.my.id/login?demo) · [Masuk ke panel admin demo](https://panel.larashop.my.id/login?demo=1)

Akun demo sudah terisi di halaman masuk, jadi cukup tekan **Masuk**.

[![Beranda toko LaraShop](docs/gambar/beranda.jpg)](https://larashop.my.id)

> LaraShop adalah proyek portofolio. Produk, harga, ulasan, dan nomor rekeningnya hanya contoh. Pembayaran online memakai mode uji Midtrans, jadi tidak ada uang sungguhan yang berpindah.

## Fitur

### Toko

- Katalog dengan pencarian, filter kategori, merek, dan harga, serta varian seperti ukuran dan warna.
- Keranjang untuk tamu, yang digabung ke akun setelah masuk.
- Checkout dengan kupon dan simulasi ongkir menurut wilayah dan berat.
- Pembayaran lewat transfer bank dengan bukti, atau Midtrans mode uji.
- Riwayat pesanan, nomor resi, pembatalan, beli lagi, dan retur per barang.
- Ulasan dengan foto, daftar favorit, dan notifikasi.

### Panel admin

- Dashboard penjualan menurut periode, dengan unduhan CSV.
- Antrean pembayaran, pengiriman, retur, dan ulasan yang perlu ditindak.
- Produk, varian, dan stok, lengkap dengan riwayat setiap perubahan stok.
- Kategori, merek, tag, kurir, kupon, banner berjadwal, dan teks footer.
- Hak akses terpisah untuk admin dan staf.

## Tampilan

| Katalog | Detail produk |
|---|---|
| ![Katalog dengan filter](docs/gambar/katalog.jpg) | ![Detail produk dengan pilihan ukuran dan warna](docs/gambar/produk.jpg) |

| Dashboard admin | Daftar pesanan |
|---|---|
| ![Dashboard penjualan di panel admin](docs/gambar/dashboard.jpg) | ![Daftar pesanan di panel admin](docs/gambar/panel-pesanan.jpg) |

<p>
  <img src="docs/gambar/ponsel-beranda.jpg" alt="Beranda di ponsel" width="260">
  <img src="docs/gambar/ponsel-produk.jpg" alt="Detail produk di ponsel" width="260">
</p>

## Yang dijaga di balik layar

- **Stok dan pesanan.** Checkout, pembatalan, dan retur mengunci baris data yang terlibat, supaya dua pembeli tidak mendapat barang terakhir yang sama.
- **Pesanan tidak dibayar** dibatalkan otomatis setelah batas waktu, dan stoknya kembali.
- **Berkas pribadi.** Bukti transfer dan foto retur tidak bisa dibuka lewat alamat publik.
- **Akun demo** bisa dibuka untuk pengunjung. Admin demo hanya bisa melihat, dan hanya data contoh.
- **Pengujian.** 525 tes Laravel, ditambah satu tes alur belanja di browser. Semuanya dijalankan GitHub Actions setiap kali ada perubahan.

## Teknologi

| Bagian | Yang dipakai |
|---|---|
| API dan panel admin | Laravel 13, PHP 8.4, Blade, Sanctum |
| Toko | React 19, React Router 8, Axios |
| Tampilan | Tailwind CSS 4, Vite 8, ikon Lucide |
| Database | MySQL 8, atau SQLite untuk mencoba |
| Pengujian | Pest 5, Playwright |

```text
laravel-larashop/   API, panel admin, database, dan tes
react-larashop/     Toko yang dilihat pembeli
docs/               Rancangan, catatan kerja, dan panduan server
```

## Menjalankan di komputer sendiri

Siapkan PHP 8.4 dengan ekstensi `gd`, `intl`, `pdo_sqlite`, dan `zip`, lalu Composer dan Node.js 24. Pengaturan bawaannya memakai SQLite, jadi MySQL tidak wajib.

**1. API dan panel admin**

```bash
cd laravel-larashop
composer run setup
php artisan db:seed
php artisan storage:link
php artisan serve
```

**2. Toko**, di terminal kedua

```bash
cd react-larashop
cp .env.example .env
npm install
npm run dev
```

**3. Antrean**, di terminal ketiga. Bagian ini mengirim email dan membatalkan pesanan yang lewat batas bayar.

```bash
cd laravel-larashop
php artisan queue:work
```

| Alamat | Isi |
|---|---|
| <http://localhost:5183> | Toko |
| <http://127.0.0.1:8100/login> | Panel admin |

Data contohnya berisi 75 produk, 150 pesanan, dan tiga akun: `customer@larashop.test`, `staff@larashop.test`, dan `admin@larashop.test`. Sandi ketiganya `password`. Akun ini hanya untuk komputer sendiri, jadi ganti sandinya sebelum toko dibuka untuk umum.

Untuk mencoba pembayaran online, isi `MIDTRANS_SERVER_KEY` di `laravel-larashop/.env` dengan kunci Sandbox Midtrans. Tanpa kunci itu, pembayaran memakai transfer bank.

## Menjalankan tes

```bash
cd laravel-larashop
php artisan test
```

Tes alur belanja memerlukan Google Chrome:

```bash
cd react-larashop
npm run test:e2e
```

## Memasang di server

Panduan untuk VPS Ubuntu ada di [Persiapan online](docs/larashop-premium/10-persiapan-online.md). Isinya Nginx, antrean, cadangan harian, dan daftar periksa sebelum toko dibuka.

## Kredit foto

Foto produk, kategori, dan banner berasal dari Wikimedia Commons. Nama pembuat dan lisensinya ada di halaman Kredit Foto di toko, dan di [daftar kredit](react-larashop/src/pages/info/photo-credits.json).
