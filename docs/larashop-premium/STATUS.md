# Status dan catatan kerja

[Panduan](README.md) · [Rencana eksekusi](08-rencana-eksekusi.md) · [Data dummy](09-data-dummy.md)

**Posisi terakhir (30 Desember 2026):** langkah 1 selesai dan teruji, di-commit ke branch lokal `tahap-1-kecepatan`. Belum di-push. Langkah 2 juga selesai, teruji, sudah dimigrasi di database `larashop`, dan di-commit ke branch yang sama. Logo A dipilih, belum dipasang. Langkah 3 selesai: database asli berisi 75 produk baru dan data contohnya, dan kodenya di-commit ke branch yang sama.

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
| 4 | Logo, navbar, beranda, katalog, detail | Logo A dipilih (K-06), belum dipasang. Sisanya belum mulai. |
| 5 | Keranjang tamu, autentikasi, admin inti | Belum mulai |
| 6 | Varian, pembayaran otomatis, ongkir, retur | Belum mulai |
| 7 | SEO dan persiapan online | Belum mulai |
| 8 | CMS sederhana dan fitur tambahan | Belum mulai |

## Keputusan

| ID | Keputusan | Status | Usulan |
|---|---|---|---|
| K-01 | Urutan langkah 1–8 | Diusulkan. Pengguna meminta rinciannya ditulis. | Seperti dokumen 08 |
| K-02 | Mengaktifkan OPcache di `php.ini` Laragon. Berlaku untuk semua proyek PHP. | **Disetujui pengguna.** Sudah aktif sejak 29 Desember 22:22, bukan oleh agen ini. | Nilai bawaan dipertahankan karena sudah cukup |
| K-03 | Port khusus LaraShop, supaya tidak bentrok dengan TIKETING SISTEM | **Disetujui pengguna, sudah diterapkan** | API 8100, toko 5183, aset admin 5184 |
| K-04 | Sumber dan izin mengunduh 121 foto | **Disetujui pengguna**, 30 Desember 2026 | Unsplash, Pexels, atau Wikimedia Commons |
| K-05 | Tiga akun login contoh dipertahankan saat data lama dihapus | Diterapkan di `demo:refresh` | Pertahankan sampai toko online |
| K-06 | Pilihan logo | **A, disetujui pengguna** pada 30 Desember 2026. Dipasang di langkah 4 | Lihat [perbandingan](bukti/logo/perbandingan.png) |
| K-07 | Penyedia pembayaran | Menunggu, langkah 6 | Bandingkan Midtrans dan Xendit dalam mode uji |
| K-08 | Penyedia ongkir | Menunggu, langkah 6 | Bandingkan Biteship dan RajaOngkir |
| K-09 | Aturan retur dan pengembalian dana | Menunggu, langkah 6 | Ditentukan pemilik toko |
| K-10 | Tujuan akhir: portofolio atau toko sungguhan | Menunggu, langkah 7 | Menentukan kedalaman langkah 7 |
| K-11 | Seluruh data dummy lama dihapus dan diganti data baru | **Disetujui pengguna.** Jumlahnya diubah dari 109 menjadi 75 produk pada 30 Desember 2026 | Langkah 3 |
| K-12 | Setiap pekerjaan dicatat | **Disetujui pengguna** | Berlaku sekarang |
| K-13 | Tenggat baru setelah bukti transfer ditolak | **Menunggu konfirmasi.** Sementara sama dengan tenggat awal, 24 jam sejak ditolak | Pertahankan |
| K-14 | Sumber foto tambahan (Pexels) | **Tidak diperlukan lagi**, karena 75 foto produk sudah lengkap dari Wikimedia Commons | — |

## Catatan kerja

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
