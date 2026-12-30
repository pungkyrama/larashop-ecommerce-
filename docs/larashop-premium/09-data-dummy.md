# 09 · Data dummy (langkah 3)

[Rencana eksekusi](08-rencana-eksekusi.md) · [Status](STATUS.md) · [Data 109 produk](data/produk-109.csv)

**Berubah pada 30 Desember 2026: jumlahnya 75 produk, bukan 109.** Pengguna meminta dikurangi. Daftar yang dipakai ada di `laravel-larashop/database/seeders/data/produk.csv`. [produk-109.csv](data/produk-109.csv) disimpan sebagai cadangan ide produk. Per kategori: Elektronik 11, Fashion Pria 10, Fashion Wanita 9, Rumah Tangga 13, Olahraga 8, Buku 8, Spare Part Motor 8, Spare Part Mobil 8. Penjualan contoh juga dikurangi menjadi 150 pesanan dan 25 pelanggan. Bagian lain dokumen ini adalah rancangan awal.

**Tujuan.** Hapus seluruh data dummy lama, lalu isi 109 produk baru yang punya keterangan, harga, berat, foto yang cocok, dan riwayat penjualan.

"109 data" ditafsirkan sebagai 109 **produk yang dijual**. Pelanggan, pesanan, dan ulasan dibuat tambahan supaya laporan penjualan terisi.

## Kenapa data lama diganti

- Harga dan berat diisi acak. Contohnya Dumbbell Set 10kg seharga Rp34.000, dan Oli Mobil 4L seberat 106 gram.
- 52 produk hanya memakai 42 foto berbeda. Sepatu dan rak sepatu memakai foto yang sama, begitu juga empat buku.
- Keterangan semua produk memakai kalimat yang sama, termasuk janji "Garansi 7 hari".
- Data lama memakai merek asli seperti Bosch dan Denso untuk barang contoh.

## Isi baru

| Kategori | Jumlah | Merek fiktif |
|---|---:|---|
| Elektronik | 16 | Sonika, Voltara |
| Fashion Pria | 14 | Raga Tenun, Lintas Arah |
| Fashion Wanita | 15 | Larasati, Selendang Ayu, Langkah Ayu |
| Rumah Tangga | 15 | Dapurela, Griya Nata |
| Olahraga | 12 | Gerakin, Lintas Rimba |
| Buku | 11 | Pustaka Senja, Bintang Kecil |
| Spare Part Motor | 13 | Torsindo |
| Spare Part Mobil | 13 | Mesinara |
| **Jumlah** | **109** | 15 merek |

Ada 34 produk unggulan, 3 produk habis, dan 7 produk dengan stok 1–5 untuk menguji peringatan stok. Harga berkisar Rp22.000 sampai Rp985.000. Semua angka adalah contoh. Periksa kemiripan nama merek dengan merek terdaftar sebelum toko online.

### Kolom CSV

| Kolom | Arti |
|---|---|
| `sku`, `slug` | Kunci tetap. Slug sudah dicocokkan dengan `Str::slug` Laravel. |
| `harga`, `berat_gram`, `stok` | Masuk ke `price`, `weight`, `stock`. Stok adalah sisa setelah penjualan contoh. |
| `unggulan` | 1 menjadi `is_featured`. |
| `tag` | Dipisah koma. Tag: Harian, Hemat, Hadiah, Premium, Travel, Ramah Lingkungan. |
| `bobot_jual` | 1–10. Makin besar, makin sering muncul di pesanan contoh. |
| `keterangan`, `spesifikasi` | Digabung menjadi `description`. Spesifikasi dipisah titik koma. |
| `kata_kunci_foto` | Kata pencarian foto dalam bahasa Inggris. |
| `calon_varian` | Pilihan varian, misalnya `Ukuran: S, M; Warna: Putih`. Dibaca `VariantSeeder`, yang membagi stok produk ke semua varian. |

## A · Siapkan foto dulu

Jangan menghapus data lama sebelum semua foto siap. Butuh 121 foto: 109 produk, 8 kategori, dan 4 banner.

