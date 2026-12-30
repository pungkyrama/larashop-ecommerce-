# Status dan catatan kerja

[Panduan](README.md) · [Rencana eksekusi](08-rencana-eksekusi.md) · [Data dummy](09-data-dummy.md)

**Posisi terakhir (30 Desember 2026):** langkah 1 selesai dan teruji, di-commit ke branch lokal `tahap-1-kecepatan`. Belum di-push. Langkah 2 juga selesai, teruji, sudah dimigrasi di database `larashop`, dan di-commit ke branch yang sama. Langkah 3 selesai: database asli berisi 75 produk baru dan data contohnya, dan kodenya di-commit ke branch yang sama. Langkah 4 selesai, teruji di salinan database, dan di-commit ke branch yang sama. Langkah 5 selesai, teruji, sudah dimigrasi di database `larashop`, dan di-commit ke branch yang sama. Bagian pertama langkah 7, foto kecil kategori dan koleksi, selesai, teruji, dan di-commit ke branch yang sama. Percepatan pemuatan toko selesai, teruji, dan di-commit ke branch yang sama. SEO (judul, deskripsi, peta situs, pratinjau tautan) selesai, teruji, dan di-commit ke branch yang sama. Varian produk (bagian pertama langkah 6) selesai, teruji, sudah dimigrasi di database `larashop`, dan di-commit ke branch yang sama. Ongkir simulasi (bagian kedua langkah 6) selesai, teruji, sudah dimigrasi di database `larashop`, dan di-commit ke branch yang sama. Pembayaran Midtrans mode uji (bagian ketiga langkah 6) selesai, teruji dengan Midtrans tiruan, sudah dimigrasi di database `larashop`, dan di-commit ke branch yang sama. Tampilan Anggur Lembut (K-15) untuk toko, akun pelanggan, dan panel selesai, teruji, dan di-commit ke branch yang sama. Foto banner di toko asli sudah diganti. Retur (bagian terakhir langkah 6) selesai, teruji, sudah dimigrasi di database `larashop`, dan di-commit ke branch yang sama. Bagian langkah 7 yang tidak butuh server (halaman hukum, cadangan harian, catatan galat, pengaman, panduan server, tes alur belanja) selesai, teruji, dan di-commit ke branch yang sama. Langkah 8 (CMS sederhana, notifikasi, ulasan berfoto, laporan CSV, beli lagi) selesai, teruji, sudah dimigrasi di database `larashop`, dan di-commit ke branch yang sama.

## Aturan pencatatan

Pengguna meminta setiap perubahan dan pekerjaan baru dicatat.

1. Tambahkan satu entri di **Catatan kerja** setiap selesai mengerjakan sesuatu, termasuk yang gagal atau dibatalkan. Entri terbaru di atas.
2. Jangan menghapus entri lama. Jika keliru, tulis koreksi di entri baru.
3. Perbarui juga **Posisi terakhir**, **Progres**, dan **Keputusan**.
4. Tulis hasil yang benar-benar diperiksa. Pisahkan "lulus", "gagal", dan "belum diuji".
5. Jangan menulis password, token, atau data pribadi.

## Progres

| Langkah | Isi | Status |
|---|---|---|
| — | Audit, pengukuran awal, dan revisi rancangan | Selesai |
| 1 | Kecepatan | **Selesai**, 30 Desember 2026. Branch lokal `tahap-1-kecepatan`. |
| 2 | Bug transaksi dan keamanan | **Selesai**, 30 Desember 2026. Database asli sudah dimigrasi. Branch lokal `tahap-1-kecepatan`. |
| 3 | Data dummy 75 produk | **Selesai**, 30 Desember 2026. Database asli sudah diisi. Branch lokal `tahap-1-kecepatan`. |
| 4 | Logo, navbar, beranda, katalog, detail | **Selesai dan teruji di salinan database**, 30 Desember 2026. Branch lokal `tahap-1-kecepatan`. Sasaran LCP ponsel 2,5 detik belum tercapai. |
| 5 | Keranjang tamu, autentikasi, admin inti | **Selesai dan teruji**, 30 Desember 2026. Database asli sudah dimigrasi. Branch lokal `tahap-1-kecepatan`. |
| 6 | Varian, pembayaran otomatis, ongkir, retur | **Selesai, kecuali satu percobaan.** Varian selesai, teruji, dan sudah dimigrasi di database asli. Branch lokal `tahap-1-kecepatan`. Ongkir simulasi juga selesai, teruji, dan sudah dimigrasi. Pembayaran Midtrans mode uji juga selesai dan sudah dimigrasi, belum dicoba di Sandbox yang sebenarnya. Retur selesai, teruji, dan sudah dimigrasi. |
| 7 | SEO dan persiapan online | **Selesai, kecuali yang butuh server atau izin.** Foto kecil, percepatan pemuatan toko, dan SEO sudah di-commit. Halaman hukum, cadangan, catatan galat, pengaman, alur GitHub, tes alur belanja, dan [panduan server](10-persiapan-online.md) teruji. Branch lokal `tahap-1-kecepatan`. Paket yang bercelah sudah diperbarui. |
| 8 | CMS sederhana dan fitur tambahan | **Selesai dan teruji**, 30 Desember 2026. Banner berjadwal, urutan kategori, teks footer, notifikasi, ulasan berfoto, laporan CSV, dan beli lagi. Database asli sudah dimigrasi. Branch lokal `tahap-1-kecepatan`. |

## Keputusan

