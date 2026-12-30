# 05 · Panel admin, operasi dan pengelolaan tampilan

[Panduan](README.md) · [Peta aplikasi](01-audit.md) · [Data dan transaksi](06-transaksi.md) · [Uji ADM dan CMS](07-pengujian.md)

## 06 · Pertahankan panel yang sudah bekerja

Panel berada di **Laravel Blade**. Buka origin backend pada jalur `/` untuk tombol Panel Admin, `/login` untuk sesi web, atau `/admin/dashboard`. Login toko di origin React adalah alur berbeda. Permintaan `/admin` tanpa `/dashboard` belum didefinisikan sebagai halaman utama panel pada revisi audit. Bila diperlukan, tambahkan pengalihan terproteksi dengan rute bernama agar pintu masuk mudah ditemukan.

| Lapisan | Titik masuk pada laravel-larashop |
|---|---|
| Rute dan batas akses | `routes/web.php`, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`, `app/Policies/`, `app/Http/Middleware/` |
| Masuk dan profil | `app/Http/Controllers/Auth/`, `resources/views/auth/`, `app/Http/Controllers/Admin/ProfileController.php` |
| Tata letak dan komponen | `resources/views/components/layouts/admin.blade.php`, `resources/views/components/`, `resources/css/app.css`, `resources/js/app.js` |
| Dashboard | `app/Http/Controllers/Admin/DashboardController.php` dan `resources/views/admin/dashboard.blade.php` |
| Operasi | `app/Http/Controllers/Admin/`, `app/Http/Requests/Admin/`, `resources/views/admin/`, `app/Services/OrderService.php` |
| Tes | `tests/Feature/Admin/`, khususnya DashboardTest, OrderTest, ProductTest, ProfileTest, MasterDataTest, UserTest dan ReviewTest |

### Akses dan identitas

Sesi panel membutuhkan login, verifikasi email, akun aktif dan peran admin atau staff. Login web menolak pelanggan. Registrasi web membuat staff nonaktif, sedangkan API membuat pelanggan. Tautan “Panel admin” pada akun React boleh mengarah ke origin backend tepercaya bila peran sesuai. Saat sesi web belum ada, biarkan Laravel meminta login web. Jangan mengirim bearer token melalui URL atau menganggap login API telah membuat sesi web.

| Kemampuan saat audit | Admin | Staff | Pelanggan dan tamu |
|---|---|---|---|
| Dashboard dan profil sendiri | Ya | Ya | Tidak |
| Buat/edit produk, kategori, merek, tag, kurir | Ya | Ya | Tidak |
| Hapus produk | Ya | Tidak | Tidak |
| Proses pesanan, cek transfer, input resi dan moderasi ulasan | Ya | Ya | Tidak |
| Kupon dan banner | Ya | Tidak | Tidak |
| Kelola pengguna | Ya, tidak boleh hapus diri sendiri | Tidak | Tidak |

Periksa akses pada setiap rute dan operasi server. Tampilan menu mengikuti izin. Untuk kemampuan baru seperti publikasi CMS, refund, ekspor data pelanggan dan izin peran, gunakan akses admin saja sebagai rancangan awal sampai ada keputusan berbeda. Jangan memperluas hak staff secara tersirat. Akun pelanggan tetap memiliki akses API atas data miliknya.

### Bentuk dashboard

- Sidebar desktop sekitar 248–264 px dengan mode ikon sekitar 72 px. Logo LS, nama panel dan tombol Buka Toko. Ponsel memakai panel geser, penutup, Escape dan pemulihan fokus. Pertahankan judul halaman dan penanda menu aktif saat sidebar ringkas.
- Header berisi judul, pencarian lintas modul sesuai izin, notifikasi yang benar-benar didukung dan akun. Sambungkan menu profil serta logout yang sudah berfungsi. Tema admin terang mengutamakan kontras angka. Tema gelap opsional sesudah kondisi terang lulus uji.
- Baris pertama berisi rentang tanggal, waktu pembaruan, pendapatan, pesanan, pelanggan dan stok. Bedakan penjumlahan periode dan jumlah saat ini. Klik kartu membawa pengguna ke daftar dengan filter yang sesuai.
- Baris kedua berisi grafik penjualan dan distribusi status. Tampilkan nilai saat hover/fokus, pilihan periode dan tabel alternatif yang bisa dibaca tanpa grafik. Grafik yang sudah ada memakai tujuh hari.
- Baris selanjutnya mendahulukan bukti pembayaran menunggu pemeriksaan, pesanan yang perlu dikirim, retur terbuka dan stok menipis. Sertakan pesanan terbaru dan barang terlaris. Jangan menggunakan angka contoh sebagai data operasional.

### Definisi dan rekonsiliasi

| Angka | Kondisi lama | Rumus usulan yang perlu diuji |
|---|---|---|
| Pendapatan | Penjumlahan `total` untuk paid, processing, shipped dan completed. Tren memakai `created_at`. | Bedakan nilai pesanan, uang diterima menurut waktu pembayaran dan refund berhasil menurut waktu refund. Jelaskan apakah ongkir termasuk. Jangan menampilkan laba tanpa biaya modal. |
| Pesanan | Jumlah seluruh pesanan dan jumlah pending. | Tanggal dibuat dalam periode, kelompok status terkini. Pisahkan belum ada bukti, menunggu pemeriksaan dan ditolak. Jumlah kelompok harus sama dengan total daftar yang setara. |
| Produk terlaris | Jumlah item berdasarkan nama tanpa pembatas status. | Kelompokkan dengan identitas produk/SKU dan jumlah unit dari pesanan dibayar yang tidak batal. Kurangi unit yang benar-benar diretur untuk tampilan bersih. Bedakan produk bernama sama. |
| Pelanggan | Total pengguna role customer. | Pisahkan pelanggan terdaftar, pendaftar baru dan pembeli unik. Hindari hitung ganda pelanggan dengan beberapa order. |
| Stok | Produk dengan stok ≤ konfigurasi ambang, nilai baku 5. | Pisahkan habis (0) dan menipis (1 sampai ambang) per SKU aktif. Tentukan apakah kartu menampilkan jumlah SKU atau produk. |

Gunakan zona waktu toko yang dikonfigurasi. Rentang tanggal mencakup awal hari pertama hingga sebelum awal hari sesudah hari terakhir. Tampilkan satuan, tanggal dan aturan pada laporan. Uji data kosong, produk terhapus, status berubah, pembatalan dan refund parsial.

## 07 · Isi tiap modul dan pembagian pengerjaan

**Prioritas berlaku.** Langkah 5 hanya mengerjakan produk, stok, pesanan, dan antrean pembayaran. Varian, ongkir, dan retur masuk langkah 6. Modul lain masuk langkah 8 bila dibutuhkan. Kecocokan kendaraan ditunda. Lihat [08](08-rencana-eksekusi.md).

**Ada** berarti rute atau kemampuan dasar sudah terlihat. **Perluasan** menggunakan fondasi yang ada. **Baru** membutuhkan data, izin dan alur tersendiri. Penamaan menu berikut merupakan usulan. Tambahkan tujuan navigasi ketika jalur berfungsi.

| Kelompok | Modul dan keadaan | Isi minimum untuk dapat digunakan |
|---|---|---|
| 07A | Katalog · Ada dan perluasan | Cari nama atau SKU, filter kategori dan stok, status aktif, unggulan, galeri dan tag. Tambah subkategori, spesifikasi, varian dan validasi kombinasi. Beri pratinjau etalase sebelum publikasi. |
| 07A | Inventaris · Baru di atas stok produk | SKU, stok tersedia, ambang, jumlah terjual, daftar habis/menipis, koreksi dengan alasan, aktor dan sisa setelah transaksi. Batasi perubahan bersamaan. |
| 07A | Kecocokan kendaraan · Baru | Merek kendaraan, model, tahun awal/akhir, tipe mesin, nomor part, sumber verifikasi dan daftar SKU. Tampilkan konflik serta entri yang belum diverifikasi. |
| 07B | Pesanan · Ada dan perluasan | Tab status, pencarian invoice/pelanggan, filter tanggal, rincian alamat pengiriman tersimpan, barang/varian, kupon, ongkir, total, riwayat dan tindakan sah berikutnya. |
| 07B | Pembayaran · Ada dalam pesanan, antrean khusus baru | Filter bukti menunggu, tautan privat, waktu unggah, jumlah, petugas, verifikasi, alasan penolakan, status penyedia, upaya bayar dan rekonsiliasi. |
| 07B | Pengiriman · Ada dan perluasan | Master kurir, layanan, layanan aktif, biaya tetap, estimasi, nomor resi dan waktu kirim. Tambah tarif berdasarkan tujuan, kejadian kurir dan kesalahan sinkronisasi saat siap. |
| 07B | Retur dan refund · Baru | Nomor kasus, produk, jumlah, alasan, lampiran privat, keputusan, barang diterima, pemeriksaan, nominal yang dapat dikembalikan, referensi pembayaran dan riwayat. |
| 07C | Pelanggan · Perluasan pengguna | Daftar terfilter role customer, histori belanja, aktivitas layanan dan status. Pisahkan operasi layanan dari pemberian hak admin. Batasi informasi pribadi sesuai kebutuhan. |
| 07C | Pemasaran · Ada dan perluasan | Kupon nominal/persen, minimum, batas, periode, kuota dan banner. Tambah jadwal kampanye, flash sale, stok promo serta validasi konflik aturan. |
| 07C | Ulasan · Ada dan perluasan | Filter produk/status, sembunyikan atau tampilkan, alasan moderasi, balasan, media dan dampak pada rating. Pertahankan ketentuan pembeli terverifikasi. |
| 07C | Bantuan · Baru | Tiket terkait order, riwayat, status, penerima tugas, tanggapan dan waktu penyelesaian. Chat/WhatsApp mengikuti kanal yang benar-benar tersedia. |
| 07D | Laporan · Perluasan dashboard | Periode, status, produk, merek, metode bayar dan kurir. Ekspor CSV lebih dahulu bila cukup. Excel/PDF mengikuti kebutuhan dan izin dependensi. Hasil sama dengan daftar terfilter. |
| 07D | Notifikasi · Baru untuk panel | Pesanan baru, bukti masuk, stok rendah, integrasi gagal, status baca dan tautan yang memeriksa izin. Email invoice dan status yang sudah ada dipertahankan. |
| 07D | Pengguna dan peran · Ada dan perluasan | Admin, staff, pelanggan, aktivasi dan profil. Cegah penghapusan diri sendiri. Cegah hilangnya admin aktif terakhir dan hilangnya riwayat transaksi. |
| 07D | Pengaturan dan log · Baru | Identitas, kanal bantuan, asal kirim, instruksi bayar, konfigurasi nonrahasia, histori aktor, perubahan, waktu, referensi objek dan hasil. Rahasia layanan tidak dirender di halaman. |
| 08 | Pengelolaan tampilan · Baru di atas banner | Tata letak, navigasi, koleksi, merek, footer dan SEO dengan draf, pratinjau, publikasi dan pemulihan. |

Kerjakan 07 per bagian yang dapat diuji. Untuk kemampuan purnajual, buat aturan dan penyimpanan [06](06-transaksi.md) sebelum menyediakan tombol. Bagian 07C dan 07D yang belum dibutuhkan dapat menyusul tanpa menahan pengerjaan beranda.

### Aturan tabel dan formulir

- Pertahankan filter pada URL, paginasi, pengurutan stabil, tautan kembali dan konfirmasi tindakan yang berdampak. Pada ponsel tampilkan kolom utama dan akses detail. Jangan memaksa tabel melebarkan seluruh halaman.
- Aksi massal menampilkan jumlah dan cakupan pilihan. Bedakan halaman ini dan seluruh hasil. Cek izin per objek, tampilkan keberhasilan parsial dan baris yang perlu diperbaiki. Gunakan aktivasi/arsip untuk konten yang terhubung riwayat.
- Gambar produk saat ini menerima thumbnail dan sampai 5 berkas galeri per permintaan, masing-masing maksimal 2.048 KiB. Banner maksimal 4.096 KiB. Selaraskan batas UI dan server. Tambahkan teks alternatif, urutan, tombol naik/turun selain drag-and-drop, pratinjau potongan desktop/ponsel dan penanganan unggah gagal.
- Bedakan simpan draf, publikasikan dan hapus. Jika data diubah petugas lain, beri kesempatan memuat ulang setelah menunjukkan perbedaan. Jangan menimpa perubahan tanpa pemberitahuan.
- Untuk ekspor, periksa izin saat pembuatan dan pengambilan. Batasi kolom pada tujuan laporan, hindari formula yang berasal dari masukan pengguna dan catat siapa yang mengunduh. Pekerjaan lama dapat diproses melalui antrean.

## 08 · Pengelolaan tampilan tanpa mengubah kode

**Lingkup awal lebih kecil.** Langkah 8 cukup mengelola banner, jadwal tayang, urutan kategori, dan teks footer. Draf, versi, pratinjau privat, dan pemulihan di bawah ini ditunda.

| Bagian | Data yang dikelola | Aturan publikasi |
|---|---|---|
| Merek | Logo horizontal, ikon, versi negatif, favicon dan teks alternatif | Periksa keterbacaan, ukuran, tipe dan cadangan. Sediakan tampilan terang serta gelap. |
| Navbar dan mega menu | Label, urutan, kategori aktif, koleksi anak, tujuan, produk dan foto preview | Pilih tujuan internal yang didukung atau tautan layanan resmi yang diizinkan. Hindari kategori melingkar dan objek nonaktif. |
| Kampanye | Judul, keterangan, media desktop/ponsel, CTA, periode, prioritas, kupon dan produk | Periksa tujuan, syarat, waktu, kontras dan konflik jadwal. Jangan mengiklankan diskon yang tidak dapat diterapkan. |
| Susunan beranda | Blok yang tersedia, urutan, visibilitas, koleksi, batas item | Pilih tipe yang dapat dirender. Batasi media berat. Selalu sediakan jalur ke katalog meski koleksi kosong. |
| Footer, bantuan dan SEO | Kontak, kebijakan, tautan resmi, judul, deskripsi, gambar berbagi | Tampilkan hanya informasi yang disetujui. Cek HTML awal saat berbagi tautan bila pratinjau sosial penting. |

**Kontrak rancangan.** Simpan versi draf dan versi terbit secara terpisah. Tautkan pilihan produk/kategori dengan ID yang stabil. Gunakan komponen dan bidang yang telah ditentukan. Simpan referensi aset, urutan, pembuat, penerbit, waktu dan revisi. Hindari kolom yang mengeksekusi kode bebas. Usulan akses publik GET `/api/v1/storefront` hanya mengirim konfigurasi terbit, versi dan referensi ringan. Endpoint ini belum ada. Pertahankan GET `/banners` dan `/categories` serta fallback bila konfigurasi belum tersedia.

**Siklus kerja**

1. Admin menduplikasi versi aktif menjadi draf. Perubahan draf tidak mengubah toko publik.
2. Validasi konfigurasi, aset, tautan dan jadwal. Tunjukkan masalah spesifik per bagian.
3. Pratinjau privat pada 390 dan 1366 piksel menggunakan komponen toko yang sama. Cegah respons draf masuk cache publik. Periksa pengunjung tanpa sesi tidak dapat membukanya.
4. Terbitkan secara atomik. Periksa nomor versi agar dua penerbit tidak saling menimpa. Segarkan cache dan catat peristiwa.
5. Buka toko pada sesi terpisah. Verifikasi urutan, CTA dan isi. Simulasikan aset hilang atau kampanye kedaluwarsa.
6. Pulihkan dengan menerbitkan kembali versi valid sebelumnya. Periksa aset lama tetap tersedia untuk versi yang dapat dipulihkan. Pemulihan tampilan tidak mengubah stok, pesanan atau pembayaran.

**Bukti selesai** meliputi perbandingan peran admin/staff/pelanggan, dashboard dengan angka terverifikasi, alur draf hingga terbit dan pemulihan, serta hasil uji tiap modul yang dinyatakan selesai.
