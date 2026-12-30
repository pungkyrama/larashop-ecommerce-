# 10 · Persiapan online

[Panduan](README.md) · [Rencana eksekusi](08-rencana-eksekusi.md) · [Status](STATUS.md)

Panduan memasang LaraShop di satu server Ubuntu dengan Nginx, PHP-FPM 8.4, MySQL 8, dan Node 24. Contohnya memakai dua alamat: `toko.example.com` untuk pembeli dan `panel.example.com` untuk panel admin, API, dan foto.

Konfigurasi Nginx di panduan ini sudah dicoba di komputer pengembangan. Server sungguhan, sertifikat, `systemd`, dan cron **belum dicoba**, karena belum ada servernya.

## 1. Yang dibutuhkan server

| Bagian | Kebutuhan |
|---|---|
| PHP 8.4 FPM dan CLI | Ekstensi `curl`, `gd` (dengan WebP), `intl`, `mbstring`, `mysql`, `opcache`, `xml`, `zip` |
| MySQL 8 | Beserta `mysqldump` dan `mysql`. Pencadangan memakai pilihan yang tidak dikenal MariaDB. |
| Node 24 | Hanya untuk membangun aset. Boleh dibangun di komputer lain, lalu disalin. |

Ubah di `php.ini` milik FPM:

```ini
upload_max_filesize = 6M
post_max_size = 25M
expose_php = Off
opcache.enable = 1
opcache.validate_timestamps = 0
```

Nilai bawaan PHP hanya menerima berkas 2 MB, sedangkan foto retur boleh 5 MB. Dengan `validate_timestamps = 0`, PHP-FPM harus dimuat ulang setiap kali kode diganti.

## 2. Pengaturan `.env`

Di `laravel-larashop/.env`, mulai dari `.env.example`:

