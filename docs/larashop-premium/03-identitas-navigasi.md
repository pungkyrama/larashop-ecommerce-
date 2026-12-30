# 03 · Logo, bahasa visual dan navbar

[Panduan](README.md) · [Toko](04-toko.md) · [Pengelolaan tampilan](05-admin.md) · [Uji ID, NAV dan A11Y](07-pengujian.md)

## 01 · Identitas LaraShop

Nama selalu ditulis **LaraShop**. Toko menjual pakaian, elektronik, buku, perlengkapan olahraga, rumah tangga dan suku cadang. Simbol harus tetap cocok untuk seluruh kategori. Arahan awal adalah monogram huruf L dan S dengan petunjuk bentuk tas melalui ruang kosong. Tampilkan bentuk jelas sebelum menambahkan aksen emas. Gunakan latar datar saat menilai keterbacaan.

### Tiga arah untuk dibandingkan

| Alternatif | Bentuk | Uji pembeda |
|---|---|---|
| A · LS berjalin | Batang L menjadi sisi kiri. Lengkung S melintas satu kali di atas kaki L. Lengkung atas memberi kesan pegangan tas. | Pilihan awal yang disarankan. Periksa agar kedua huruf terpisah pada 24 px dan tidak menyerupai angka. |
| B · Tas dalam ruang kosong | Dua bentuk padat membingkai rongga berbentuk tas. Huruf S muncul di ruang kosong, kaki L menjadi dasar. | Periksa apakah masih terbaca dalam satu warna dan pada tab peramban. |
| C · Nama sebagai fokus | Huruf serif pada nama penuh dengan terminal L dan S serasi. Gunakan pasangan kedua huruf itu sebagai ikon sederhana. | Bandingkan keterbacaan nama pada navbar kecil dan keserasian dengan invoice. |

**Hasil tahap desain** berupa tiga alternatif visual berdampingan dalam ukuran yang sama, latar terang/gelap, tampilan 16, 24, 32 dan 48 px serta contoh di navbar penuh dan ringkas. Jelaskan alasan rekomendasi. Tidak ada logo final dalam paket dokumen ini. Jika pemilik belum memilih, bedakan konsep kerja dan aset final. Jangan menimpa logo aktif hanya karena satu konsep direkomendasikan.

### Paket aset yang dituju

| Bentuk | Penggunaan | Pemeriksaan |
|---|---|---|
| Logo horizontal ikon + nama | Header penuh, footer, email | Lebar fleksibel, tinggi visual sekitar 32–40 px, nama utuh |
| LS ringkas | Header saat gulir, sidebar admin tertutup | Tetap terpusat, tinggi 24–32 px, tanpa huruf tipis menghilang |
| Susunan vertikal | Masuk, daftar dan layar konfirmasi | Proporsi 1:1 atau 4:5, ruang kosong setidaknya ¼ tinggi simbol |
| Monokrom positif dan negatif | Invoice, dokumen dan stempel satu warna | Terbaca tanpa gradasi, transparansi atau efek cahaya |
| Favicon dan ikon aplikasi | Tab browser, pintasan, persiapan PWA | SVG sederhana, PNG 16/32/48 serta 192/512 bila diperlukan. PWA sendiri belum ditugaskan. |
| Gerak opsional | Pergantian logo dan pemuatan singkat | Bentuk akhir tersedia segera ketika gerak dikurangi. Jangan menahan konten untuk intro. |

Sertakan master vektor asli bila tersedia, SVG bersih dengan `viewBox`, PNG transparan untuk penggunaan raster dan daftar warna. Catat sumber dan izin penggunaan font serta aset. Pisahkan aset resmi tepercaya dari unggahan admin. Untuk unggahan logo baru, gunakan format gambar yang divalidasi. Jangan merender markup SVG unggahan langsung sebagai HTML.

## 02 · Pedoman komponen