1. Ambil dari sumber yang mengizinkan pemakaian ulang, misalnya Unsplash, Pexels, atau Wikimedia Commons. Baca lisensinya saat mengunduh. Mengunduh perlu izin pengguna (K-04).
2. Simpan ke `laravel-larashop/database/seeders/assets/`, dalam folder `products/{slug}.webp`, `categories/{slug}.webp`, dan `banners/`. Folder `storage/` diabaikan Git, jadi foto di sana tidak ikut tersimpan di repositori.
3. Ukuran produk 800 × 800 piksel dan maksimal 80 KB. Kategori 400 × 400 dan maksimal 40 KB. Banner 1600 × 600 dan maksimal 150 KB. PHP di komputer ini mendukung WebP lewat GD.
4. **Buka dan lihat setiap foto.** Barang di foto harus sama jenisnya dengan nama produk. Tolak foto dengan logo merek, tanda air, sampul buku asli, atau wajah yang menjadi fokus.
5. Jika tidak ada foto yang cocok, ganti produknya di CSV dan catat alasannya. Jangan memaksakan foto yang mirip.
6. Catat setiap foto di `docs/larashop-premium/data/sumber-foto.csv` dengan kolom `slug,alamat_sumber,pembuat,lisensi,tanggal_unduh,sha256,sudah_dilihat`.

**Lanjut hanya jika** ada 121 berkas, tidak ada `sha256` ganda, dan kolom `sudah_dilihat` terisi semua.

## B · Tulis kode

| Berkas di `laravel-larashop/` | Tugas |
|---|---|
| `database/seeders/data/produk-109.csv` | Salinan CSV dokumen ini. |
| `database/seeders/CatalogSeeder.php` | Ganti isi lama. Baca CSV, buat kategori, merek, tag, dan produk, lalu salin foto ke disk `public`. |
| `database/seeders/OrderSeeder.php` | Ganti isi lama dengan penjualan contoh sesuai bagian D. |
| `database/seeders/BannerSeeder.php` | 4 banner lokal. Tautan menuju kategori atau koleksi yang sesuai. |
| `database/seeders/UserSeeder.php` | 3 akun login dan 40 pelanggan `@example.com`. |
| `database/seeders/CouponSeeder.php` | Kupon dengan keterangan yang sama persis dengan aturan hitungnya. |
| `app/Console/Commands/RefreshDemoData.php` | Perintah `demo:refresh` di bagian C. |
| `app/Models/Product.php`, `Category.php`, `Brand.php` | Ganti gambar cadangan picsum.photos dan placehold.co dengan gambar lokal. |

- Isi `slug` dan `sku` dari CSV. `HasSlug` membuat slug sendiri saat nama berubah, jadi pastikan hasil akhirnya tetap sama dengan CSV.
- Pakai pengacak dengan nilai tetap, `fake()->seed(109)` dan `mt_srand(109)`, supaya hasilnya bisa diulang.
- Jangan membuat pesanan lewat `OrderService::checkout`, karena itu mengirim email dan menjadwalkan pembatalan.
- Saat tes berjalan, jangan menyalin foto. Batasi pesanan menjadi 24. Hampir semua tes memanggil `$this->seed()`, sehingga seeder yang berat memperlambat semuanya. Data awal: 72 detik dengan OPcache.

### Tes lama yang harus disesuaikan

`tests/Feature/Admin/ProductTest.php` baris 137–187 memakai nama produk lama, jumlah 8 per kategori spare part, dan berkas foto `.jpg`. Ganti dengan jumlah 13 dan nama dari CSV. Tes foto lama hanya lulus di komputer yang kebetulan punya berkasnya, jadi tulis ulang dengan `Storage::fake('public')`.

## C · Hapus data lama dan isi data baru

**Hasil pemeriksaan 29 Desember 2026.** Seluruh isi database `larashop` adalah data contoh: 24 pengguna, 52 produk, 41 pesanan, dan 31 ulasan. Kategori "Qui Est" dan merek "CV Tamba Nasyiah" juga data contoh. Tidak ada bukti transfer. Hitung ulang sebelum menghapus. **Berhenti dan tanyakan** jika ada akun, pesanan, atau berkas baru yang tidak dikenali.

