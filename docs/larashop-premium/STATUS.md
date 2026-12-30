# Status dan catatan kerja

[Panduan](README.md) · [Rencana eksekusi](08-rencana-eksekusi.md) · [Data dummy](09-data-dummy.md)

**Posisi terakhir (30 Desember 2026):** langkah 1 selesai dan teruji, di-commit ke branch lokal `tahap-1-kecepatan`. Belum di-push. Langkah 2, foto produk, dan konsep logo dikerjakan paralel oleh sesi lain.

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
| 2 | Bug transaksi dan keamanan | Belum mulai |
| 3 | Data dummy 109 produk | Data produk siap di CSV. Foto dan kode belum dibuat. |
| 4 | Logo, navbar, beranda, katalog, detail | Belum mulai |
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
| K-05 | Tiga akun login contoh dipertahankan saat data lama dihapus | Diusulkan | Pertahankan sampai toko online |
| K-06 | Pilihan logo | Menunggu, langkah 4 | Alternatif A di dokumen 03 |
| K-07 | Penyedia pembayaran | Menunggu, langkah 6 | Bandingkan Midtrans dan Xendit dalam mode uji |
| K-08 | Penyedia ongkir | Menunggu, langkah 6 | Bandingkan Biteship dan RajaOngkir |
| K-09 | Aturan retur dan pengembalian dana | Menunggu, langkah 6 | Ditentukan pemilik toko |
| K-10 | Tujuan akhir: portofolio atau toko sungguhan | Menunggu, langkah 7 | Menentukan kedalaman langkah 7 |
| K-11 | Seluruh data dummy lama dihapus dan diganti sekitar 109 data baru | **Disetujui pengguna** | Langkah 3 |
| K-12 | Setiap pekerjaan dicatat | **Disetujui pengguna** | Berlaku sekarang |

## Catatan kerja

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