| Peran | Nilai awal | Pemakaian |
|---|---|---|
| Anggur | `#8C2F48` | Tombol utama, tautan, status terpilih |
| Anggur tua | `#2A1418` | Hero, navbar, footer, sidebar panel |
| Emas lembut | `#EFBF82` | Tombol utama dan detail di atas bidang gelap. Hindari sebagai teks di atas latar terang. |
| Ivory | `#FAF1EA` | Latar foto produk dan bidang lembut |
| Cokelat tinta | `#2E181C` | Judul, harga dan isi utama pada latar terang |
| Putih | `#FFFFFF` | Latar halaman, kartu dan permukaan admin |
| Warna status | Tentukan turunan aksesibel untuk sukses, peringatan, informasi dan kesalahan | Selalu sertakan kata atau ikon. Pisahkan status dari warna promosi. |

- **Tipografi.** Plus Jakarta Sans tebal untuk judul, Inter untuk navigasi, harga, isi dan form. Keduanya disimpan di toko sendiri. Logo tetap memakai bentuk huruf aslinya. Hindari teks penting di dalam gambar.
- **Riwayat.** Warna awal hijau zamrud dan judul Playfair Display diganti atas permintaan pengguna pada 30 Desember 2026 (keputusan K-15 di [STATUS](STATUS.md)).
- **Skala usulan.** Judul utama 48–64 px desktop dan 28–36 px mobile. Judul bagian 28–36 / 22–26. Isi 16 px dengan jarak baris sekitar 1,5. Label 13–14 px. Nama produk 14–16 px. Harga memiliki tinggi angka stabil dan mudah dipindai. Uji judul panjang serta rupiah jutaan.
- **Tata letak.** Gunakan satuan jarak 4, 8, 12, 16, 24, 32 dan 48 px. Konten desktop maksimal sekitar 1.280 px, tepi 32 px desktop dan 16 px mobile. Grid daftar produk 2 kolom ponsel, 3 tablet, 4 desktop jika lebar mencukupi. Kurangi kolom bila teks/tombol tidak muat. Foto netral, rasio konsisten, produk tidak terpotong. Gunakan foto editorial hanya untuk kampanye.
- **Bentuk.** Radius 8–16 px untuk kartu, kontrol dan panel. Navbar mengacu ukuran khusus di bawah. Batasi bayangan pada elemen mengambang. Sediakan ruang putih, hindari bersamaan banyak badge atau animasi.
- **Komponen bersama.** Inventarisasi `react-larashop/src/index.css`, `components/`, `laravel-larashop/resources/css/app.css` dan `resources/views/components/`. Selaraskan nama warna, ukuran, tombol, input, badge status, dialog, drawer, pemberitahuan, skeleton, keadaan kosong, salah dan pemuatan. React dan Blade tetap menggunakan cara komponen masing-masing.
- **Interaksi.** 180–300 ms untuk perubahan kecil memakai opacity/transform. Pembesaran foto cukup sekitar 1,03×. Dukung keyboard, klik dan sentuhan. Kontrol utama berukuran efektif sekitar 44 × 44 px. Teks normal ditargetkan memiliki rasio kontras minimal 4,5:1, teks besar dan batas kontrol penting 3:1. Sediakan fokus terlihat. Uji pembesaran 200% dan gerak dikurangi.
- **Bahasa.** Bahasa Indonesia konsisten. Gunakan “Masuk”, “Daftar”, “Favorit”, “Tambah ke keranjang”, “Beli sekarang” dan “Lanjut ke checkout”. Gunakan format rupiah tanpa desimal dan tanggal lokal. Jelaskan kesalahan di dekat tindakan yang terkait.

## 03 · Navbar sebelum login dengan perilaku KOSMIKPOD

### Rujukan yang telah diperiksa

Akar rujukan lokal `D:\CODING\PROJECT (FK)\KOSMIKPOD\frontend-react\src`. Telusuri `pages/LandingPage.tsx`, `components/OrbitNavbar.tsx`, `components/navigation/MobileMenu.tsx`, `categories.ts` dan `CategoryPreviewTile.tsx` di folder navigasi serta `index.css`. Gunakan sebagai referensi baca saja. Spesifikasi berikut cukup untuk memulai bila folder tidak tersedia. Jangan mengimpor file antarrepositori.