**Dipertahankan:** tabel `roles`, `migrations`, dan tiga akun login (`admin@`, `staff@`, `customer@larashop.test`) beserta avatarnya. Ini usulan K-05, supaya pengguna tetap bisa masuk.

1. Cadangkan database ke luar repositori, lalu pastikan berkasnya tidak kosong. Masukkan password lewat prompt, jangan di perintah:

```powershell
& "C:\laragon\bin\mysql\mysql-26.7.0-winx64\bin\mysqldump.exe" -u <pengguna> -p --single-transaction --result-file="D:\cadangan-larashop\sebelum-demo.sql" larashop
```

2. Salin `storage/app/public` ke folder cadangan yang sama.
3. Jalankan `php artisan demo:refresh`. Perintah ini harus:
   - menolak berjalan jika `APP_ENV=production`;
   - menampilkan nama database, jumlah baris yang akan dihapus, dan daftar akun di luar pola contoh;
   - meminta konfirmasi, atau `--force` setelah pengguna setuju;
   - memeriksa bahwa semua foto dan CSV lengkap **sebelum** menghapus;
   - menghapus dan mengisi dalam satu transaksi. Pakai `delete()`, karena `TRUNCATE` di MySQL tidak bisa dibatalkan.
4. Urutan hapus: `order_status_histories`, `shipments`, `payments`, `coupon_user`, `order_items`, `orders`, `reviews`, `wishlists`, `cart_items`, `carts`, `product_tag`, `product_images`, `products`, `brands`, `tags`, `categories`, `coupons`, `banners`, `couriers`, `addresses`, `personal_access_tokens`, `profiles`, lalu `users` selain tiga akun login. Buat kembali profil dan alamat untuk tiga akun itu.
5. Setelah transaksi berhasil, hapus foto lama di `storage/app/public/products` dan `categories`. Biarkan `avatars`.
6. Hapus berkas SQLite lama `laravel-larashop/larashop`, setelah dikeluarkan dari Git di langkah 2.9.

**Jangan** memakai `migrate:fresh` pada database ini. Perintah itu menghapus semua tabel tanpa pemeriksaan.

**Pemulihan.** Impor `sebelum-demo.sql` dan kembalikan salinan `storage/app/public`.

## D · Penjualan contoh

- **240 pesanan** dalam 90 hari terakhir: 150 selesai, 20 dikirim, 20 diproses, 15 dibayar, 15 menunggu pembayaran, dan 20 dibatalkan.
- Setiap produk muncul di minimal satu pesanan selesai. Sisanya mengikuti `bobot_jual`.
- Tanggal di riwayat, pembayaran, dan pengiriman harus berurutan. Seeder lama memberi semua riwayat waktu yang sama.
- Dari 15 pesanan menunggu, 5 punya bukti yang belum diperiksa dan 2 punya bukti ditolak. Pakai gambar bertuliskan "CONTOH BUKTI" di disk privat.
- Pesanan yang dibayar, diproses, dikirim, atau selesai harus punya pembayaran `verified` dan `paid_at`.
- Ulasan hanya dari pesanan selesai, satu per produk dan pelanggan, untuk sekitar setengah pembelian. Komentar disesuaikan dengan kategori.

## Diterima jika

| ID | Pemeriksaan |
|---|---|
| DATA-01 | Tepat 109 produk aktif, dengan jumlah per kategori seperti tabel di atas. Tidak ada nama produk, kategori, atau merek lama. |
| DATA-02 | Setiap produk punya foto lokal yang unik dan cocok. Lihat semua halaman katalog, lalu simpan tangkapan layarnya di `bukti/langkah-3/`. |
| DATA-03 | Tidak ada permintaan ke picsum.photos atau placehold.co di beranda, katalog, detail, dan panel. |
| DATA-04 | Subtotal, total, dan status pembayaran semua pesanan konsisten. Pendapatan di dashboard sama dengan hitungan query terpisah. |
| DATA-05 | `demo:refresh` dijalankan dua kali menghasilkan jumlah yang sama. Tiga akun login tetap bisa masuk. |
| DATA-06 | Semua tes lulus, dan waktunya tidak lebih dari 90 detik dengan OPcache. |

Setelah selesai, ukur ulang kecepatan katalog. Jumlah produknya sudah dua kali lipat.