| ID | Keputusan | Status | Usulan |
|---|---|---|---|
| K-01 | Urutan langkah 1–8 | Diusulkan. Pengguna meminta rinciannya ditulis. | Seperti dokumen 08 |
| K-02 | Mengaktifkan OPcache di `php.ini` Laragon. Berlaku untuk semua proyek PHP. | **Disetujui pengguna.** Sudah aktif sejak 29 Desember 22:22, bukan oleh agen ini. | Nilai bawaan dipertahankan karena sudah cukup |
| K-03 | Port khusus LaraShop, supaya tidak bentrok dengan TIKETING SISTEM | **Disetujui pengguna, sudah diterapkan** | API 8100, toko 5183, aset admin 5184 |
| K-04 | Sumber dan izin mengunduh 121 foto | **Disetujui pengguna**, 30 Desember 2026 | Unsplash, Pexels, atau Wikimedia Commons |
| K-05 | Tiga akun login contoh dipertahankan saat data lama dihapus | Diterapkan di `demo:refresh` | Pertahankan sampai toko online |
| K-06 | Pilihan logo | **A, disetujui pengguna** pada 30 Desember 2026. Dipasang di langkah 4 | Lihat [perbandingan](bukti/logo/perbandingan.png) |
| K-07 | Penyedia pembayaran | **Midtrans, diputuskan pengguna** pada 30 Desember 2026 | Langkah 6, mulai dari mode uji (sandbox) |
| K-08 | Penyedia ongkir | **Simulasi menurut wilayah dan berat, disetujui pengguna** pada 30 Desember 2026. Menggantikan RajaOngkir, karena toko ini hanya portofolio | Langkah 6. Asal kirim Jakarta |
| K-09 | Aturan retur dan pengembalian dana | **Disetujui pengguna** pada 30 Desember 2026. Pengajuan sampai 7 hari setelah pesanan selesai, per barang dan jumlah, dengan alasan dan foto. Petugas menyetujui atau menolak dengan alasan. Dana kembali sebesar harga barang setelah diskon, ongkir hanya jika toko yang salah. Transfer manual, dicatat admin. Stok bertambah setelah barang diterima dan layak jual | Langkah 6 |
| K-10 | Tujuan akhir: portofolio atau toko sungguhan | **Portofolio, diputuskan pengguna** pada 30 Desember 2026 | Langkah 7 cukup untuk demo yang aman. Pembayaran tetap di mode uji |
| K-11 | Seluruh data dummy lama dihapus dan diganti data baru | **Disetujui pengguna.** Jumlahnya diubah dari 109 menjadi 75 produk pada 30 Desember 2026 | Langkah 3 |
| K-12 | Setiap pekerjaan dicatat | **Disetujui pengguna** | Berlaku sekarang |
| K-13 | Tenggat baru setelah bukti transfer ditolak | **Menunggu konfirmasi.** Sementara sama dengan tenggat awal, 24 jam sejak ditolak | Pertahankan |
| K-14 | Sumber foto tambahan (Pexels) | **Tidak diperlukan lagi**, karena 75 foto produk sudah lengkap dari Wikimedia Commons | — |
| K-15 | Tampilan toko dirombak | **Disetujui pengguna** pada 30 Desember 2026: Anggur Lembut (`#2A1418`, `#8C2F48`, `#EFBF82`, `#FAF1EA`) dengan hero selebar layar, untuk toko, akun pelanggan, dan panel admin. Sasaran utamanya pembeli wanita. Hijau zamrud ditolak dan tema usahawan dihapus | Selesai, teruji, dan di-commit ke branch lokal `tahap-1-kecepatan`. Lihat [toko](bukti/tampilan/toko-anggur-lembut.jpg) dan [panel](bukti/tampilan/panel-anggur-lembut.jpg). Foto banner di toko asli sudah diganti atas izin pengguna |
| K-16 | Toko portofolio boleh muncul di Google atau tidak | **Menunggu pengguna.** Sekarang boleh, karena SEO langkah 7 dibuat untuk itu | Boleh, karena halaman syarat menyebutnya toko contoh |
| K-17 | Fitur tambahan langkah 8 yang dikerjakan | **Keempatnya**, karena pengguna meminta "kerjakan tahap 8" pada 30 Desember 2026. Draf, versi, poin, dan membership tetap ditunda | — |
| K-18 | Siapa yang boleh mengelola konten dan mengunduh laporan | Diterapkan: banner, kategori, footer, dan CSV hanya untuk admin. Staf boleh menyetujui dan menghapus foto ulasan, seperti ulasan pada umumnya | Tambah hak staf hanya jika diminta |
| K-19 | Akun demo pembeli dan admin saat toko online | **Tetap ada**, diminta pengguna pada 30 Desember 2026 supaya pengunjung bisa melihat isi toko dan panel | Admin demo hanya bisa melihat, dan hanya data contoh. Lihat [akun demo](10-persiapan-online.md#10-akun-demo-untuk-pengunjung) |

## Catatan kerja

### 30 Desember 2026 · Tes pertama di GitHub

- **Hasil.** Setelah push ke `main`, tes toko dan alur belanja lulus. Tes Laravel gagal, 524 dari 525.
- **Penyebab.** `.env.example` memakai bahasa `en`, sedangkan `.env` di komputer pengembangan memakai `id`. Tanggal di panel menjadi "31 Dec 2026". Pemasangan baru juga mendapat pesan galat berbahasa Inggris.
- **Perbaikan.** `.env.example` memakai `APP_NAME=LaraShop`, `APP_LOCALE=id`, dan `APP_FAKER_LOCALE=id_ID`. Kegagalannya bisa diulang dengan `en` dan hilang dengan `id`.
- **Lulus.** Tes penuh dengan pengaturan `.env.example`: 525 dari 525.
- **Commit dan push.** Ke `main` di GitHub atas izin pengguna.

### 30 Desember 2026 · README halaman depan

- **Permintaan.** Pengguna meminta pekerjaan lain diselesaikan dulu sambil menyiapkan server dan domain.
- **Dibuat.** `README.md` di akar proyek: fitur, tampilan, teknologi, cara menjalankan, dan tes. Gambarnya di `docs/gambar/`, diambil dari salinan database.
- **README Laravel.** Panduan 11.713 baris di `laravel-larashop/README.md` diganti README pendek tentang API dan panel admin, atas izin pengguna. Versi panjangnya tetap ada di riwayat Git.
- **README lama di GitHub.** `main` punya README yang dibuat pengguna lewat GitHub pada 14 Desember 2026 (`5c79158`) dan belum ada di komputer ini. Riwayatnya digabung tanpa menimpa, dan isi yang dipakai adalah README baru.
- **Lulus.** Langkah pemasangan dicoba di salinan bersih repo dengan SQLite: `composer run setup`, isi data, tautan penyimpanan, server Laravel, dan toko mode pengembangan. Hasilnya 75 produk, 150 pesanan, foto tampil, dan akun contoh bisa masuk.
- **Pemeriksaan sebelum push.** Tidak ada `.env`, sandi demo, kunci, atau cadangan database di commit yang dikirim. Tes alur belanja di browser lulus.
- **Belum diuji.** `queue:work` di salinan bersih.
- **Commit dan push.** Ke `main` di GitHub atas izin pengguna.

### 30 Desember 2026 · Akun demo terisi dan tanggal contoh ikut maju

- **Izin.** Pengguna menyetujui tanda contoh pada rekening, pengisian akun pembeli demo di database asli, tanggal contoh yang maju otomatis, dan penggantian sandi `customer@larashop.test`.
- **Rekening.** Halaman pesanan menulis "Contoh, jangan transfer" di atas nomor rekening.
- **Akun pembeli demo.** `DemoBuyerSeeder` menambah 7 pesanan dengan berbagai status, 2 retur, 1 ulasan berfoto, 4 notifikasi, dan 4 favorit. Stok tidak berubah, dan aman diulang.
- **Tanggal contoh.** `demo:advance-dates` memajukan semua tanggal data contoh sama jauh, termasuk nomor pesanan, kupon, dan notifikasi. Terjadwal pukul 00.10, hanya jika `DEMO_LOGIN=true`.
- **Database asli.** Tidak ada baris lama yang berubah, kecuali sandi `customer@larashop.test`. Sandi barunya acak dan tidak dicatat di mana pun. Akun demo tetap bisa masuk.
- **Cadangan.** `larashop-sebelum-isi-akun-demo-20261230-171841.sql` dipulihkan ke database sementara: 41 tabel sama persis. Cadangan sebelum langkah 8 dihapus. Percobaan pertama tidak bisa dipulihkan karena dibuat tanpa `--set-gtid-purged=OFF`, jadi dibuat ulang.
- **Lulus.** 5 tes baru, tes penuh 525 dari 525. Browser di salinan database: 10 pemeriksaan, termasuk Beli Lagi dan rekening di layar 320 px. Di salinan yang dimajukan 10 hari, dashboard 7 hari tetap berisi 35 pesanan terjual.
- **Sandi pelanggan contoh.** 25 akun `@example.com` ternyata masih memakai sandi bawaan. Atas izin pengguna, semuanya diganti dengan sandi acak yang tidak dicatat. Hanya kolom `password` dan `updated_at` yang berubah. Tidak ada lagi akun dengan sandi bawaan.
- **Cadangan terakhir.** `larashop-sebelum-ganti-sandi-contoh-20261230-173455.sql`, 41 tabel sama persis setelah dipulihkan. Menggantikan cadangan sebelum akun demo diisi, yang sudah dihapus.
- **Diketahui.** Seeder masih membuat akun contoh dengan sandi bawaan di database baru. Sudah ditulis di daftar periksa server.
- **Belum diuji.** Jadwal harian lewat cron di server sungguhan.
- **Commit.** Lokal di `tahap-1-kecepatan` atas izin pengguna, tanpa push.

### 30 Desember 2026 · Akun demo bisa dibuka untuk pengunjung saat online

- **Permintaan.** Pengguna menganggap fitur sudah cukup, akan membuka toko sebagai portofolio, dan ingin akun demo pembeli dan admin tetap seperti sekarang.
- **Pengaturan baru.** `DEMO_LOGIN=true` di server. Bawaannya mati. Di komputer pengembangan tidak ada yang berubah.
- **Pengaman.** Admin demo bisa membuka semua halaman, tetapi semua perubahan ditolak. Yang terbaca hanya data contoh, termasuk di pencarian, CSV, notifikasi, dan alamat langsung. Pembeli demo bisa berbelanja, tetapi tidak bisa mengubah profil, sandi, alamat, atau mengunggah berkas. Alamat baru di kode otomatis terkunci bagi akun demo.
- **Email** ke alamat contoh tidak dikirim selama akun demo dibuka.
- **Lulus.** 23 tes baru, termasuk mencoba semua alamat panel dan API yang mengubah data. Tes data pelanggan terbukti gagal saat penyaringnya dimatikan. Browser dengan `APP_ENV=production` di salinan database: 9 pemeriksaan pembeli dan 11 pemeriksaan panel. Tombol Beli Lagi tidak muncul di browser karena akun demo belum punya pesanan selesai, jadi hanya diuji lewat tes Laravel. Tes penuh: 520 dari 520.
- **Tes yang kadang gagal.** `MailThemeTest` memakai stok acak yang bisa nol. Stoknya sekarang tetap, begitu juga di `VariantTest`.
- **Diketahui.** Akun pembeli demo hampir kosong. Angka dashboard 7 hari akan menjadi nol setelah data contohnya berumur lebih dari seminggu. Nomor rekening di halaman pesanan belum diberi tanda contoh.
- **Commit.** Lokal di `tahap-1-kecepatan` atas izin pengguna, tanpa push.

### 30 Desember 2026 · Tes tidak lagi menyentuh penyimpanan toko

- **Masalah.** Setelah langkah 8 dipasang, tes penuh di folder asli menghapus satu foto ulasan contoh (`contoh-ulasan-4.webp`). `ReviewTest` mengisi data contoh tanpa penyimpanan tiruan, lalu menghapus ulasan. Foto produk, kategori, dan banner diperiksa dan tidak ada yang hilang.
- **Perbaikan.** `tests/TestCase.php` memakai penyimpanan tiruan untuk semua tes. Foto yang hilang dibuat ulang dengan cara yang sama seperti seeder.
- **Lulus.** Tes penuh di folder asli: 497 dari 497. Daftar 117 berkas di `storage/app/public` dan `storage/app/private` sama persis sebelum dan sesudah tes. Kedelapan foto contoh ada.
- **Commit.** Lokal di `tahap-1-kecepatan` atas izin pengguna, tanpa push.

### 30 Desember 2026 · Langkah 8 dipasang di toko asli

- **Izin.** Pengguna menyetujui cadangan baru, penghapusan cadangan lama, lima migrasi, foto ulasan contoh, pemasangan kode, dan commit lokal tanpa push.
- **Cadangan.** `larashop-sebelum-langkah-8-20261230-164305.sql` dipulihkan ke database sementara: 38 tabel sama persis. Migrasi dan petunjuk pemulihan di README juga dicoba di sana dan berhasil. Setelah itu `larashop-sebelum-retur-20261230-153945.sql` dihapus.
- **Database `larashop`.** Lima migrasi selesai. `ReviewPhotoSeeder` menambah 8 foto ulasan contoh, 2 di antaranya menunggu persetujuan. Tidak ada data lain yang diubah.
- **Kode.** Dipasang di atas pembaruan paket (`99d1970`). Aset panel dan toko dibangun ulang.
- **Lulus.** Tes penuh di folder asli dengan paket baru: 497 dari 497. Toko di port 5183 dan API di port 8100 dibaca langsung: foto ulasan, footer, kategori, dan banner tampil, dan halaman khusus petugas menolak tamu.
- **Belum diuji.** Safari, Firefox, ponsel sungguhan, dan membuka CSV di Excel.
- **Berikutnya.** Mencoba Midtrans di Sandbox setelah pengguna mengisi `MIDTRANS_SERVER_KEY`.

### 30 Desember 2026 · Paket yang bercelah diperbarui

- **Izin.** Pengguna menyetujui pembaruan versi kecil di Laravel, toko, dan panel, semua tes, dan commit lokal tanpa push.
- **Laravel.** 67 paket naik, tidak ada yang naik versi besar. Laravel 13.35 ke 13.50, Guzzle 8.2 ke 8.9, Pest 5.3 ke 5.5. `composer audit`: tidak ada celah.
- **Toko.** Axios 1.20 ke 1.23, React Router 8.5.0 ke 8.5.5, Vite 8.3 ke 8.4, follow-redirects 1.16.3. `npm audit`: 0.
- **Panel.** Vite 8.3 ke 8.4, ws 8.23.4, es-toolkit 1.54. `npm audit`: 0.
- **Cara.** Diuji dulu di salinan terpisah, lalu versi yang sama dipasang di folder asli. `package.json` dan `composer.json` tidak berubah, hanya berkas penguncinya.
- **Lulus.** Di salinan dan di folder asli: 420 dari 420 tes Laravel dan tes alur belanja. Build kedua aplikasi berhasil, dan gaya kode lulus dengan Pint yang baru.
- **Kecepatan.** JavaScript yang dimuat beranda naik 2%, dari 126,0 ke 128,5 kB setelah gzip, sekarang satu berkas, bukan empat. CSS sama persis. Waktu muat tidak diukur ulang.
- **Perlu dilakukan pengguna.** Matikan lalu nyalakan lagi server toko (port 5183), karena yang sedang berjalan masih memakai Vite lama. Setelah itu folder sisa `react-larashop/node_modules/@rolldown/.binding-win32-x64-msvc-*` boleh dihapus.

### 30 Desember 2026 · Langkah 8, CMS sederhana dan fitur tambahan, di salinan terpisah

- **Permintaan.** Pengguna meminta langkah 8 dikerjakan. Folder asli dan database `larashop` belum disentuh, kecuali catatan ini dan gambar buktinya.
- **Banner.** Tanggal mulai dan berakhir, dengan keadaan Tayang, Terjadwal, Berakhir, atau Nonaktif. Tautan ke kategori atau produk yang tidak ada ditolak. Jika dua admin mengedit banner yang sama, simpanan kedua ditolak supaya tidak menimpa.
- **Kategori.** Tombol naik dan turun. Urutannya sama di toko.
- **Footer.** Teks perkenalan, email, telepon, dan jam layanan. Kontak yang kosong tidak tampil.
- **Notifikasi.** Pembeli diberi tahu saat status pesanan, bukti transfer, atau returnya berubah. Petugas diberi tahu tentang pesanan baru, bukti transfer, masalah pembayaran online, retur, dan stok yang menipis. Hanya di dalam toko dan panel, tidak mengirim pesan keluar.
- **Ulasan berfoto.** Paling banyak 4 foto, 5 MB per foto. Foto digambar ulang menjadi WebP, disimpan privat, dan baru tampil setelah disetujui petugas. Halaman privasi dan syarat sudah menyebutnya.
- **CSV.** Pesanan sesuai saringan di layar dan produk terjual di dashboard. Isian yang mirip rumus dinetralkan. Pengunduhnya dicatat di log.
- **Beli lagi.** Memakai harga dan stok terbaru. Barang yang kurang atau tidak dijual lagi dilaporkan di keranjang. Menekan dua kali tidak menggandakan jumlah.
- **Database.** Lima migrasi: jadwal di `banners`, `sort_order` di `categories`, dan tabel `store_settings`, `notifications`, `review_photos`. Naik, turun, lalu naik lagi lulus di salinan database asli.

**Lulus:**

- Seluruh tes Laravel di atas commit langkah 7 (`55a9570`): 496 dari 496. Setelah itu satu pengaman foto dan satu tes ditambahkan, dan 15 dari 15 tes foto ulasan lulus. Tes penuh diulang saat pemasangan.
- Browser: 26 pemeriksaan pembeli, 24 pemeriksaan panel, 4 pemeriksaan panel akun, dan lebar 320, 390, 768, 1024, 1440 px di toko dan panel. Tidak ada galat konsol. Gambar: [toko](bukti/langkah-8/toko.jpg) dan [panel](bukti/langkah-8/panel.jpg).
- Empat proses bersamaan di MySQL: beli lagi, pindah kategori, setujui foto, setujui melawan hapus, verifikasi pembayaran, dan ulasan ganda. Tidak ada data ganda atau berkas tertinggal.
- Tes alur belanja Playwright milik langkah 7 tetap lulus.

**Keliru lalu diperbaiki:** ulasan yang terkirim bersamaan dijawab galat 500, sekarang dijelaskan sebagai ulasan ganda. Nominal di detail pesanan keluar dari kartunya di 320 px. Nama kategori di panel menimpa jumlah produk di 320 px. Alat uji sempat meluluskan panel akun tanpa membukanya, jadi pemeriksaannya diperketat dan diulang.

**Keterbatasan:** notifikasi lama belum dihapus otomatis. Draf dan versi konten ditunda.

**Belum diuji:** Safari, Firefox, ponsel sungguhan, dan Excel sungguhan untuk berkas CSV.

### 30 Desember 2026 · Langkah 7 di-commit, log harian, dan tes alur belanja

- **Izin.** Pengguna menyetujui commit lokal tanpa push, `LOG_STACK=daily` di `.env`, penghapusan log lama, dan pemasangan Playwright.
- **Log.** `laravel.log` 68 MB dihapus setelah isinya diperiksa: hampir seluruhnya galat koneksi database dari Oktober 2026. Galat kunci database dari hari ini berasal dari database uji dan tes. Log sekarang per hari, dan toko serta panel tetap berjalan.
- **Playwright.** `@playwright/test` 1.66 di `react-larashop`, memakai Chrome yang sudah terpasang. `package-lock.json` ikut dibersihkan dari sisa `oxlint`, `typescript`, dan tipe React yang tidak ada di `package.json`. Versi paket lain tidak berubah.
- **Tes alur belanja.** `npm run test:e2e`: tamu mencari produk, mengisi keranjang, masuk, memilih kurir, dan membuat pesanan. Total Rp 268.000 sesuai hitungan tangan, dan keranjang kosong setelahnya. Dijalankan juga oleh alur GitHub.
- **Database toko tidak tersentuh.** Tes memakai SQLite sementara. `ShoppingFlowSeeder` menolak berjalan di MySQL, dan produk uji tidak ada di `larashop`.
- **Lulus.** Tes alur belanja di folder asli dan di salinan bersih dengan langkah yang sama seperti di GitHub. Tes Laravel penuh tidak diulang, karena sesudah 420 tes lulus hanya ada satu seeder baru.
- **Temuan, belum diperbaiki.** Pemeriksaan paket menemukan celah keamanan pada versi yang terpasang: 17 paket PHP (termasuk Laravel, Guzzle, dan Symfony), 4 di toko (Axios, React Router, Vite, follow-redirects), dan 3 di panel (Vite, ws, es-toolkit). Untuk PHP, percobaan tanpa memasang menunjukkan pembaruan versi kecil tersedia, misalnya Laravel 13.35 ke 13.50. Wajib diperbarui sebelum online.
- **Belum diuji.** Alur GitHub di GitHub sendiri, karena belum ada push.

### 30 Desember 2026 · Langkah 7, persiapan online (bagian yang tidak butuh server)

- **Izin.** Pengguna meminta langkah 7 dikerjakan. Belum di-commit. `.env`, database asli, dan paket tidak diubah.
- **Avatar (F27).** Inisial nama dibuat sendiri oleh Laravel. Nama pelanggan tidak lagi dikirim ke ui-avatars.com.
- **Galat di browser pembeli.** Halaman yang bermasalah menampilkan pesan dan tombol muat ulang, bukan layar kosong. Galatnya dicatat di `storefront-TANGGAL.log`. Email, token, nomor panjang, dan parameter alamat disamarkan. Paling banyak 5 laporan per kunjungan dan 20 per menit per alamat.
- **Keamanan.** Hanya alamat toko yang boleh membaca API dari situs lain. Tiga header pengaman dipasang di semua jawaban Laravel.
- **Log harian.** Menjadi nilai bawaan di `config/logging.php` dan `.env.example`. `.env` lokal masih `single`, dan `laravel.log` 68 MB belum disentuh.
- **Cadangan harian.** `php artisan shop:backup` menyimpan database, foto toko, dan berkas pribadi, lalu menghapus cadangan yang lebih tua dari 14 hari. Terjadwal pukul 02.00, hanya di production. `--verify` memulihkannya ke database sementara.
- **Halaman baru.** `/syarat-ketentuan`, `/kebijakan-privasi`, dan `/kredit-foto`, dengan tautan di footer, halaman daftar, dan peta situs. Gambar: [halaman informasi](bukti/langkah-7/halaman-informasi.jpg). Daftar 87 foto dibuat oleh `alat/kredit-foto.mjs` dari `data/sumber-foto.csv`. Satu foto CC BY-SA yang kosong pembuatnya kini menyebut pengunggahnya.
- **Server.** Contoh Nginx, layanan antrean, daftar `.env`, cara memulihkan, dan daftar periksa ada di [10 · Persiapan online](10-persiapan-online.md).
- **Tes otomatis.** `.github/workflows/tests.yml`. Baru berjalan setelah ada push.
- **Retur.** Tombol "Batalkan pengajuan" ditinggikan dari 20 menjadi 44 px.

**Lulus:**

- Seluruh tes Laravel: 420 dari 420, di folder asli dan di salinan bersih yang mengikuti langkah alur GitHub (pasang paket, build, gaya kode, tes). Build kedua aplikasi berhasil.
- Cadangan sungguhan di database uji: 31 tabel sama persis setelah dipulihkan, dan 95 berkas unggahan sama persis dengan aslinya.
- Browser, toko: 40 pemeriksaan. Tiga halaman baru di enam lebar layar, footer di lima lebar, halaman galat, dan pencatatannya.
- Browser, retur: keenam status di toko dan panel, formulir, dan pesan salahnya, di 1366 dan 390 px. Kontras tulisan minimal 4,5:1. Ini menutup catatan "belum diperiksa" sebelumnya.
- Contoh Nginx dijalankan dengan Nginx 1.22 di komputer ini: 32 pemeriksaan, termasuk HTTPS, HTTP/2, gzip, cache, judul halaman, 404, dan berkas yang harus tertutup.

**Keliru lalu diperbaiki, di skrip uji:** logo panel terhitung sebagai avatar, catatan galat dibaca sebelum sempat masuk, dan `curl` Windows tidak mendukung HTTP/2 (dibuktikan lewat `openssl`).

**Belum diuji:** server sungguhan, `systemd`, cron, alur GitHub di GitHub, Safari, Firefox, dan ponsel sungguhan.

**Menunggu pengguna:** izin commit, `LOG_STACK=daily` di `.env` dan nasib log 68 MB, Playwright untuk tes alur belanja, tinjauan syarat dan kebijakan privasi, dan apakah toko portofolio ini boleh muncul di Google (K-16).

### 30 Desember 2026 · Foto banner toko asli diganti, tampilan Anggur Lembut di-commit

- **Izin.** Pengguna menyetujui penggantian empat foto banner dan urutannya di toko asli, pembuatan ulang salinan kecil banner dan kategori, dan commit lokal tanpa push.
- **Cadangan.** `LARASHOP-cadangan/banner-sebelum-anggur-lembut-20261230-153954` berisi `banners.sql` (tabel `banners`), folder `banners`, dan folder `small`. Salinan fotonya dibandingkan dan sama persis. Pemulihannya belum dicoba.
- **Database `larashop`.** Hanya kolom `image` dan `sort_order` pada empat baris `banners`. Urutan baru: Fashion Wanita, Rumah Tangga, Olahraga, Spare Part Motor. Judul, tulisan, dan tautannya tidak berubah.
- **Foto.** `banners/{kategori}.webp` 1920 × 1080. Dua belas salinan kecil dibuat ulang. Foto lama `banner-1` sampai `banner-4` dihapus dari toko setelah dicadangkan.
- **Bukti.** Toko di port 5183 dibuka di 1366 dan 390 px: foto dan urutan benar, tidak ada galat, tidak melebar. Tes penuh di atas kode gabungan dengan retur: 403 dari 403 lulus. Aset panel dan toko dibangun ulang.
- **Belum diperiksa.** Kontras di halaman retur yang baru, serta Safari, Firefox, dan ponsel sungguhan.
- **Commit.** Lokal di `tahap-1-kecepatan`, tanpa push.

### 30 Desember 2026 · Retur dipasang di toko asli

- **Izin.** Pengguna mengizinkan cadangan baru, migrasi, pemasangan kode, dan commit lokal tanpa push.
- **Cadangan.** `larashop-sebelum-retur-20261230-153945.sql` terbukti pulih: 36 tabel, `CHECKSUM TABLE` sama. Cadangan sebelum Midtrans sudah dihapus. Langkah pemulihan di [README](README.md#cadangan-database) diperbarui dan sudah dicoba di database sementara.
- **Database.** Tepat setelah migrasi, yang berubah hanya `order_returns`, `order_return_items`, dan `migrations`. Belum ada retur contoh di database asli; `ReturnSeeder` hanya berjalan lewat `demo:refresh`.
- **Lulus.** Seluruh tes Laravel di folder asli: 403 dari 403. Halaman panel dan API pesanan dengan data asli terbuka. Pesanan yang selesai kurang dari 7 hari menampilkan formulir retur.
- **Commit.** Dua commit lokal: akun demo di halaman masuk, lalu retur. Perubahan tampilan dibiarkan untuk sesi yang mengerjakannya.
- **Berikutnya.** Pengguna mengisi `MIDTRANS_SERVER_KEY` Sandbox, lalu pembayaran online dicoba di Sandbox yang sebenarnya.

### 30 Desember 2026 · Retur dan pengembalian dana, di salinan terpisah

- **Aturan.** Mengikuti K-09. Batas 7 hari dan alamat tujuan retur ada di `config/shop.php`. Alamatnya masih contoh.
- **Pembeli.** Di halaman pesanan yang sudah selesai: pilih barang dan jumlah, alasan, keterangan, 1–4 foto, dan rekening tujuan. Perkiraan dana langsung tampil. Pengajuan bisa dibatalkan sampai ditinjau toko. Gambar: [pesanan](bukti/langkah-6/retur-pembeli.jpg), [formulir di ponsel](bukti/langkah-6/retur-ponsel.jpg).
- **Panel.** Menu **Retur** baru, juga tampil di detail pesanan. Alurnya menunggu ditinjau, disetujui, barang diterima, dana dikembalikan. Retur bisa ditolak dengan alasan sebelum barang diterima. Gambar: [meninjau](bukti/langkah-6/admin-retur.jpg), [mencatat dana](bukti/langkah-6/admin-retur-dana.jpg).
- **Hak akses.** Staf meninjau dan menerima barang. Hanya admin yang melihat nomor rekening di panel dan mencatat dana. Nomor rekening disimpan terenkripsi. Foto hanya bisa dibuka petugas.
- **Dana.** Diskon dibagi menurut harga barang. Pembulatan dihitung kumulatif, jadi beberapa retur dari satu pesanan tidak pernah melebihi harga yang dibayar. Ongkir hanya dikembalikan sekali per pesanan. Aplikasi tidak mengirim uang.
- **Laporan.** Dashboard menampilkan dana yang dikembalikan terpisah dari pendapatan, dan jumlah retur yang menunggu. Produk terlaris dikurangi unit yang sudah kembali.
- **Database.** Dua tabel baru, `order_returns` dan `order_return_items`. Tidak ada tabel lama yang berubah. Migrasi naik, turun, dan naik lagi lulus di `larashop_uji_t9`.
- **Cacat yang ditemukan dan dibetulkan.** Laravel menomori ulang daftar dana per barang di jawaban API, sehingga formulir tidak mengenali barangnya. Ikon menu Retur belum terdaftar. Nominal terpotong dua baris di layar 320 px.
- **Lulus.** Seluruh tes Laravel di salinan: 399 dari 400. Yang gagal adalah ikon menu tadi, sudah dibetulkan dan lulus saat diulang. Sesudah itu hanya tes retur, tata letak, dan data contoh yang diulang. 41 tes retur baru lulus. 43 pemeriksaan browser lulus: alur pembeli, alur panel, dan lebar 320–1440 px. Delapan uji empat permintaan bersamaan di MySQL lulus: pengajuan, stok, ongkir, dan dana tercatat sekali.
- **Belum diuji.** Safari, Firefox, ponsel sungguhan, dan pengiriman email ke kotak masuk yang sebenarnya.
- **Belum dikerjakan.** Resi pengiriman balik, tukar barang, dan pengembalian dana otomatis lewat Midtrans. Kuota kupon tidak kembali karena retur.
- **Berikutnya.** Menunggu izin pengguna: cadangan baru, migrasi database asli, pemasangan kode, lalu commit lokal bersama akun demo.

### 30 Desember 2026 · Tampilan Anggur Lembut selesai diuji

- **Kecepatan beranda di ponsel** (simulasi 1,6 Mbps dan prosesor 4x lebih lambat, versi lama dan baru bergantian, 3 putaran, nilai tengah):

| | Lama | Baru |
|---|---|---|
| Tampil pertama | 2,71 detik | 1,39 detik |
| Foto utama (LCP) | 3,12 detik | 1,65 detik |
| Harga pertama terlihat | 3,05 detik | 1,33 detik |
| Siap diklik | 2,46 detik | 2,57 detik, masih dalam rentang goyangan |
| Pergeseran tampilan (CLS) | 0,021 | 0,000 |

- **Perbaikan setelah pengukuran pertama.** Versi awal memperlambat harga sekitar 0,5 detik, karena foto hero berebut unduhan dengan JavaScript. Kini tulisan slide dan satu kartu produk ikut ditulis di HTML. `GET /banners` membawa `category` dan `product`, jadi pilihan produknya hanya ditentukan di server. Foto slide lain baru diunduh setelah 2,5 detik.
- **Cacat yang ditemukan dan dibetulkan.** Tulisan tombol di email tidak terlihat karena sewarna dengan latarnya. Usap ke kanan di ponsel terbaca sebagai "kembali". Beberapa teks abu-abu dan bintang ulasan kurang kontras.
- **Foto banner.** Salinan ponsel 34–64 kB, foto besar 101–134 kB. Gambar pratinjau tautan (`public/share.png`) sudah digambar ulang.
- **Lulus.** Seluruh tes Laravel: 359 dari 361 saat dijalankan penuh. Dua yang gagal adalah tes email baru yang keliru ditulis, sudah dibetulkan dan lulus saat diulang. Uji browser hero, navigasi, katalog, detail, keranjang tamu, masuk, checkout, favorit, dan judul halaman lulus. Kontras minimal 4,5:1 lulus di 36 tampilan toko dan 22 halaman panel, di luar tulisan di atas foto hero. Tampilan sebelum dan sesudah JavaScript sama persis di 390, 768, 1366, dan 1920 px.
- **Uji lama yang disesuaikan.** Beberapa langkah memakai hero lama atau produk yang kini bervarian. Yang diubah hanya langkah ujinya.
- **Belum diuji.** Safari, Firefox, dan ponsel sungguhan. Hasil ukur di atas adalah simulasi di laptop.
- **Toko asli.** `public/build` dan `react-larashop/dist` sudah dibangun ulang. Database dan foto banner belum diubah, jadi hero di sana masih memakai foto lama 1600 × 600. Menunggu izin pengguna.
- **Area uji.** Database `larashop_uji_l2` dan `larashop_uji_l3` sudah dihapus.
- **Commit.** Belum, menunggu izin pengguna.

### 30 Desember 2026 · Akun demo terisi sekali klik di halaman masuk

- **Permintaan.** Klik tab Pembeli atau Admin langsung mengisi email dan sandi akun demo.
- **Cara kerja.** Kode `App\Services\DemoLogin` membaca `laravel-larashop/storage/app/private/demo-login.json` (kunci `customer` dan `admin`, masing-masing `email` dan `password`). Berkas itu diabaikan Git. Pengisian hanya aktif jika `APP_ENV=local`. Tanpa berkas itu, formulir masuk tetap biasa.
- **Bukti.** 21 tes terkait lulus, tiga di antaranya baru. Di toko dan panel yang sedang menyala: 14 pemeriksaan klik lulus, dan berkas sandi tidak bisa dibuka dari browser. Tes penuh tidak diulang.
- **Commit.** Belum, menunggu izin pengguna.

### 30 Desember 2026 · Tab Pembeli dan Admin di halaman masuk, dua akun demo

- **Permintaan.** Pengguna ingin memeriksa perubahan sampai dashboard pembeli dan admin.
- **Halaman masuk.** Login toko dan login panel mendapat tab "Masuk sebagai: Pembeli / Admin" yang saling menautkan. Alamat panel diambil dari `LARASHOP_API_TARGET`, atau `VITE_ADMIN_URL` jika diisi. Aset panel dibangun ulang.
- **Akun di database `larashop`.** `pembeli.demo@larashop.test` (pembeli, satu alamat di Bandung) dan `admin.demo@larashop.test` (admin). Sandinya hanya diberikan ke pengguna, tidak ditulis di sini. Akun lama tidak diubah.
- **Bukti.** 16 tes terkait lulus, satu di antaranya baru. Di toko dan panel yang sedang menyala: kedua tab, masuk, dashboard, dan keluar berhasil, lebar 320 sampai 1440 tidak melebar. Gambar: `bukti/langkah-6/masuk-pembeli.jpg`, `masuk-admin.jpg`. Tes penuh tidak diulang.
- **Perhatian.** `php artisan demo:refresh` menghapus kedua akun ini, karena hanya akun di `UserSeeder::LOGIN_ACCOUNTS` yang dipertahankan. Hapus akun admin demo sebelum toko dipasang di internet.
- **Commit.** Di-commit lokal atas izin pengguna, tanpa push.
- **Berikutnya.** Menunggu kunci Midtrans Sandbox dari pengguna.

### 30 Desember 2026 · Pembayaran Midtrans dipasang di toko asli

- **Izin.** Pengguna menyetujui penggantian cadangan, tabel baru di database `larashop`, pemasangan kode, dan commit lokal tanpa push.
- **Cadangan.** `larashop-sebelum-midtrans-20261230-144241.sql`. Dipulihkan ke database sementara, 35 tabel, tidak ada perbedaan. Cadangan sebelum ongkir lalu dihapus. Cara memulihkannya diuji dan ditulis di [README](README.md): tabel `payment_attempts` harus dihapus dulu.
- **Database.** Hanya bertambah tabel `payment_attempts` dan satu baris di `migrations`. Tabel lain sama persis.
- **Kode.** Dipasang di atas tampilan Anggur Lembut yang belum di-commit, tanpa menimpanya. Aset panel dibangun ulang.
- **Bukti.** Tes penuh di folder asli: 348 dari 348 lulus (termasuk empat tes sesi tampilan). Dashboard, pesanan, dan tiga halaman pembayaran di panel menjawab 200 dengan data asli. Tanpa kunci, API pesanan hanya menawarkan transfer bank.
- **Commit.** Hanya kode pembayaran, bukti, dan catatannya. Perubahan tampilan dibiarkan untuk sesi yang mengerjakannya.
- **Belum diuji.** Midtrans Sandbox yang sebenarnya.
- **Berikutnya.** Pengguna mengisi `MIDTRANS_SERVER_KEY` Sandbox di `laravel-larashop/.env`, lalu alurnya dicoba. Sesudah itu retur, menunggu K-09.

### 30 Desember 2026 · Pembayaran Midtrans mode uji (bagian ketiga langkah 6)

- **Permintaan.** Pengguna mengizinkan pengerjaan di salinan terpisah, tanpa mengubah toko dan database asli. Selama pengerjaan itu, folder proyek dan database `larashop` tidak diubah.
- **Letak kode.** Dibuat di salinan terpisah dari commit `0dbc0ea`, 36 berkas, lalu dipasang (lihat entri di atas).
- **Cara kerja.** Tombol "Bayar sekarang" membuka halaman Midtrans. Pesanan lunas hanya dari jawaban server Midtrans, bukan dari alamat halaman atau isi notifikasi. Uang yang terlambat, dobel, berbeda jumlah, atau ditarik kembali masuk tab "Online perlu ditindak" di panel, dan pesanannya tidak diubah otomatis. Transfer bank tetap ada. Tanpa `MIDTRANS_SERVER_KEY`, hanya transfer bank yang tampil.
- **Database.** Satu tabel baru, `payment_attempts`. Migrasi naik, turun, naik di salinan database: 34 tabel lain tetap sama.
- **Bukti.** Tes penuh Laravel: 344 dari 344 lulus. Uji browser dengan Midtrans tiruan, dijalankan di atas gabungan dengan tampilan Anggur Lembut: 36 pemeriksaan lulus (alur bayar, alur batal, panel petugas, lebar 320 sampai 1440). Empat proses bersamaan di MySQL, enam putaran: satu tagihan, lunas sekali, stok benar. Gambar: `bukti/langkah-6/bayar-online.jpg`, `bayar-online-ponsel.jpg`, `bayar-online-terlambat.jpg`, `admin-online-perlu-ditindak.jpg`.
- **Perbaikan dari tinjauan ulang.** Dana yang ditarik kembali tetap ditandai walau petugas sudah menyelesaikan catatan bukti transfernya. Jawaban Midtrans yang terlambat tidak mengubah pembayaran yang sudah diterima. Klik kedua yang menunggu terlalu lama mendapat penjelasan, bukan galat server.
- **Penggabungan.** Dicoba di folder sementara dengan perubahan tampilan sesi lain yang belum di-commit: tidak bentrok. Dua berkas sama-sama diubah, `layouts/admin.blade.php` dan `OrderDetail.jsx`.
- **Belum diuji.** Midtrans Sandbox yang sebenarnya, karena kuncinya belum diisi di `.env`.
- **Kendala.** Midtrans tidak bisa mengirim notifikasi ke localhost. Status ditanyakan saat pembeli membuka pesanan, menekan "Cek status", dan setelah tenggat habis (butuh queue worker).
- **Berikutnya.** Lihat entri di atas.

### 30 Desember 2026 · Tampilan Anggur Lembut dipasang (belum selesai diuji)

- **Izin.** Pengguna menyetujui perubahan kode tampilan toko, akun pelanggan, dan panel admin, tanpa commit. Beranda baru tidak boleh lebih lambat daripada yang lama.
- **Toko.** Warna baru diatur lewat token di `src/index.css`, termasuk abu-abu dan merah galat yang disesuaikan. Font judul kini Plus Jakarta Sans (9,6 kB, sebelumnya 38 kB). Beranda memakai `components/Hero.jsx`: slide dari banner panel admin, putar otomatis 7 detik, tombol jeda, panah, usap, dan keyboard. Kategori pada slide pertama tampil paling depan. Jarak atas semua halaman disamakan.
- **Laravel.** `/toko` menulis foto slide pertama dan isi banner langsung di HTML (`storefront/hero.blade.php`). Salinan kecil banner kini potongan tegak 9:16 untuk ponsel, dan salinan kategori 240 px. Panel, logo, ikon, avatar, dan email (`resources/views/mail/larashop.css`) ikut berganti warna.
- **Foto contoh.** `database/seeders/assets/banners` kini berisi empat foto 1920 × 1080 bernama sesuai kategori. Slide pembuka memakai selendang sutra berwarna anggur dan emas. Sumbernya ada di `data/sumber-foto.csv`.
- **Lulus.** 61 tes Laravel yang terkait (foto kecil, HTML toko, logo, data contoh). Uji hero di browser lulus, dijalankan sebelum foto selendang dipasang: foto sesuai layar, ukuran tetap 320–1920 px, putar otomatis, jeda, usap, keyboard, kurangi gerak, tanpa banner, dan foto gagal dimuat.
- **Belum diuji.** Kecepatan lama dan baru, seluruh tes Laravel, uji browser lama (`e2e3`–`e2e7`, sebagian perlu disesuaikan dengan beranda baru), tampilan email, dan kontras semua halaman.
- **Belum dikerjakan.** `public/share.png` masih hijau. Bagian identitas di dokumen 03 masih menyebut warna dan font lama. Foto handuk 310 kB (131 kB di ponsel), di atas sasaran 80 kB untuk ponsel.
- **Toko asli.** Database dan foto belum diubah, jadi hero di sana masih memakai foto lama 1600 × 600 dengan urutan lama. Aset panel di `public/build` sudah dibangun ulang, `react-larashop/dist` belum.
- **Area uji.** Database `larashop_uji_l2` masih ada dan boleh dihapus setelah pengujian selesai.

### 30 Desember 2026 · Ongkir dipasang di database asli, folder cadangan masuk proyek

- **Permintaan.** Pengguna mengizinkan cadangan, pemasangan kode ongkir, migrasi, tarif contoh, dan commit lokal tanpa push. Pengguna juga meminta folder cadangan dipindah ke dalam proyek dan dijelaskan di README.
- **Folder cadangan.** Dipindah dari samping proyek ke `LARASHOP-cadangan/` di akar proyek. `.gitignore` mengabaikannya, karena isinya data pengguna. Cara membuat, menguji, dan memulihkan ada di [README](README.md#cadangan-database).
- **Cadangan baru.** `larashop-sebelum-ongkir-20261230-131840.sql`. Dipulihkan ke database sementara, 35 tabel, tidak ada perbedaan. Cadangan sebelum migrasi varian lalu dihapus.
- **Hasil.** Hanya tabel `couriers`, `orders`, dan `migrations` yang berubah. Ongkir, total, dan status 150 pesanan tetap sama.
- **Diperiksa dengan data asli.** Semua 26 alamat mendapat ongkir, dan enam halaman panel terbuka. Aset panel dibangun ulang.
- **Tes Laravel di folder ini.** 306 lulus.
- **Perintah pemulihan dicoba dulu.** Perintah `SOURCE` lewat `mysql -e` ditolak MySQL versi ini, jadi README memakai `cmd /c` dengan `<`. Cadangan ini, setelah dipulihkan, dimigrasi, dan diisi tarif, menghasilkan tarif dan nama kurir pesanan yang sama dengan database asli.
- **Berikutnya.** Pembayaran otomatis Midtrans mode uji. Kunci mode uji diisi pengguna sendiri di `.env`.

### 30 Desember 2026 · Ongkir simulasi (bagian kedua langkah 6)

- **Permintaan.** Pengguna menyetujui ongkir simulasi menurut wilayah dan berat, menggantikan RajaOngkir (K-08).
- **Keadaan.** Kode selesai dan teruji di salinan proyek terpisah, supaya toko di server lokal tidak galat selama pengerjaan. **Folder ini dan database asli belum diubah.** Kode dan migrasinya harus dipasang bersamaan.
- **Cara hitung.** Tarif per kilogram menurut tujuh wilayah tujuan, dikali berat yang dibulatkan ke atas, minimal 1 kg. Asal kirim Jakarta, diatur di `config/shop.php`. Tarifnya contoh, dan checkout menuliskan hal itu.
- **Checkout.** Ongkir dihitung ulang setiap alamat berganti. Kurir termurah terpilih lebih dulu. Selama ongkir belum diketahui, total tidak ditampilkan dan tombol pesan mati dengan alasannya.
- **Total berubah.** Browser mengirim total yang dilihat pembeli. Jika harga, berat, atau tarif sudah berubah, pesanan ditolak dan selisihnya disebutkan.
- **Alamat.** Provinsi dipilih dari daftar 38 provinsi. Alamat lama dengan provinsi yang tidak dikenal harus diperbaiki dulu. 26 alamat di database asli sudah cocok semua.
- **Pesanan.** Nama kurir dan estimasi disalin ke pesanan, jadi tidak ikut berubah saat kurir diedit atau dihapus.
- **Panel.** Petugas mengisi tarif dan estimasi per wilayah. Wilayah yang dikosongkan berarti tidak dilayani.
- **Mengganti dengan layanan luar.** Perhitungan ada di `ShippingService`. Tarif dari layanan luar harus diambil sebelum transaksi checkout, supaya stok tidak terkunci selama menunggu jaringan.
- **Tes Laravel.** 306 lulus. Putaran pertama gagal satu, karena empat bagian tes yang berjalan bersamaan memakai folder penyimpanan palsu yang sama. Sejak itu tiap bagian diberi `TEST_TOKEN` sendiri.
- **Browser, salinan database.** SHIP-01 lulus, termasuk ganti alamat, tarif lama, dan koneksi putus. Lebar 320–1440 piksel tidak melebar ke samping di toko dan panel.
- **Serentak di MySQL.** Tiga putaran lulus.
- **Migrasi di salinan data asli.** Naik, turun, lalu naik lagi berhasil. Setelah diturunkan, data kurir dan pesanan sama persis. Ongkir dan total 150 pesanan lama tidak berubah.
- **Jumlah query.** 4 untuk menghitung ongkir.
- **Bukti.** [Checkout](bukti/langkah-6/ongkir-checkout.jpg), [ponsel](bukti/langkah-6/ongkir-ponsel.jpg), [kurir tidak melayani](bukti/langkah-6/ongkir-kurir-tidak-melayani.jpg), [total berubah](bukti/langkah-6/ongkir-total-berubah.jpg), dan [panel tarif](bukti/langkah-6/admin-tarif-kurir.jpg).
- **Jika migrasi dibatalkan.** Setiap kurir kembali ke satu tarif, yaitu tarif wilayah pertama yang dilayaninya. Tarif wilayah lain hilang.
- **Belum diuji.** Safari, Firefox, dan ponsel sungguhan.
- **Berikutnya.** Jika pengguna mengizinkan, cadangkan database asli, pasang kode, migrasikan, dan isi tarif contoh. Setelah itu pembayaran otomatis Midtrans mode uji.

### 30 Desember 2026 · Warna untuk pembeli wanita

- **Permintaan.** Pengguna ingin menjual ke pembeli wanita dengan gaya lembut dan warna hangat (cokelat keunguan, krem), dan bertanya apakah warna usulan cocok.
- **Penilaian.** Rubi terlalu menyala untuk gaya itu. Usulan diubah menjadi Anggur Lembut: latar gelap `#2A1418`, warna utama `#8C2F48`, emas madu `#EFBF82`, krem `#FAF1EA`, dan latar halaman putih. Kontras putih di atas warna utama 8,0:1.
- **Isi contoh.** Slide pembuka memakai foto satin, kategori Fashion Wanita tampil pertama, dan produk pilihan dari kategori itu.
- **Kendala.** Foto satin aslinya hanya 800 × 800, jadi akan tampak buram di layar besar. Perlu dicari foto kain serupa yang lebih besar di Wikimedia Commons.
- **Batasan.** Ini penilaian desain dari satu contoh gaya, belum diuji ke calon pembeli.
- **Status.** Baru berupa gambar. Kode, database, dan foto toko belum diubah.

### 30 Desember 2026 · Warna baru tanpa hijau

- **Permintaan.** Tema usahawan dihapus. Warna harus melambangkan kesenangan dan kemewahan. Pengguna tidak suka hijau zamrud sebagai warna utama, jadi usulan Zamrud dan Emas batal. Hero selebar layar tetap dipakai.
- **Hasil.** Tiga contoh dengan foto dan susunan yang sama:

  | Pilihan | Latar gelap | Warna utama | Aksen | Kontras putih di atas warna utama |
  |---|---|---|---|---|
  | Rubi dan Emas (usulan) | `#24060F` | `#A3123F` | `#F4C264` | 7,7:1 |
  | Ungu dan Emas | `#150729` | `#5F22C0` | `#F6C455` | 8,5:1 |
  | Onyx dan Fuchsia | `#110D10` | `#C4175F` | `#ECD2A4` | 5,8:1 |

- **Slide.** [Empat slide Rubi](bukti/tampilan/warna-1-rubi-empat-slide.jpg) memakai isi banner yang sudah ada.
- **Hal yang perlu dijaga.** Rubi dekat dengan merah tanda galat, jadi pesan galat harus dibedakan dengan ikon, tulisan, dan nada merah yang lain.
- **Status.** Baru berupa gambar. Kode, database, dan foto toko belum diubah.

### 30 Desember 2026 · Rekomendasi hero penuh dan warna baru

- **Permintaan.** Hero selebar layar seperti proyek TIKETING SISTEM. Tampilan dan warna melambangkan modern, fleksibel, usahawan, mengikuti zaman, dan kekayaan. Pengguna meminta rekomendasi. Ini menggantikan contoh Ceria, Tegas, dan Segar.
- **Acuan.** Kode dan tangkapan layar TIKETING SISTEM hanya dibaca. Fotonya selebar layar di belakang navbar, tingginya sekitar 81% layar, dan slide bisa digeser.
- **Usulan.** Zamrud dan Emas: malam `#06130E`, zamrud `#08794F`, emas `#F3C155`, latar putih. Kontras putih di atas zamrud 5,4:1, dan emas di atas malam 11,4:1. Font judul Plus Jakarta Sans. Alternatifnya Safir dan Emas, serta Grafit dan Tembaga.
- **Isi hero.** [Empat slide](bukti/tampilan/hero-empat-slide.jpg) dari banner yang sudah ada, jadi foto, judul, dan urutannya bisa diganti dari panel admin. Setiap slide menampilkan satu produk yang bisa langsung dimasukkan ke keranjang.
- **Kebutuhan.** Foto banner sekarang 1600 × 600, terlalu pendek. Sumber aslinya di Wikimedia Commons lebih dari 3000 piksel, jadi bisa dipotong ulang. Foto motor dipotong supaya merek perusahaan lain tidak terlihat.
- **Risiko.** Foto selebar layar lebih besar daripada foto hero sekarang. Kecepatan harus diukur sebelum dan sesudah dipasang, dengan potongan foto terpisah untuk ponsel.
- **Kesalahan.** Contoh sempat tampil tanpa foto produk karena bentrok nama variabel di skrip gambar. Sudah diperbaiki. Berkas foto toko tidak berubah.
- **Status.** Baru berupa gambar. Kode, database, dan foto toko belum diubah.

### 30 Desember 2026 · Cadangan lama dihapus

- **Permintaan.** Pengguna mengizinkan cadangan lama dihapus jika tidak lagi berhubungan dengan proyek.
- **Diperiksa dulu.** Tidak ada kode yang memakai folder itu. Semua 89 foto yang dirujuk database ada di penyimpanan toko.
- **Dihapus.** Empat berkas `.sql` lama dan `storage-public-sebelum-data-75`. Entri di bawah yang menyebutnya merujuk ke berkas yang sudah tidak ada.
- **Tersisa.** `LARASHOP-cadangan/larashop-sebelum-migrasi-varian-20261230-124957.sql`, di samping folder proyek. Selanjutnya cukup simpan satu cadangan terbaru.

### 30 Desember 2026 · Varian dipasang di database asli dan di-commit

- **Permintaan.** Pengguna mengizinkan cadangan, dua migrasi varian, pengisian 112 varian contoh, dan commit lokal tanpa push.
- **Cadangan.** `LARASHOP-cadangan/larashop-sebelum-migrasi-varian-20261230-124957.sql`. Dipulihkan ke database sementara, 34 tabel, tidak ada perbedaan. Database sementara sudah dihapus. Berkas ini berisi data pengguna, jadi jangan dibagikan.
- **Cadangan pertama gagal dipulihkan.** Berkasnya memuat penanda GTID, yang ditolak server yang sama. Berkas itu dihapus dan dibuat ulang. Untuk cadangan berikutnya, pakai `--set-gtid-purged=OFF`.
- **Hasil.** 112 varian di 30 produk. Total stok tetap 2.110, dan harga, nama, serta SKU produk tidak berubah. 20 tabel lain, termasuk pesanan dan pengguna, sama persis dengan cadangan.
- **Diperiksa di server lokal.** 12 halaman detail produk menjawab 200, jadi galat 500 di entri bawah sudah hilang. Sembilan halaman panel juga terbuka dengan data asli.
- **Isi commit.** 77 berkas varian, termasuk rentang harga varian di `PageMeta.php` beserta tesnya. Entri varian di bawah ditulis sebelum migrasi dan commit ini.
- **Berikutnya.** Ongkir, menunggu kunci API RajaOngkir dari pengguna.

### 30 Desember 2026 · Varian produk (bagian pertama langkah 6)

- **Permintaan.** Pengguna menyetujui langkah 6 dimulai dari varian.
- **Keadaan.** Kode selesai dan teruji di salinan database. **Database asli belum dimigrasi**, sehingga detail produk di server lokal menjawab galat 500 sampai migrasi dijalankan. Belum di-commit.
- **Toko.** Pembeli memilih ukuran atau warna di halaman produk, atau lewat pemilih cepat di kartu produk. Harga, stok, foto, dan jumlah mengikuti pilihannya. Pilihan yang habis dicoret. Varian tidak dipilihkan otomatis, supaya ukuran tidak salah beli.
- **Keranjang dan pesanan.** Setiap varian punya baris sendiri, termasuk di keranjang tamu, penggabungan setelah masuk, beli langsung, dan invoice. Pesanan menyalin SKU, pilihan, dan berat. Pesanan lama dibiarkan kosong, karena nilainya dulu tidak dicatat.
- **Panel.** Petugas menulis isi pilihan, lalu mengisi daftar kombinasinya. Stok varian pertama kali harus sama dengan stok produk, jadi tidak tergandakan. Stok dikoreksi per varian. Varian hanya bisa dihapus jika stoknya 0. Batasnya 2 pilihan dan 60 varian per produk.
- **Cara simpan.** Lihat [06](06-transaksi.md) bagian 3.
- **Tabrakan kunci database.** Uji serentak menemukan checkout bisa menjawab galat 500 jika bersamaan dengan pembatalan pesanan. Masalah ini ada sejak langkah 5. Datanya tetap benar. Sekarang transaksinya diulang otomatis, paling banyak 3 kali.
- **Masalah lain yang ditemukan saat uji dan diperbaiki.**
  - Jumlah naik sendiri setelah pindah dari varian yang stoknya sedikit.
  - Foto varian lama tertinggal saat memilih varian tanpa foto.
  - Halaman menjadi kosong jika berkas pemilih cepat gagal diunduh. Sekarang pembeli dibawa ke halaman produk.
  - Nama pilihan yang kosong atau kembar di panel diabaikan tanpa pesan.
- **Tes Laravel.** 281 lulus.
- **Browser, salinan database.** 79 pemeriksaan lulus, termasuk lebar 320–1440 piksel di toko dan panel.
- **Serentak di MySQL.** 11 putaran lulus. Satu unit terakhir terjual sekali.
- **Migrasi di salinan data asli.** Naik, turun, lalu naik lagi berhasil. `VariantSeeder` membuat 112 varian di 30 produk. Total stok tetap 2.110.
- **Jumlah query.** 5–9 di halaman stok dan varian, 12 di API detail produk.
- **Bukti.** [Detail](bukti/langkah-6/detail-ponsel.jpg), [pemilih cepat](bukti/langkah-6/lihat-cepat.jpg), [keranjang](bukti/langkah-6/keranjang-konflik.jpg), [panel](bukti/langkah-6/admin-buat-varian.jpg), dan [stok](bukti/langkah-6/admin-stok-varian.jpg).
- **Sesudah migrasi.** Migrasi bisa dibatalkan, kecuali jika satu keranjang sudah berisi dua varian dari produk yang sama. Pembatalan akan berhenti sebelum mengubah apa pun.
- **Belum diuji.** Safari, Firefox, dan ponsel sungguhan.
- **Berikutnya.** Cadangkan database asli, migrasikan, dan isi varian contoh jika pengguna mengizinkan. Setelah itu ongkir, yang memerlukan kunci API RajaOngkir.

### 30 Desember 2026 · Contoh tampilan baru

- **Permintaan.** Pengguna menilai tampilan toko kurang bagus dan kurang menarik, dan bertanya apakah perombakannya bisa bersamaan dengan langkah 8.
- **Hasil.** Tiga contoh gambar beranda untuk desktop dan ponsel, memakai foto, nama, dan harga produk asli. Kode toko belum diubah. Bentuk navbar dan logo A dipertahankan.
- **Pembagian kerja.** Bisa bersamaan dengan langkah 8, kecuali beranda dan footer yang harus dipegang satu sesi. Kartu produk, detail, keranjang, dan checkout menunggu varian selesai, karena berkasnya sama.
- **Batasan.** Barang hanya bisa menyatu dengan bidang warna jika fotonya berlatar putih. Foto lain tampil dalam bingkai. Font contoh (Bricolage Grotesque, Archivo, Plus Jakarta Sans) berlisensi terbuka dan belum dipasang di toko.
- **Berikutnya.** Pengguna memilih satu gaya.

### 30 Desember 2026 · SEO dan pratinjau tautan (bagian langkah 7)

- **Permintaan.** Pengguna menyetujui judul, deskripsi, peta situs, dan pratinjau tautan, tanpa commit dulu.
- **Cara kerja.** Laravel membaca hasil build toko (`react-larashop/dist/index.html`) dan menambahkan judul, deskripsi, alamat resmi, gambar berbagi, dan data terstruktur Product. Rutenya `/toko/...`, tanpa sesi dan cookie. Aturannya ada di `PageMeta.php`.
- **Yang masuk hasil pencarian.** Beranda, katalog, satu kategori, satu merek, dan produk aktif. Hasil pencarian, gabungan filter, keranjang, akun, dan halaman masuk diberi `noindex`.
- **Alamat salah.** Produk atau halaman yang tidak ada kini dijawab 404. Sebelumnya selalu 200.
- **Gambar berbagi.** Foto produk dikirim sebagai JPEG, karena tidak semua aplikasi pesan bisa membaca WebP. Dari 55 produk yang diperiksa, yang terbesar 141 kB. Halaman lain memakai `public/share.png`.
- **Judul di browser.** Setiap halaman punya judul sendiri lewat `usePageTitle`. Detail produk, keranjang, checkout, dan detail pesanan dipasang oleh sesi varian, karena berkasnya sedang mereka ubah.
- **Halaman merek.** Judul di katalog kini menyebut nama merek. Sebelumnya tetap "Semua produk".
- **Tes Laravel.** 232 lulus, termasuk tes baru untuk SEO. Tes varian milik sesi lain yang sedang dikerjakan ikut terhitung.
- **Browser, salinan database.** 181 pemeriksaan lulus. Semua 100 alamat di peta situs terbuka, dan judul dari server sama dengan judul setelah JavaScript berjalan.
- **Uji yang sempat gagal.** Empat, semuanya salah tes. Tiga menganggap alamat resmi tanpa filter sebagai kosong, dan satu masih mengharapkan 200 untuk alamat salah.
- **Waktu server.** HTML toko dijawab dalam 72–81 ms, dibanding 57 ms untuk `/up`, pada server uji tanpa OPcache. Berkas statis lebih cepat, jadi ukur lagi di hosting.
- **Untuk server sungguhan.** Berkas yang ada di `dist` dikirim langsung. Alamat lain diteruskan ke Laravel dengan awalan `/toko`, kecuali `/api`, `/admin`, dan `/storage`. `npm run preview` sudah meniru susunan ini. Server dev di port 5183 belum menyisipkan data ke HTML awal.
- **Belum diuji.** Pratinjau sungguhan di WhatsApp dan pemeriksaan di Google, karena toko belum online.
- **Produk bervarian.** Data terstrukturnya menampilkan rentang harga (`AggregateOffer`). Ditambahkan setelah model varian tersedia, dan 44 tes SEO dan foto lulus. Bagian ini belum ikut di-commit dan harus masuk bersama varian.
- **Commit.** Pengguna mengizinkan commit lokal tanpa push. Isi commit diuji di folder terpisah tanpa kode varian.
- **Berikutnya.** Sebelum online, putuskan apakah toko portofolio dengan produk contoh ini boleh masuk Google.

### 30 Desember 2026 · Percepatan pemuatan toko (bagian langkah 7)

- **Permintaan.** Pengguna menyetujui pemasangan v3 tanpa commit, lalu meminta masalah serupa langsung diperbaiki sampai tuntas tanpa meminta izin lagi.
- **Dipasang.** `index.html` meminta data dan foto utama bersamaan dengan JavaScript untuk beranda, katalog, dan detail produk. `useApi` memakai hasilnya sekali, dan mengulang permintaan biasa jika gagal. Sebelas halaman lain dimuat saat dibuka. Font judul tidak lagi didahulukan.
- **Format harga.** `formatRupiah` ditulis tanpa `Intl.NumberFormat`, yang memakan sekitar 110 ms saat gambar pertama pada CPU 4× lebih lambat. Lebih dari 20.000 nilai dibandingkan dan hasilnya sama, kecuali minus nol yang kini ditulis "Rp 0". Pengaruhnya pada LCP belum pasti: median 3,36 → 2,82 detik, tetapi rentangnya tumpang tindih.
- **Masalah yang ditemukan dan diperbaiki.**
  - Layar kosong jika berkas halaman gagal diunduh. Sekarang tampil pesan dan tombol "Coba lagi".
  - Tombol favorit diam saja, dan "Tambah ke keranjang" ditolak, jika ditekan sebelum akun selesai diperiksa. Ini lebih mungkin terjadi karena produk kini tampil lebih cepat. Sekarang favorit langsung dikirim, dan tombol keranjang menunggu lalu memasukkan barang tepat sekali.
- **Kecepatan.** Syarat uji sama dengan entri langkah 4, versi yang sudah di-commit dan versi baru bergantian, median 4 kali. Laptop memakai baterai dan lebih lambat daripada saat pengukuran sebelumnya, jadi bandingkan hanya di dalam tabel ini:

  | Halaman | LCP lama | LCP baru | Harga terlihat | Tampilan pertama |
  |---|---|---|---|---|
  | Beranda | 4,63 detik | 3,16 detik | 3,88 → 3,09 detik | 2,90 → 2,73 detik |
  | Katalog | 4,69 detik | 3,55 detik | 3,69 → 3,44 detik | 2,67 → 2,81 detik |
  | Detail produk | 3,90 detik | 3,14 detik | 3,45 → 3,08 detik | 2,52 → 2,67 detik |

- **Sasaran.** LCP 2,5 detik belum tercapai pada simulasi ini. Hasil terbaik v3 saat laptop lebih cepat adalah 2,65 detik di beranda. Sisanya waktu mengunduh dan menjalankan JavaScript. Ukur lagi di hosting dan ponsel sungguhan sebelum mengubah lebih jauh.
- **Browser, salinan database.** 179 pemeriksaan lulus: beranda, katalog, detail, pencarian, navbar, 11 halaman yang dimuat terpisah, pembelian sampai pesanan jadi, dan enam keadaan gagal atau lambat. Termasuk keranjang tamu yang tergabung tepat sekali setelah masuk, juga saat halaman login lambat diunduh dan formulirnya terkirim dua kali.
- **Tinjauan kode.** Sesi langkah 5 membaca perubahan ini dan tidak menemukan masalah. Uji penggabungan keranjang ditambahkan atas sarannya.
- **Tes Laravel.** Tidak dijalankan ulang karena kode Laravel tidak berubah sejak 192 tes lulus.
- **Pengukuran yang dibuang.** Satu putaran katalog menunjukkan 5,2 detik untuk versi baru. Skrip meninggalkan halaman sebelum fotonya selesai, dan putaran berikutnya melambat. Setelah skrip menunggu, lonjakan itu tidak muncul lagi.
- **Belum diuji.** Safari, Firefox, dan ponsel sungguhan.
- **Commit.** Pengguna mengizinkan commit lokal tanpa push.
- **Berikutnya.** Langkah 6 atau sisa langkah 7, menunggu pilihan pengguna.

### 30 Desember 2026 · Penyebab LCP beranda 3,9 detik (bagian langkah 7)

- **Permintaan.** Pengguna meminta penyebabnya dicari. Percobaan dilakukan di salinan sementara. **Kode toko belum diubah.**
- **Penyebab.** Langkah pemuatan saling menunggu. JavaScript selesai diunduh pada 1,4 detik dan dijalankan sampai 2,2 detik. Data produk utama baru diminta setelah itu, paling akhir dari lima permintaan. Foto utamanya baru diminta pada 2,9 detik dan berebut dengan 12 foto lain. Ukuran foto utama hanya 23 kB.
- **Dicoba di beranda.** Syarat uji sama dengan entri langkah 4, bergantian, median 3 sampai 4 kali:

  | Percobaan | LCP | Catatan |
  |---|---|---|
  | Sekarang | 4,02–4,04 detik | Tampilan pertama 2,40 detik |
  | v1: data dan foto utama diambil dari `index.html`, bersamaan dengan JavaScript | 2,92 detik | Pengaruh terbesar |
  | v2: v1 + 11 halaman yang jarang dibuka dimuat saat perlu | 2,87 detik | JavaScript awal 131 → sekitar 122 kB, ditambah berkas kecil per halaman |
  | v3: v2 + font judul tidak lagi didahulukan | 2,65–2,66 detik | Tampilan pertama 2,27 detik |
  | v4: v3 + data langsung dipakai pada gambar pertama | 2,62–2,67 detik | CLS 0,021 → 0, tetapi tampilan pertama mundur ke 2,67 detik |

- **Halaman lain, hanya v4 yang diukur.** Katalog 3,88 → 2,56 detik. Detail produk 3,41 → 2,78 detik.
- **Usulan.** v3. LCP-nya sama dengan v4, layar kosongnya lebih singkat, dan kodenya lebih sederhana.
- **Sasaran.** v3 masih 0,15 detik di atas sasaran 2,5 detik. Sisanya waktu mengunduh dan menjalankan JavaScript.
- **Kekurangan v3.** Pada jaringan lambat, judul tampil dengan font cadangan dulu, lalu berganti.
- **Batasan ukuran.** Server uji PHP melayani satu permintaan sekaligus, jadi antreannya lebih panjang daripada di hosting.
- **Gagal di tengah jalan.** Satu putaran pengukuran terbuang karena alamat halaman salah.
- **Berikutnya.** Pasang v3 jika pengguna setuju, lalu uji ulang semua halaman toko.

### 30 Desember 2026 · Foto kecil kategori dan koleksi (bagian langkah 7)

- **Permintaan.** Pengguna menyetujui pembuatan versi kecil foto kategori dan koleksi, tanpa commit dan tanpa mengubah database asli.
- **Hasil.** Beranda memakai salinan kecil: kategori 120 px dan koleksi 960 px, format WebP. Dua belas foto turun dari 661 kB menjadi 248 kB. Foto asli tidak berubah dan tetap dipakai di menu dan panel admin.
- **Cara kerja.** Salinan dibuat saat foto diunggah di panel, dan terhapus bersama foto aslinya. Letaknya di `storage/app/public/small`. API mengirim `image_small_url`. Jika salinan tidak ada, isinya alamat foto asli.
- **Dilewati.** Foto yang sudah lebih kecil, rusak, atau lebih dari 20 megapiksel tetap memakai foto asli. Batas itu mencegah server kehabisan memori. Foto ponsel yang tersimpan miring ditegakkan.
- **Perintah baru.** `php artisan photos:small` membuat salinan yang belum ada dan menghapus yang tidak terpakai. Aman diulang. Jalankan sekali di server baru yang fotonya sudah ada, dan setelah `demo:refresh` jika sebelumnya ada foto unggahan.
- **Di komputer ini.** Perintah itu sudah dijalankan: 12 berkas baru di `storage`. Database hanya dibaca.
- **Dibuat.** `SmallPhoto.php`, `MakeSmallPhotos.php`, dan `SmallPhotoTest.php`. **Diubah.** `HandlesUploads`, `Category`, `Banner`, `CategoryResource`, `CatalogController`, `CatalogSeeder`, dan `Home.jsx`.
- **Tes otomatis.** Semua 192 tes dengan 1.401 pemeriksaan lulus, termasuk 5 tes baru. Pint lulus.
- **Browser, salinan database.** 36 pemeriksaan beranda, detail, dan keranjang tamu lulus. Ketajaman dibandingkan pada layar 390 px dengan kerapatan 3×: foto koleksi sedikit lebih lembut, tetapi tetap jelas.
- **Kecepatan beranda.** Syarat uji sama dengan entri langkah 4, median 3 kali, bergantian. Unduhan 1.058 → 645 kB. LCP 4,14 → 3,91 detik, selisihnya kecil. Sasaran 2,5 detik tetap belum tercapai.
- **Gagal di tengah jalan.** Dua tes baru sempat gagal karena data perannya belum diisi, bukan karena kodenya.
- **Belum diuji.** Unggah foto lewat panel di browser. Alurnya baru diperiksa lewat tes otomatis.
- **Cara membatalkan.** Kembalikan berkas dari Git, lalu hapus folder `storage/app/public/small`.
- **Commit.** Pengguna mengizinkan commit lokal tanpa push.
- **Berikutnya.** Cari penyebab LCP yang masih 3,9 detik.

### 30 Desember 2026 · Commit langkah 5

- **Izin.** Pengguna menyetujui commit lokal tanpa push.
- **Isi.** 108 berkas langkah 5 dan pembaruan catatan ini. Entri langkah 5 dan migrasinya di bawah masih menulis "belum di-commit" karena dibuat lebih dulu.
- **Diperiksa sebelum commit.** 187 tes dengan 1.371 pemeriksaan lulus dalam 30 detik dengan empat proses, setelah kode langkah 4 dan 5 bersatu. Pint lulus dan toko bisa di-build.
- **Berikutnya.** Langkah 6 mulai dari varian. Bagian langkah 7 yang tidak menyentuh halaman detail produk bisa berjalan bersamaan.

### 30 Desember 2026 · Migrasi langkah 5 di database asli

- **Izin.** Pengguna menyetujui pencadangan dan migrasi. Commit belum termasuk.
- **Cadangan.** `LARASHOP-cadangan/larashop-sebelum-migrasi-langkah-5-20261230-105147.sql`. Dipulihkan ke database sementara, 32 tabel, tidak ada perbedaan. Database sementara sudah dihapus. Berkas ini berisi data pengguna, jadi jangan dibagikan.
- **Migrasi.** Tiga migrasi `2026_12_30_1008*` berjalan. Sebelum dan sesudahnya sama: 150 pesanan, total Rp78.414.000, 75 produk, stok 2.110, 28 pengguna. Kelima bukti transfer mendapat waktu unggah.
- **Diperiksa di database asli, hanya membaca.** Delapan halaman panel terbuka tanpa galat, dan pratinjau keranjang tamu menjawab lewat server di port 8000. Tidak ada pesanan percobaan yang dibuat.
- **Kendala.** Server masih di port 8000, sedangkan toko meneruskan permintaan ke 8100. `queue:work` tidak berjalan.
- **Cara membatalkan.** `php artisan migrate:rollback --step=3`, atau pulihkan cadangan di atas.
- **Berikutnya.** Pengguna menyalakan ulang server dan `queue:work`, lalu commit langkah 4 dan 5 setelah diizinkan.

### 30 Desember 2026 · Langkah 4, beranda, katalog, dan detail produk

- **Permintaan.** Pengguna menyetujui perubahan beranda, katalog, dan detail produk serta penggantian warna ungu menjadi hijau, tanpa commit dulu.
- **Beranda.** Satu produk utama tanpa geser otomatis, yaitu produk unggulan terbaru yang masih ada stoknya. Disusul kategori, pilihan kami, koleksi, paling banyak diulas, baru datang, dan info layanan. Setiap bagian punya pesan gagal dan tombol ulang sendiri.
- **F07 selesai.** Klaim "Garansi uang kembali 100%" dan "Gratis ongkir" dihapus. Info layanan hanya memuat hal yang berlaku di toko. Footer menyebut toko ini proyek portofolio.
- **Katalog.** Filter tersimpan di URL dan mengikuti tombol kembali dan maju. Filter bisa dihapus satu per satu. Di ponsel dan tablet, pilihan di panel bawah baru berlaku setelah "Terapkan". Posisi gulir kembali seperti semula saat pulang dari halaman produk.
- **Detail.** Foto bisa diperbesar, spesifikasi menjadi tabel, dan jumlah selalu antara 1 dan stok. Tamu bisa menambah ke keranjang. "Beli langsung" memakai kontrak dari langkah 5. Di ponsel hanya ada satu bilah bawah.
- **Pencarian.** Saran muncul setelah dua huruf dan bisa dipilih dengan panah. Jawaban lama yang datang terlambat tidak menimpa yang baru.
- **API katalog.** Daftar produk dan produk terkait membawa status favorit pengguna dan jumlah ulasan. Urutan kini punya penentu kedua, supaya produk dengan nilai sama tidak muncul di dua halaman.
- **Font.** Inter dan Playfair Display disimpan di `public/fonts`, jadi toko tidak lagi meminta font ke Google. Playfair yang diperkecil dinamai "LaraShop Display" karena lisensinya melarang nama asli untuk versi yang diubah. Lisensinya ikut disimpan.
- **Warna.** Tidak ada lagi kelas ungu di toko, tampilan Blade, maupun kode Laravel. Status "diproses" menjadi biru dan "dikirim" menjadi sian. Avatar bawaan menjadi hijau. Aset panel sudah di-build ulang.
- **Dibuat.** `WishlistButton.jsx`, `useAddToCart.js`, `useScrollPosition.js`, dan `CatalogApiTest.php`.
- **Tes otomatis.** Semua 187 tes dengan 1.371 pemeriksaan lulus, termasuk 6 tes katalog baru. Pint lulus.
- **Browser, salinan database.** 127 pemeriksaan lulus: 73 untuk halaman baru dan 54 untuk navbar yang diuji ulang. Mencakup ID-02, HOME-01, HOME-02, CAT-01, dan A11Y-01 pada 7 lebar layar (320 sampai 1440 px).
- **HOME-01.** Pada 390×844, tombol beli produk utama berakhir di 546 px, di atas menu bawah yang mulai di 779 px. Pada 1366×855, di 484 px. Versi lama tidak menampilkan harga di layar pertama ponsel.
- **Kecepatan.** Edge tanpa layar, 390×844, cache kosong, 1,6 Mbps, latensi 150 ms, CPU diperlambat 4×, median 3 kali, versi lama dan baru bergantian:

  | Halaman | LCP lama | LCP baru | Harga pertama terlihat | Pergeseran (CLS) | Unduhan |
  |---|---|---|---|---|---|
  | Beranda | 4,75 detik | 4,10 detik | tidak ada → 3,4 detik | 0 → 0,021 | 649 → 1.055 kB |
  | Katalog | 4,15 detik | 3,92 detik | tidak ada → 3,0 detik | 0,089 → 0 | 677 → 803 kB |

- **Sasaran belum tercapai.** LCP ponsel masih di atas 2,5 detik. Unduhan beranda naik 406 kB. Empat foto koleksi (466 kB) dan delapan foto kategori (197 kB) disimpan jauh lebih besar dari ukuran tampilnya.
- **Dicoba, tidak membantu.** "Baru datang" dikurangi dari 8 menjadi 4 produk, tetapi unduhan tetap sama. Perubahannya dipertahankan supaya beranda lebih pendek.
- **Gagal di tengah jalan.** Spasi berlebih pada jumlah ulasan dan judul yang terlalu rapat dengan navbar, keduanya sudah diperbaiki. Beberapa kegagalan lain berasal dari skrip uji. Dua pengukuran kecepatan awal dibuang karena skripnya salah dan versi lama dibangun tanpa alamat API.
- **Gambar.** [Beranda](bukti/langkah-4/beranda-desktop.jpg), [katalog](bukti/langkah-4/katalog-desktop.jpg), [detail](bukti/langkah-4/detail-desktop.jpg), [saran pencarian](bukti/langkah-4/saran-pencarian.jpg), [ponsel](bukti/langkah-4/beranda-katalog-detail-ponsel.jpg). Sebagian diambil sesaat sebelum "Baru datang" dikurangi.
- **Belum diuji.** Safari, Firefox, ponsel sungguhan, pembesaran 200%, pembaca layar, dan INP.
- **Perlu diputuskan nanti.** Avatar bawaan diambil dari ui-avatars.com, jadi nama pengguna terkirim ke layanan luar. Sebaiknya diganti inisial yang dibuat sendiri sebelum toko online.
- **Commit.** Pengguna mengizinkan commit lokal tanpa push. `User.php` (warna avatar) ikut commit langkah 5 karena berisi perubahan kedua langkah. Berkas langkah 4 sudah dicoba di-build sendiri dan berhasil, tetapi tes Laravel hanya dijalankan bersama perubahan langkah 5. Sampai langkah 5 di-commit, keranjang tamu dan "Beli langsung" belum berfungsi di branch ini.
- **Berikutnya.** Commit langkah 5, lalu foto kecil untuk kategori dan koleksi di langkah 7.

### 30 Desember 2026 · Langkah 5, keranjang tamu, autentikasi, dan admin inti

- **Permintaan.** Pengguna meminta langkah 5 dikerjakan bersamaan dengan langkah 4 di sesi lain, lalu info tahap yang bisa berjalan paralel.
- **Harus dilakukan sebelum dipakai.** Cadangkan `larashop`, lalu jalankan `php artisan migrate` untuk tiga migrasi `2026_12_30_1008*`. Menunggu izin pengguna. Sampai itu dijalankan, checkout, dashboard, dan stok di database asli galat.
- **Keranjang tamu.** Browser hanya menyimpan ID produk dan jumlah. Harga dan stok selalu dari `POST /cart/preview`. Setelah masuk, `POST /cart/merge` menggabungkannya tepat satu kali berkat `merge_id`. Jumlah yang melebihi stok dan barang nonaktif ditampilkan sebagai konflik, dan pembeli yang memutuskan.
- **Beli langsung.** `/checkout?product=ID&quantity=N`. Isi keranjang tidak berubah.
- **Checkout.** `checkout_id` membuat pengiriman ulang mengembalikan pesanan yang sama.
- **Autentikasi.** Kembali ke halaman asal beserta filternya, tujuan ke situs lain ditolak, pesan saat sesi berakhir, tab lain ikut masuk dan keluar, tombol lihat password, dan pesan gagal di dalam formulir.
- **Admin.** Sidebar geser di ponsel dan mode ikon di desktop, pencarian, dashboard dengan rentang tanggal, antrean pembayaran, serta halaman stok dengan riwayat. Stok hanya diubah lewat halaman Stok. Formulir produk menolak menimpa perubahan petugas lain. JavaScript panel turun dari 424 kB menjadi 11 kB.
- **F11 selesai.** Terlaris dan pendapatan hanya menghitung pesanan yang dibayar dan tidak dibatalkan. Pesanan yang dibayar lalu dibatalkan ditampilkan terpisah.
- **Dibuat.** `CartService`, `StockService`, `SalesReport`, `StockReason`, `CartMerge`, `StockMovement`, tiga controller admin, trait `ReadsFilters`, tiga migrasi, tampilan `inventory`, `payments`, dan `search`, serta tes `GuestCartTest`, `DirectCheckoutTest`, dan `Admin/{Access,Inventory,Layout,PaymentQueue,SalesReport}Test`. Di toko: `src/lib/{id,guestCart,redirect,useSubmit}.js` dan `Notice.jsx`.
- **Tes otomatis.** Semua 187 tes dengan 1.371 pemeriksaan lulus, dijalankan dalam empat proses. Pint lulus.
- **MySQL, salinan database.** Migrasi naik, mundur, dan naik lagi berhasil. Jumlah pesanan (150) dan totalnya tetap. Empat server bersamaan, tiga putaran: gabung, tambah barang, checkout, dan koreksi stok tidak menghasilkan barang, pesanan, atau stok ganda. Ini bukan uji beban.
- **Browser, salinan database.** 115 pemeriksaan lulus: 76 di toko dan 39 di panel. Mencakup AUTH-01, AUTH-02, CART-01 sampai CART-03, ERR-02 untuk checkout, dan ADM-01 sampai ADM-03. Halaman panel yang diperiksa (25), keranjang, checkout, akun, dan halaman masuk tidak melebar pada 320 sampai 1366 px atau lebih.
- **Gambar.** [Dashboard](bukti/langkah-5/admin-dashboard.jpg), [dashboard ponsel](bukti/langkah-5/admin-dashboard-ponsel.jpg), [pembayaran](bukti/langkah-5/admin-pembayaran.jpg), [stok](bukti/langkah-5/admin-stok.jpg), [konflik keranjang](bukti/langkah-5/keranjang-konflik.jpg), [keranjang ponsel](bukti/langkah-5/keranjang-ponsel.jpg).
- **Ditemukan dan diperbaiki saat uji.** Empat jenis halaman panel melebar di lebar tertentu, fokus tidak masuk ke sidebar ponsel, beberapa kotak cari dan tombol alamat tanpa nama untuk pembaca layar, serta sumbu grafik memakai titik desimal.
- **Tidak terjelaskan.** Satu putaran uji browser berhenti di skenario sesi karena batas waktu. Tiga putaran berikutnya lulus, dan kedua tab terbukti diam setelah berganti akun. Penyebabnya tidak ditemukan.
- **Belum dikerjakan.** Favorit untuk tamu tetap perlu login. Pengembalian dana baru berupa angka dan peringatan, menunggu K-09.
- **Belum diuji.** Safari, Firefox, ponsel sungguhan, pembaca layar, dan pengiriman email sungguhan.
- **Kecepatan dengan 75 produk, sebelum langkah 5, laptop memakai baterai.** Katalog 81–83 ms, beranda tamu 281–298 ms (sasaran 250 ms belum tercapai). Perlu diukur ulang saat laptop dicolok listrik.
- **Commit.** Belum. `AuthCard.jsx` dan layout admin memakai logo dari langkah 4, jadi langkah 4 harus di-commit lebih dulu atau bersamaan.
- **Cara membatalkan.** `php artisan migrate:rollback --step=3`, lalu kembalikan berkas dari Git. Riwayat stok ikut terhapus.
- **Berikutnya.** Migrasi database asli, commit, lalu langkah 6. Yang bisa paralel dengan sisa langkah 4: varian bagian server dan panel, serta bagian langkah 7 yang tidak menyentuh halaman toko.

### 30 Desember 2026 · Langkah 4, logo A dan navbar toko

- **Permintaan.** Pengguna menyetujui pemasangan logo A dan perapian navbar, tanpa commit dulu. Halaman lain menunggu pengguna melihat hasilnya.
- **Pembagian berkas.** Langkah 5 dikerjakan sesi lain bersamaan. Sesi ini memegang navbar, footer, layout, kartu produk, tiga halaman utama toko, `index.css`, dan aset logo. Logo di layout admin dan `AuthCard.jsx` dipasang sesi langkah 5.
- **Logo.** Komponen `Logo.jsx` di toko dan `<x-logo>` di Blade. Terpasang di navbar, footer, halaman masuk admin, dan halaman awal Laravel. Favicon SVG menyesuaikan tema gelap, ditambah `favicon.ico` dan ikon 180 px.
- **Navbar.** Mengikuti [03](03-identitas-navigasi.md): melayang, mengecil setelah gulir lebih dari 36 px, dan melebar saat dibuka. Menu, pencarian, dan akun memakai satu panel. Kategori baru diambil saat menu akan dibuka.
- **Ponsel.** Menu bawah berisi Beranda, Kategori, Favorit, Keranjang, dan Akun. Disembunyikan di checkout dan saat panel terbuka.
- **Berbeda dari spesifikasi.** Kepekatan latar 92% sejak awal, karena 84% terlihat pucat di latar terang. Kategori berupa tautan, jadi klik langsung membuka katalog. Belum ada pintasan panel admin, kampanye di akhir menu ponsel, logo susunan vertikal, dan ikon 192/512.
- **Diperiksa.** 54 pemeriksaan browser lulus di salinan database: NAV-01 sampai NAV-03 dan A11Y-01 sampai A11Y-03 untuk navbar, pada 7 lebar layar (320 sampai 1440 px), sebagai tamu dan pelanggan. `BrandingTest` 8 tes lulus. Gambar: [desktop dan admin](bukti/langkah-4/navbar-desktop-dan-admin.jpg), [ponsel](bukti/langkah-4/navbar-ponsel.jpg).
- **Gagal di tengah jalan.** Garis ikon menu menimpa tulisan, serta area klik logo dan tombol Daftar kurang dari 44 px. Ketiganya sudah diperbaiki dan diuji ulang.
- **Ukuran.** JavaScript toko naik dari 119 kB menjadi 122 kB, dan CSS dari 8 kB menjadi 10 kB (terkompresi).
- **Belum diuji.** Safari, iPhone, Firefox, pembesaran 200%, pembaca layar, dan kecepatan setelah perubahan. Halaman masuk admin diperiksa dengan CSS uji. Warnanya baru benar setelah sesi langkah 5 menambah warna di `app.css` dan menjalankan build.
- **Berikutnya.** Pengguna melihat hasilnya, lalu beranda, katalog, dan detail. Tombol dan tautan di isi halaman masih ungu.

### 30 Desember 2026 · Database asli diisi 75 produk

- **Izin.** Pengguna menyetujui penghapusan data lama di database `larashop` beserta foto produk dan kategori lama. Daftar yang dihapus ditunjukkan lebih dulu.
- **Cadangan.** Dibuat ulang tepat sebelum penghapusan: `LARASHOP-cadangan/larashop-sebelum-data-75-20261230-100127.sql`. Dipulihkan ke database sementara, 32 tabel, tidak ada perbedaan. Salinan foto lama juga sama.
- **Dihapus.** 52 produk, 41 pesanan, 31 ulasan, 21 akun, data katalog dan kupon lama, serta 60 foto. Termasuk data yang dibuat setelah pengisian awal: satu kategori dan satu merek tanpa produk, satu akun tanpa pesanan, dan satu pesanan batal.
- **Hasil.** 75 produk, 150 pesanan, 97 ulasan, 28 pengguna. Hitungan subtotal, total, pembayaran, dan urutan waktu tidak ada yang salah. Password dan avatar tiga akun login tidak berubah.
- **Diperiksa lewat server yang berjalan (port 8000).** API menampilkan 75 produk di 7 halaman, dan 87 gambar terbuka.
- **Belum diuji.** Tampilan toko dengan database asli di browser, serta login admin dan staff, karena password-nya milik pengguna. Password akun customer diterima.
- **Kendala.** Server masih di port 8000, sedangkan alamat gambar memakai 8100. Gambar baru tampil di browser setelah `php artisan serve` dinyalakan ulang.
- **Commit.** Pengguna mengizinkan commit lokal tanpa push. Sebelum commit, 115 tes lulus dalam 23 detik dengan tiga proses, dan Pint lulus.
- **Berikutnya.** Langkah 4, mulai dari pemasangan logo A.

### 30 Desember 2026 · Langkah 3, data 75 produk

- **Permintaan.** Pengguna mengurangi jumlah produk dari 109 menjadi sekitar 70, lalu menyetujui 75. Sesi ini yang mengerjakan.
- **Foto.** 87 foto dari Wikimedia Commons: 75 produk, 8 kategori, dan 4 banner. Semua sudah dilihat, tidak ada yang ganda, dan ukurannya sesuai batas. Sumbernya di [sumber-foto.csv](data/sumber-foto.csv), dengan kolom baru `perubahan`.
- **Label merek dihapus dari foto** kaos, jaket, blender, rice cooker, dan set pisau. Lisensinya mengizinkan perubahan asalkan disebutkan.
- **Produk disesuaikan dengan fotonya.** Rak sepatu 2 tingkat, headphone berkabel, rok plisket mini, hijab bermotif, sandal tali anyam, resistance tube, tali skipping manik, cangkir satuan, lampu kabut tanpa LED, dan teko klasik.
- **Dibuat.** `database/seeders/data/produk.csv`, `database/seeders/assets/`, perintah `demo:refresh`, `public/images/tanpa-gambar.svg`, dan `tests/Feature/DemoDataTest.php`.
- **Diubah.** Seeder katalog, banner, kupon, pengguna, dan pesanan. Gambar cadangan di `Product`, `Category`, dan `Brand` sekarang berkas lokal. `ProductTest` mengikuti daftar baru.
- **Isi contoh.** 150 pesanan dalam 90 hari (95 selesai, 12 dikirim, 12 diproses, 9 dibayar, 10 menunggu, 12 dibatalkan), 97 ulasan, dan 28 pengguna termasuk 3 akun login.
- **Diperiksa di salinan database.** DATA-01 sampai DATA-04 dan DATA-06 lulus. DATA-05 lulus sebagian: jumlahnya sama setelah dua kali jalan dan admin bisa masuk, tetapi login staff dan customer belum dicoba. Hitungan subtotal, total, dan pembayaran tidak ada yang berbeda. Perintah dijalankan dua kali dengan hasil sama. Semua 115 tes lulus dalam 36 detik dengan tiga proses. 18 pemeriksaan browser lulus. Gambar: [katalog](bukti/langkah-3/katalog-75-produk.jpg), [beranda, detail, dan dashboard](bukti/langkah-3/beranda-detail-dashboard.jpg).
- **Gagal di tengah jalan.** Satu tes gagal karena beberapa proses tes berbagi folder penyimpanan tiruan. Setelah foldernya dipisah dengan `TEST_TOKEN`, tesnya lulus.
- **Cadangan database asli.** `LARASHOP-cadangan/larashop-sebelum-data-75-*.sql` sudah terbukti bisa dipulihkan. Foto lama ada di `LARASHOP-cadangan/storage-public-sebelum-data-75`.
- **Belum.** Database asli belum diisi. Kecepatan katalog belum diukur ulang. Kemiripan merek fiktif dengan merek terdaftar belum diperiksa. Toko masih memuat font dari Google.
- **Sebelum online.** Buat halaman kredit foto, karena sebagian besar foto berlisensi CC BY atau CC BY-SA.
- **Cara menjalankan.** `php artisan demo:refresh`. Perintah ini menghapus semua data toko kecuali tiga akun login, dan menolak berjalan di production. Pemulihan: impor cadangan dan kembalikan folder foto.

### 30 Desember 2026 · Migrasi database asli dan commit langkah 2

- **Izin.** Pengguna menyetujui pencadangan, migrasi, dan commit lokal tanpa push.
- **Cadangan.** `LARASHOP-cadangan/larashop-sebelum-migrasi-langkah-2-20261230-093644.sql`, di samping folder proyek dan di luar Git. Cadangan dipulihkan ke database sementara, lalu 32 tabelnya terbukti sama dengan aslinya. Berkas ini berisi data pengguna, jadi jangan dibagikan.
- **Migrasi.** Dua migrasi `2026_12_30_*` berjalan di `larashop`. Sebelum dan sesudahnya sama: 24 pengguna, 41 pesanan, 52 produk, total pesanan Rp76.680.000. Kedua kolom baru ada dan aturan hapus pengguna menjadi `RESTRICT`.
- **Commit.** Langkah 2, konsep logo, dan catatan ini. Foto dan `data/sumber-foto.csv` belum di-commit karena masih dikumpulkan.
- **Perlu dilakukan pengguna.** Nyalakan ulang `php artisan serve` supaya memakai port 8100, karena server yang sekarang masih di 8000. Nyalakan juga `php artisan queue:work`, karena pembatalan otomatis dan email bergantung padanya.
- **Cara membatalkan.** `php artisan migrate:rollback --step=2`, atau pulihkan cadangan di atas.

### 30 Desember 2026 · Foto produk (langkah 3 bagian A), catatan sementara

- **Siap: 41 dari 121.** Ukuran dan batas berkasnya sesuai rencana, sudah dilihat satu per satu. Berkas di `laravel-larashop/database/seeders/assets/products/`, sumbernya di [sumber-foto.csv](data/sumber-foto.csv).
- **Sumber.** Wikimedia Commons. Pexels dan Unsplash butuh kunci API, dan StockSnap menolak unduhan otomatis.
- **Ditolak setelah dilihat.** Foto yang memperlihatkan merek, misalnya LETO, POLO, ROLY, Samsung, Interstate, Mobil 1, Michelin, dan Brionvega. Label yang tidak terbaca di dalam kerah masih diterima.
- **Belum.** Produk lain, 8 kategori, dan 4 banner. Database dan toko belum memakai foto-foto ini.
- **Sebelum online.** Hampir semua foto berlisensi CC BY atau CC BY-SA, jadi toko perlu halaman kredit yang menyebut pembuat, lisensi, dan bahwa foto dipotong.

### 30 Desember 2026 · Langkah 2, bug transaksi dan keamanan

- **Permintaan.** Pengguna meminta bagian yang bisa berjalan paralel dengan langkah 1: langkah 2, foto, dan konsep logo.
- **Sebelum online atau dipakai.** Cadangkan database, lalu jalankan `php artisan migrate`. Tanpa itu, checkout dan penolakan bukti galat karena kolom baru belum ada. Setelahnya nyalakan ulang `queue:work`.

| Bagian | Hasil |
|---|---|
| 2.1 F19 | Bukti hanya bisa diverifikasi atau ditolak saat pesanan `pending` dan bukti menunggu pemeriksaan. Keputusan atas bukti yang sudah diganti pelanggan juga ditolak. |
| 2.2 F20 | Semua perubahan status mengunci pesanan lebih dulu. Status `paid` hanya lewat verifikasi. Pembeli tidak bisa membatalkan pesanan yang baru saja diverifikasi. |
| 2.3 F29 | Keranjang, kupon, dan produk dikunci. Subtotal dan item memakai harga yang sama. |
| 2.4 F21 | Migrasi `restrict_user_deletion_on_orders_table`. Panel menolak menghapus pengguna yang punya pesanan dan menyarankan nonaktif. |
| 2.5 F22 | Ganti password mencabut token lain. Berlaku juga saat admin mengganti password pengguna dan saat reset lewat panel. Token berlaku 30 hari (`SANCTUM_EXPIRATION`). |
| 2.6 F23 | Batas percobaan terpasang sesuai tabel. Tiap rute punya hitungan sendiri, jadi mencoba kupon tidak memblokir checkout. Lupa password memberi jawaban yang sama, di API dan di panel. |
| 2.7 F24 | `per_page` 1–48, filter bukan teks diabaikan, dan `%` serta `_` dicari sebagai huruf biasa. |
| 2.8 F08, F09 | Bukti disimpan di disk privat dan hanya bisa dibuka pemilik serta petugas. API mengganti `proof_url` dengan `has_proof` dan `rejection_reason`. Bukti ditolak mendapat tenggat baru, lalu pesanan batal otomatis dan stok kembali. |
| 2.9 F25 | `laravel-larashop/larashop` dikeluarkan dari Git (`git rm --cached`). Berkasnya masih ada di komputer. |

- **Dibuat.** Dua migrasi `2026_12_30_*`, `tests/Feature/OrderTransactionTest.php`, `PaymentProofTest.php`, `ApiSecurityTest.php`.
- **Diubah.** `OrderService.php` dan pemanggilnya, controller terkait, `Order`, `Payment`, `Product`, `OrderResource`, rute, `config/sanctum.php`, `lang/id/passwords.php`, `.env.example`, README aplikasi, tampilan detail pesanan di panel, dan `OrderDetail.jsx` di toko.
- **Tes lama yang disesuaikan.** Tes hapus pengguna sekarang memakai pelanggan tanpa pesanan, karena aturan barunya memang menolak yang punya pesanan. `ApiTest` memakai disk privat tiruan.
- **Tes otomatis.** 32 dari 47 tes baru gagal sebelum perbaikan. Setelahnya, semua tes di `tests/Feature` lulus: 108 tes, 458 pemeriksaan.
- **MySQL, beberapa proses bersamaan (TX-01 sampai TX-03).** Dijalankan pada salinan database. Kode lama: klik ganda membuat 2 pesanan, batal ganda mengembalikan stok 105 dari 100, dan ada pesanan lunas dengan bukti ditolak. Kode baru: 1 pesanan, stok 100, dan status selalu konsisten. Tiap kasus diulang 2–4 kali, jadi ini bukan uji beban.
- **Migrasi.** Naik, mundur, dan naik lagi berhasil di salinan database. Jumlah pesanan (41) dan totalnya tidak berubah.
- **Browser (PAY-02, PAY-03, TX-04).** 14 pemeriksaan lulus: unggah, lihat sebagai pemilik dan petugas, akses tanpa izin (401 dan 403), tolak, alasan dan tenggat baru, serta lebar 390 px.
- **Belum dikerjakan.** (1) Lama respons lupa password masih bisa berbeda, karena email dikirim langsung untuk alamat yang terdaftar. (2) Sesi panel di perangkat lain tidak ikut keluar saat password diganti, hanya token API. (3) Pengembalian dana untuk pesanan yang dibatalkan setelah transfer baru berupa catatan di riwayat, menunggu langkah 6. (4) Salinan kode di README aplikasi belum mengikuti perubahan ini.
- **Cara membatalkan.** `php artisan migrate:rollback --step=1` untuk tiap migrasi, lalu kembalikan berkas dari Git.

### 30 Desember 2026 · Konsep logo (bagian awal langkah 4)

- **Dibuat.** Tiga alternatif di [bukti/logo](bukti/logo/), masing-masing simbol dan logo horizontal untuk latar terang dan gelap serta simbol hitam. [perbandingan.html](bukti/logo/perbandingan.html) menampilkan ukuran 16–48 px, navbar penuh dan ringkas, serta tab browser.
- **Rekomendasi A.** Huruf L dan S terbaca, dan bentuknya tetap jelas di 16 px. B paling cepat dikenali sebagai toko, tetapi tas dengan huruf S mirip logo Shopify. C paling elegan sebagai nama, tetapi ikonnya paling lemah di ukuran kecil.
- **Font.** Playfair Display dan Inter, lisensi SIL OFL 1.1. Huruf sudah diubah menjadi bentuk, jadi font tidak perlu dipasang.
- **Belum.** Belum ada logo yang dipasang. Kemiripan dengan merek terdaftar belum diperiksa. Susunan vertikal, PNG, dan favicon dibuat setelah pengguna memilih.

### 30 Desember 2026 · Langkah 1, kecepatan

- **Permintaan.** Pengguna menjawab "iya silahkan" untuk OPcache, port baru, unduhan foto, dan mulai langkah 1.
- **1.1 OPcache.** Sudah aktif sebelum pekerjaan dimulai. `php.ini` tidak diubah.
- **1.2 Aset panel.** `public/hot` yang basi dihapus dan `npm run build` dijalankan. Halaman `/login` memuat aset dari `/build/assets/`.
- **1.3 Satu alamat.** Toko memanggil `/api/v1` dan Vite meneruskannya ke Laravel. Port sekarang: API 8100 (lewat `SERVER_PORT`), toko 5183, aset admin 5184. `max_age` CORS menjadi 7200. Berkas: kedua `vite.config.js`, kedua `.env` dan `.env.example`, `config/cors.php`, `config/shop.php`, dan port di `laravel-larashop/README.md`.
- **1.4–1.6 React.** Baru: `src/lib/useApi.js`, `ErrorState.jsx`, `Skeleton.jsx`. Beranda dimuat per bagian. Katalog, detail, pesanan, detail pesanan, favorit, keranjang, checkout, alamat, dan ulasan punya pesan gagal serta tombol **Coba lagi**. Detail produk diambil satu kali. Pengambilan data dibatasi 20 detik.
- **1.7 Banner.** Hanya banner pertama diunduh saat halaman dibuka. Berikutnya diunduh 2 detik sebelum tampil.
- **1.8 Email verifikasi.** Dikirim lewat antrean dengan `app/Notifications/QueuedVerifyEmail.php`. **Butuh `php artisan queue:work`.**
- **Berbeda dari rencana.** `/storage` tidak diteruskan lewat Vite, karena alamat foto dari API sudah lengkap. Token juga dihapus saat 403, supaya akun nonaktif tidak terjebak di pesan gagal.
- **Diperiksa.** 60 tes Laravel dengan 268 pemeriksaan lulus. Uji Chrome pada salinan database lulus: 13 untuk tamu serta 25 untuk belanja, gangguan jaringan, dan sesi. Mencakup ERR-01, ERR-02, PERF-03, dan PERF-04. Kecepatan ada di [02](02-performa.md).
- **Uji yang sempat gagal.** Satu putaran uji login gagal karena salinan database memakai password yang sudah diubah. Setelah salinan diganti, semuanya lulus.
- **Belum diuji.** Pengiriman email sungguhan lewat antrean, lama pendaftaran sebelum dan sesudah, ponsel sungguhan, dan kecepatan panel admin.
- **Cara membatalkan.** Kembalikan berkas di atas lewat Git. `.env` tidak ada di Git: kembalikan port 8000 dan 5173, hapus `SERVER_PORT`, dan isi `VITE_API_URL` dengan alamat lengkap API.
- **Berikutnya.** Pengguna menyalakan ulang `php artisan serve` agar API pindah ke 8100. Langkah 3 bagian B menunggu langkah 2 selesai.

### 29 Desember 2026 · Revisi rancangan dan data 109 produk

- **Permintaan.** Tulis rancangan secara rinci untuk agen berikutnya, catat setiap pekerjaan, tambahkan sekitar 109 data dummy, dan hapus seluruh data dummy lama.
- **Dibuat.** `08-rencana-eksekusi.md`, `09-data-dummy.md`, `STATUS.md`, `data/produk-109.csv`, dan `alat/ukur-api.mjs`.
- **Diubah.** README, dokumen 01, 02, 05, dan 07, serta `AGENTS.md`.
- **Diperiksa.** CSV berisi 109 baris, tidak ada slug ganda, dan semua slug cocok dengan `Str::slug` Laravel. Isi database dibaca tanpa diubah, dan semuanya data contoh. `ukur-api.mjs` dijalankan sekali pada server uji dengan salinan database dan berfungsi. Semua 98 tautan antardokumen valid.
- **Belum dikerjakan.** Kode aplikasi, penghapusan data, dan pencarian foto.
- **Berikutnya.** Minta jawaban K-02 dan K-03, lalu kerjakan langkah 1.

### 29 Desember 2026 · Audit ulang dan pengukuran

- **Permintaan.** Periksa kekurangan proyek, penyebab lambat, dan kekurangan rancangan.
- **Hasil kecepatan.** Penyebab utama adalah OPcache yang mati, permintaan izin CORS yang menggandakan panggilan, dan server PHP yang melayani satu per satu. Angkanya ada di [02](02-performa.md).
- **Hasil bug.** Temuan F13–F30 ditambahkan ke [01](01-audit.md). F19–F22 dan F24 dibuktikan pada salinan database.
- **Tes.** 58 tes dan 262 pemeriksaan lulus dalam 72 detik.
- **Dibuang.** Satu pengukuran browser untuk halaman login (sekitar 15 detik) tidak dipakai, karena browser uji membebani CPU.
- **Insiden.** Agen tidak sengaja menghentikan dua server uji di port 8011 dan 8012 milik sesi lain yang sedang menguji TIKETING SISTEM. Penyebabnya, kepemilikan dicocokkan dari pola perintah, bukan dari ID proses sendiri. Sesi itu diberi tahu dan mengulang tesnya. Aturan nomor 6 di dokumen 08 dibuat karena kejadian ini.

### 29 Desember 2026 · Audit awal dan konsep

- Dibuat oleh agen sebelumnya: dokumen 01–07 dan gambar di `bukti/`. `STATUS.md` dirujuk, tetapi berkasnya tidak ada.

## Templat entri

```markdown
### [tanggal] · [langkah dan judul singkat]

- **Permintaan.**
- **Dibuat / diubah / dihapus.** Sebutkan berkasnya.
- **Diperiksa.** ID uji, perintah, dan hasilnya.
- **Belum diuji atau gagal.**
- **Cara membatalkan.**
- **Berikutnya.**
```