KOSMIKPOD memakai TypeScript, `react-router-dom` dan autentikasinya sendiri. LaraShop memakai JSX, paket `react-router` serta `useAuth`, `useCart` dan `useToast` lokal. Adaptasi di `react-larashop/src/components/Navbar.jsx` dan `Layout.jsx`. Pertahankan jalur aplikasi, integrasikan data dari API. Pisahkan komponen menu desktop, accordion mobile, pencarian dan panel keranjang jika diperlukan.

### Perilaku referensi yang menjadi acuan

| Keadaan | Geometri dan transisi dari KOSMIKPOD | Penerapan di LaraShop |
|---|---|---|
| Di atas halaman | Bingkai tetap terpusat, jarak tepi 16 px atau 20 px mulai 768 px. Lebar maksimum 60 rem, radius 20 px. Tinggi minimum 72 px mobile atau 80 px desktop. | Hijau tua sekitar 84% opak, blur 14 px saat didukung, garis terang tipis dan bayangan lembut. Cadangan warna solid bila blur berat atau kurang terbaca. |
| Setelah gulir | `scrollY > 36` piksel saat menu tertutup. Lebar maksimum 52 rem, radius 36 px, tinggi minimum 60 px. Logo penuh bersilang pudar ke simbol dengan skala 0,8. | Monogram LS di pusat yang sama. Kepekatan latar sekitar 92%. Saat kembali ke ≤ 36 px pulihkan logo penuh. |
| Menu terbuka | Lebar maksimum `min(77.5rem, 100vw - 2.5rem)`, tinggi maksimum `100dvh - 2.5rem`. Latar solid, lapisan redup sekitar 36% dengan blur 3 px. | Tampilkan logo penuh meskipun sedang jauh di bawah halaman. Dua garis menu berubah menjadi X. Konten menu bisa digulir di layar pendek. |
| Peralihan | Bentuk sekitar 400–500 ms, logo 350 ms, panel 450 ms. Kurva `cubic-bezier(0.625, 0.05, 0, 1)`. Referensi menuntaskan status tutup sekitar 650 ms. | Durasi acuan dapat dipersingkat berdasarkan profiling. Segera tanggapi input. Batalkan transisi/timer lama saat dibuka kembali. |
| Tombol kapsul | Gelombang huruf berselang sekitar 20 ms dan bergerak 380 ms. | Gunakan “Daftar” dengan satu label aksesibel. Jangan memecah label bagi pembaca layar. Utamakan makna tindakan yang tetap. |

Ini ukuran awal untuk mencocokkan karakter referensi. Sesuaikan jarak dan tombol di lebar yang padat. Pasang ruang untuk header sehingga nama, pencarian, pesan verifikasi, isi awal dan tujuan tautan tidak tertutup. Saat gulir, ukuran berubah tanpa memindahkan blok isi halaman atau membuat navigasi naik turun sendiri.

### Isi per perangkat dan peran

| Kondisi | Kiri | Tengah | Kanan |
|---|---|---|---|
| Tamu desktop | Ikon dua garis + Menu | LS dan LaraShop | Cari, Favorit, Keranjang, Masuk, Daftar berbentuk kapsul |
| Tamu ringkas | Menu | LS | Cari, Keranjang, Masuk. Pindahkan aksi sekunder ke menu jika ruang sempit. |
| Pengguna masuk | Menu | Logo sesuai posisi | Cari, Favorit, Keranjang dengan jumlah barang, Notifikasi bila tersedia, avatar |
| Ponsel | Menu | Logo penuh bila muat, LS ketika ringkas | Cari dan Keranjang. Masuk dan Daftar berada pada bagian pertama panel. |