| Nama | Nilai di server |
|---|---|
| `APP_NAME` | `LaraShop` |
| `APP_ENV` | `production`. Ini juga menyalakan cadangan harian. |
| `APP_DEBUG` | `false`. Jika `true`, halaman galat membocorkan isi server. |
| `APP_KEY` | Dari `php artisan key:generate`, sekali saja. Simpan salinannya: nomor rekening retur tidak terbaca tanpa kunci ini. |
| `APP_URL` | `https://panel.example.com` |
| `FRONTEND_URL` | `https://toko.example.com`, tanpa garis miring di akhir. Hanya alamat ini yang boleh membaca API dari situs lain. |
| `DB_*` | `mysql`, dengan pengguna khusus untuk database toko, bukan `root` |
| `DEMO_LOGIN` | `true` supaya pengunjung bisa mencoba akun demo. Lihat [akun demo](#10-akun-demo-untuk-pengunjung). |
| `SESSION_SECURE_COOKIE` | `true` |
| `LOG_STACK`, `LOG_LEVEL` | `daily` dan `warning` |
| `MAIL_*` | Layanan email sungguhan. Tanpa ini, email verifikasi dan pesanan tidak terkirim. |
| `MIDTRANS_SERVER_KEY` | Kunci Sandbox. Selama toko ini portofolio, jangan memakai kunci produksi. |
| `BACKUP_PATH` | `/var/backups/larashop`, milik `www-data` dengan izin `700` |

Di `react-larashop/.env`, sebelum membangun toko:

```ini
VITE_API_URL=/api/v1
VITE_ADMIN_URL=https://panel.example.com
```

## 3. Memasang dan memperbarui

Jalankan dari akar proyek, setiap kali kode baru dipasang:

```bash
cd laravel-larashop
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link      # cukup sekali
php artisan photos:small
php artisan optimize          # hanya di server, jangan di komputer pengembangan
php artisan queue:restart
cd ../react-larashop
npm ci && npm run build
sudo systemctl reload php8.4-fpm
```

**Mengisi data pertama kali.** Pulihkan cadangan dari komputer pengembangan (bagian 6). `demo:refresh` membutuhkan paket pengembangan dan menghapus seluruh data, jadi jangan dijalankan di server.

## 4. Nginx

Dua berkas contoh ada di folder [`server`](server/):

- [`larashop.conf`](server/larashop.conf) ke `/etc/nginx/sites-available/`, lalu tautkan ke `sites-enabled/`.
- [`larashop-bersama.conf`](server/larashop-bersama.conf) ke `/etc/nginx/snippets/`.

Ganti nama alamat, lokasi proyek, dan sertifikat. Periksa dengan `sudo nginx -t`, lalu muat ulang.

- **HTML toko dibuat Laravel.** Alamat seperti `/products/abc` diteruskan sebagai `/toko/products/abc`, supaya judul, data produk, dan status 404 benar untuk mesin pencari. Berkas aset dijawab langsung oleh Nginx.
- **Cache.** Aset 1 tahun karena namanya berubah saat isinya berubah, foto 30 hari, ikon 1 hari.
- **Di belakang Cloudflare atau proxy lain,** atur `real_ip` di Nginx. Tanpa itu, semua pengunjung terlihat memakai satu alamat dan cepat terkena batas percobaan masuk.

## 5. Proses yang harus selalu hidup

- **Antrean.** Pasang [`larashop-antrean.service`](server/larashop-antrean.service). Tanpa ini, email tidak terkirim dan pesanan yang lewat batas bayar tidak dibatalkan. `systemd` menyalakannya lagi setelah galat atau server menyala ulang.
- **Jadwal.** Tambahkan ke cron milik `www-data` (`sudo crontab -u www-data -e`):

```cron
* * * * * cd /var/www/larashop/laravel-larashop && php artisan schedule:run >> /dev/null 2>&1
```

Jadwal ini membuat cadangan pukul 02.00 dan menghapus token masuk yang kedaluwarsa.

## 6. Cadangan dan pemulihan

`php artisan shop:backup` membuat folder bernama waktu, misalnya `20261230-020000`:

- `database.sql.gz`: seluruh isi database.
- `unggahan.zip`: foto toko dan berkas pribadi seperti bukti transfer. Salinan kecil tidak ikut karena bisa dibuat ulang.

Cadangan yang lebih tua dari 14 hari dihapus. Cadangan yang gagal di tengah jalan ikut dibersihkan dan galatnya tercatat di log.

- **Uji pemulihan.** `php artisan shop:backup --verify` memulihkan database ke database sementara, membandingkan isi setiap tabel, lalu menghapusnya. Pengguna MySQL perlu izin membuat dan menghapus database. Jalankan sebulan sekali, saat toko sepi.
- **Simpan salinan di tempat lain.** Cadangan di server yang sama ikut hilang jika servernya rusak. Isinya memuat data pribadi, jadi tempat itu tidak boleh terbuka untuk umum.

Memulihkan ke server:

```bash
php artisan down
gunzip -c <cadangan>/database.sql.gz | mysql -u <pengguna> -p larashop
unzip -o <cadangan>/unggahan.zip -d storage/app
php artisan migrate --force
php artisan photos:small
php artisan up
```

Semua perubahan setelah cadangan dibuat akan hilang. `APP_KEY` harus sama dengan saat cadangan dibuat.

## 7. Pemantauan

| Yang dipantau | Caranya |
|---|---|
| Server hidup | Layanan pemantau gratis yang membuka `https://panel.example.com/up` dan beranda toko setiap beberapa menit |
| Galat Laravel | `storage/logs/laravel-TANGGAL.log`, disimpan 14 hari |
| Galat di browser pembeli | `storage/logs/storefront-TANGGAL.log`. Email, token, nomor panjang, dan parameter alamat disamarkan. |
| Pekerjaan antrean gagal | `php artisan queue:failed` |

## 8. Tes otomatis

`.github/workflows/tests.yml` menjalankan pemeriksaan gaya kode, seluruh tes Laravel, build kedua aplikasi, dan satu tes alur belanja di browser setiap ada push.

Tes alur belanja juga bisa dijalankan di komputer pengembangan, dari `react-larashop/`:

```bash
npm run test:e2e
```

- **Isinya:** tamu mencari produk, mengisi keranjang, masuk, memilih kurir, lalu membuat pesanan dengan total yang benar.
- **Kebutuhan:** Google Chrome, dan port 8145 serta 5195 yang kosong.
- **Aman untuk data toko.** Tes membuat database SQLite sendiri, `laravel-larashop/database/e2e.sqlite`. Data ujinya menolak dipasang di database lain.

## 9. Sebelum dibuka untuk umum

- [ ] `composer audit` dan `npm audit` di kedua aplikasi tidak menemukan celah. Terakhir bersih pada 30 Desember 2026; ulangi sebelum memasang.
- [ ] `APP_ENV=production` dan `APP_DEBUG=false`.
- [ ] `admin@`, `staff@`, dan `customer@larashop.test` dihapus, atau sandinya diganti. Sandi bawaannya tertulis di kode publik. Akun demo tetap ada. Di database pengembangan ketiganya sudah diganti.
- [ ] Tidak ada pelanggan contoh `@example.com` yang memakai sandi bawaan, karena emailnya terlihat oleh admin demo. Di database pengembangan semuanya sudah diganti. Database baru yang diisi lewat seeder memakai sandi bawaan lagi, jadi pindahkan database ini atau ganti sandinya.
- [ ] Pemilik punya akun admin sendiri dengan email asli dan sandi yang kuat. Akun demo tidak bisa mengubah apa pun.
- [ ] Rekening di `config/shop.php` dan alamat retur masih contoh. Halaman pesanan sudah menulis "Contoh, jangan transfer". Untuk toko sungguhan, ganti dengan yang asli dan hapus tulisan itu di `OrderDetail.jsx`.
- [ ] Pemilik membaca dan menyetujui [syarat dan ketentuan](../../react-larashop/src/pages/info/Terms.jsx) serta [kebijakan privasi](../../react-larashop/src/pages/info/Privacy.jsx). Keduanya bukan nasihat hukum dan belum memuat kontak pengelola.
- [ ] Alamat notifikasi di dasbor Midtrans: `https://panel.example.com/api/v1/payments/midtrans/notification`.
- [ ] `https://toko.example.com/sitemap.xml` didaftarkan di Google Search Console, jika toko boleh muncul di pencarian.
- [ ] Email uji sampai, satu pesanan uji selesai, dan pesanan yang tidak dibayar batal sendiri.
- [ ] `shop:backup --verify` lulus di server, dan salinannya sampai di tempat lain.
- [ ] Setelah semuanya benar selama beberapa hari, masa HSTS di `larashop-bersama.conf` boleh diperpanjang.

## 10. Akun demo untuk pengunjung

Dengan `DEMO_LOGIN=true`, tab Pembeli dan Admin di halaman masuk mengisi akun demo sekali klik, sama seperti di komputer pengembangan. Email dan sandinya dibaca dari `laravel-larashop/storage/app/private/demo-login.json`. Berkas ini tidak ada di Git, jadi salin sendiri ke server, atau pulihkan dari `unggahan.zip`.

Karena siapa saja bisa memakainya, kedua akun dibatasi oleh `ProtectSharedDemo`:

| Akun | Bisa | Tidak bisa |
|---|---|---|
| Admin demo | Membuka semua halaman panel dan mengunduh CSV, hanya dengan data contoh | Menyimpan, menghapus, atau mengunggah apa pun. Data pelanggan yang mendaftar sendiri tidak terlihat. |
| Pembeli demo | Keranjang, favorit, kupon, checkout, batal, beli lagi | Mengubah profil, sandi, dan alamat, mengunggah bukti transfer, mengajukan retur, menulis ulasan |

- **Data contoh** dikenali dari alamat email `@larashop.test` dan `@example.com`. Jangan memakai alamat itu untuk akun sungguhan.
- **Email** ke alamat contoh tidak dikirim, supaya nama baik pengirim tidak rusak oleh surat yang selalu gagal.
- **Stok.** Pesanan demo mengurangi stok sampai batas bayarnya lewat. `ORDER_PAYMENT_DEADLINE_MINUTES=60` mengembalikannya lebih cepat daripada bawaan 24 jam.
- **Isi akun pembeli.** Riwayat pesanan, retur, ulasan, dan notifikasinya ikut di cadangan database. Untuk database baru yang sudah punya akunnya, jalankan `php artisan db:seed --class=DemoBuyerSeeder --force`. Perintah ini tidak mengubah apa pun jika akunnya sudah terisi.
- **Tanggal data contoh** dimajukan setiap hari pukul 00.10 oleh `demo:advance-dates`, supaya dashboard 7 hari tidak kosong. Perintah ini berjalan lewat cron yang sama. Pesanan dari checkout dan data pelanggan yang mendaftar sendiri tidak disentuh.
- **Mematikannya:** `DEMO_LOGIN=false`, lalu `php artisan optimize`. Hapus atau ganti sandi kedua akun, karena pengunjung sudah pernah melihatnya.