Susun tiga area dengan bagian samping seimbang. Saat saling bertabrakan, pindahkan tautan sekunder terlebih dahulu. Jangan mengecilkan area sentuh atau mendorong logo keluar pusat. Tombol logo kembali ke `/`. Ikon pencarian membuka panel yang langsung memfokuskan input. Favorit tamu dan keranjang sementara mengikuti [kontrak 06](06-transaksi.md). Sampai dukungan tamu siap, gunakan alur login lama yang menjelaskan tujuannya.

Setelah login, dropdown avatar mempertahankan Profil, Alamat, Pesanan, Favorit dan Keluar. Tambahkan Voucher, Membership dan Pengaturan sesuai ketersediaan. Pintasan panel hanya untuk admin/staff yang memenuhi syarat dan sesi web tetap diperiksa. Jangan menambahkan tautan admin bagi semua pengunjung.

### Mega menu desktop

1. Klik Menu, Enter atau spasi membuka panel. Bagian kiri berisi kategori vertikal dan penanda aktif bergerak. Tampilkan hanya kategori aktif yang memiliki produk, urutan mengikuti admin. Gunakan label dan slug API. Kelompokkan otomotif motor/mobil dalam navigasi bila pemetaan sudah tersedia.
2. Area tengah berisi tautan anak atau koleksi dalam dua kolom, termasuk “Lihat semua” menuju filter yang tepat. Jika belum ada subkategori, tampilkan tautan kategori, produk pilihan atau filter yang benar-benar didukung. Jangan mengarang jenis produk yang kosong.
3. Area kanan menampilkan gambar, judul, harga bila berupa produk dan tautan nyata. Pilihan berubah melalui hover, fokus, tombol panah atau sentuhan. Hindari mengunduh semua foto besar saat awal. Respons lama tidak boleh menggantikan kategori yang baru dipilih.
4. Tautan tambahan berupa Promo, Terlaris, Bantuan, Lacak pesanan jika tujuan tersedia. Hindari label “Terlaris” jika menggunakan `sort=popular` karena saat ini pengurutan didasarkan pada jumlah ulasan.
5. Referensi tiga kolom memakai lebar 17,5 rem, ruang fleksibel dan 21 rem. Pada tablet, gunakan dua kolom, sembunyikan preview atau beralih ke accordion lebih awal saat ruang tidak cukup. Jaga semua tujuan dapat diakses.

### Ponsel dan aksesibilitas

- Sediakan accordion satu kelompok terbuka, tombol Masuk dan Daftar di bagian awal saat tamu, serta kampanye aktif di akhir. Menu bawah ponsel berisi Beranda, Kategori, Favorit, Keranjang dan Akun. Sembunyikan menu bawah saat modal, checkout atau bilah beli perlu ruang. Jaga area aman dan keyboard virtual.
- Gunakan tombol bernama, `aria-expanded`, `aria-controls`, panel tertutup noninteraktif dan tidak masuk urutan Tab. Untuk pola tab vertikal, hubungkan tab dengan panel, dukung panah atas/bawah dan fokus terlihat. Enter memilih tautan. Tawarkan padanan sentuh untuk seluruh aksi hover.
- Tutup dengan X, Escape, klik area luar dan navigasi berhasil. Pulihkan fokus ke pemicu kecuali pindah rute. Saat lapisan bersifat modal, tahan fokus di dalamnya dan pulihkan gulir saat tutup. Hanya satu lapisan dominan di antara menu, pencarian, akun dan keranjang.
- Periksa menu yang dibuka ulang sebelum animasi selesai, perubahan orientasi, navigasi kembali, kategori kosong serta koneksi putus. Bersihkan timer dan listener. Gerak yang dikurangi menonaktifkan gelombang huruf, pergeseran dan penundaan dekoratif.

**Bukti selesai** berupa gambar desktop atas, setelah gulir dan menu terbuka, versi 320 dan 390 px, rekaman alur keyboard, keadaan login/logout, perbandingan performa dan hasil NAV/ID/A11Y. Simpan keterangan jika hanya sebagian tahap yang ditugaskan.
