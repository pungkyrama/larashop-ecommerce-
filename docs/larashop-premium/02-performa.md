# 02 · Performa dari pengukuran sampai verifikasi

[Panduan](README.md) · [Temuan F01–F04 dan F10](01-audit.md) · [Uji PERF dan ERR](07-pengujian.md)

**Pertanyaan yang harus dijawab 00A** — kapan pengguna melihat produk dan bisa mengambil tindakan, apa yang paling menghambat pada jalur tersebut, dan seberapa konsisten hambatan itu terjadi? Sampai pengukuran dilakukan, angka sasaran di bawah tetap berstatus target.

## Hasil pengukuran 29 Desember 2026

Pengukuran awal ini menggantikan kewajiban menyelesaikan 00A sebelum memperbaiki. Lanjutkan ke [langkah 1](08-rencana-eksekusi.md), lalu ukur ulang.

| Skenario | Tanpa OPcache (sekarang) | Dengan OPcache | Kondisi |
|---|---:|---:|---|
| `/up`, halaman kosong | 213 ms | 24 ms | MySQL, median 30 kali |
| `GET /products?per_page=12` | 280 ms | 48 ms | MySQL, median 30 kali |
| Data beranda tamu, 4 permintaan | 1.138 ms | 167 ms | MySQL, median 15 kali |
| Data beranda login, dengan permintaan izin CORS | 6.561 ms | 782 ms | Salinan SQLite, median 8 kali, bergantian |
| Data beranda login, tanpa permintaan izin CORS | 2.850 ms | 201 ms | Salinan SQLite, median 8 kali, bergantian |

- **Mesin.** Intel i7-7600U 2 core, RAM 16 GB, Windows 11, PHP 8.4.24, server bawaan PHP. Dua baris terakhir diukur saat laptop memakai baterai dan sesi lain berjalan. Bandingkan antarkolom saja.
- **JavaScript.** 382 kB mentah, 117 kB setelah gzip. Sudah di bawah anggaran 200 kB.
- **Banner.** Empat gambar picsum.photos berjumlah 580 KB, masing-masing 1,1–1,4 detik.
- **Browser.** Dengan OPcache, produk pertama di beranda tamu tampil dalam 1,7–2,7 detik dan LCP 2,9–4,7 detik. Hanya 3 kali percobaan di Chrome tanpa layar, jadi anggap sebagai gambaran kasar.
- **Belum diukur.** Panel admin, ponsel sungguhan, dan server produksi.

Ulangi dengan [alat/ukur-api.mjs](alat/ukur-api.mjs):

```powershell
node docs/larashop-premium/alat/ukur-api.mjs http://127.0.0.1:<port LaraShop> 30
```

### Sesudah langkah 1, 30 Desember 2026

Waktu sampai produk pertama tampil di Chrome. Kode lama tanpa OPcache dan kode baru dengan OPcache dibuka bergantian, 5 putaran, build produksi, salinan SQLite, laptop memakai listrik.

| Halaman | Sebelum | Sesudah | Permintaan API |
|---|---:|---:|---|
| Beranda tamu | 1.893 ms (1.793–2.016) | 698 ms (658–789) | 4 → 4 |
| Beranda login | 3.043 ms (2.875–3.183) | 698 ms (678–762) | 6 + 6 `OPTIONS` → 6 |
| Detail produk login | 1.457 ms (1.431–1.542) | 626 ms (564–747) | 5 + 4 `OPTIONS` → 4 |

Dengan MySQL asli dan OPcache, data beranda tamu 176 ms (p95 205 ms, 7 kali) dan katalog 12 produk 62 ms (p95 88 ms, 20 kali). Keduanya memenuhi sasaran langkah 1.9. Sasaran beranda login belum diukur ulang pada MySQL. JavaScript menjadi 387 kB mentah, 120 kB setelah gzip.

## 00A · Ukur sebelum mengubah

Bagian ini tetap berguna sebagai panduan metode, terutama untuk panel admin dan ponsel.

### A. Pastikan lingkungan benar

1. Catat revisi, perubahan lokal, OS, CPU, memori, peramban dan versinya, versi Node, PHP, basis data serta alat ukur yang benar-benar digunakan. Catat zona waktu, metode penyajian aset dan konfigurasi kompresi. Simpan nama variabel konfigurasi saja jika nilainya sensitif.
2. Periksa `react-larashop/vite.config.js` dan `src/lib/api.js`. Nomor 5173 merupakan port pengembangan baku dengan `strictPort`. Periksa presisi host, port, skema dan akhiran `/api/v1` pada `VITE_API_URL` sebelum membangun. URL Vite ditanam ketika build dibuat. Periksa `APP_URL`, `FRONTEND_URL` dan URL media yang dikembalikan Laravel.
3. Buktikan identitas aplikasi melalui judul dan isi katalog LaraShop dan respons JSON GET `/api/v1/categories` serta `/api/v1/products?per_page=1`. Periksa satu `thumbnail_url` menghasilkan gambar. Halaman HTML dengan status 200 di jalur API atau 404 dari aplikasi lain tidak layak dijadikan data performa. Pilih port alternatif dalam sesi sendiri jika perlu. Jangan menghentikan layanan milik pengguna.
4. Gunakan build produksi frontend di lingkungan uji. Pisahkan hasil Vite dev, preview lokal, dan server uji yang setara produksi. Hindari menyimpulkan perilaku produksi dari StrictMode, server PHP lokal satu proses, mode debug atau HMR. Cek apakah `laravel-larashop/public/hot` menunjuk server aset Blade yang aktif. Jangan menghapus file lingkungan pengguna untuk menyesuaikan hasil.
5. Gunakan salinan data uji konsisten. Catat jumlah SKU, gambar, ulasan dan pesanan, slug yang dipakai, peran dan kupon aktif. Pilih sedikitnya satu barang tersedia, satu habis, satu dengan beberapa foto, satu dengan ulasan. Gunakan akun sintetis, pengiriman email ke penampung uji dan transaksi simulasi.
6. Jika build, alat profiling atau basis data uji tidak tersedia, jelaskan batasannya. Tetap kumpulkan bukti yang tersedia. Jangan memasang pustaka runtime untuk sekadar melakukan pengukuran.

### B. Rute dan tindakan yang direkam

| ID | Skenario | Awal dan akhir yang dicatat |
|---|---|---|
| P01 | Tamu membuka `/` | Navigasi sampai header, gambar utama, nama/harga produk pertama dan tombol yang bisa dipakai. Catat elemen LCP sebenarnya. |
| P02 | Buka `/products`, saring kategori terisi, urut harga, lalu kembali dari detail | Klik sampai daftar yang benar stabil. Catat permintaan ulang, posisi gulir dan apakah hasil lama menimpa hasil baru. |
| P03 | Cari nama atau SKU, lalu kata tanpa hasil | Aksi sampai hasil/keadaan kosong terlihat. Uji perubahan cepat setelah pencarian langsung dibuat. |
| P04 | Buka detail `/products/{slug}` dari tautan langsung dan dari katalog | Ukur sampai gambar utama, harga dan tindakan aktif. Catat kapan ulasan dan rekomendasi mulai diminta. |
| P05 | Akun uji membuka `/cart` lalu `/checkout` | Waktu sampai jumlah, alamat, ongkir dan total dapat dibaca. Catat urutan `/me`, `/cart`, `/addresses` dan `/couriers`. Jangan mengirim order untuk pengujian baca. |
| P06 | Akun admin uji membuka `/admin/dashboard` dan daftar pesanan | TTFB, jumlah query, waktu basis data, ukuran HTML/aset dan waktu sampai filter bekerja. Ukur di origin Laravel. |
| P07 | Beranda dengan satu layanan lambat atau gagal | Tunda respons kategori 3 detik, lalu ulangi dengan 500 menggunakan simulasi browser. Periksa bagian lain dapat digunakan dan pemulihan spesifik bagian tersedia. |

### C. Protokol yang dapat diulang

- **Perangkat** — satu desktop 1366 × 855 dan ponsel 390 × 844 sebagai pasangan utama. Tambahkan 320 dan 360 untuk luapan. Catat DPR, ukuran isi aktual dan status emulasi sentuh.
- **Jaringan** — catat profil asli. Untuk uji ponsel terkendali, usulan awal 1,6 Mbps unduh, 750 Kbps unggah, latensi 150 ms dan perlambatan CPU 4× bila alat mendukung. Catat parameter sebenarnya. Pisahkan pengujian Lighthouse dengan preset bawaannya agar pembatasan tidak diterapkan dua kali.
- **Cache** — dingin berarti profil baru atau cache HTTP dan memori aplikasi kosong untuk asal uji. Hangat berarti kunjungan lanjutan di sesi yang sama dengan cache aktif. Catat cache server secara terpisah. Jangan membersihkan cache global atau data perangkat pengguna.
- **Pengulangan** — paling sedikit 5 navigasi valid per skenario utama, perangkat dan kondisi cache yang dibandingkan. Simpan nilai mentah, median, rentang dan jumlah kegagalan. Jangan buang hasil lambat tanpa alasan tercatat. Untuk p95 API gunakan sedikitnya 30 sampel per endpoint pada data uji yang sama, lebih banyak jika ingin menilai ekor distribusi. Pisahkan sesi pemanasan dan uji berurutan dari uji dengan permintaan bersamaan.
- **Pengukuran** — gunakan Network, Performance, alat pemeriksaan aset dan profil query lokal yang tersedia. Catat waktu menunggu data awal, antrean, unduh, decoding gambar, skrip panjang, pergeseran tata letak serta interaksi lambat. Pisahkan waktu server dari perjalanan jaringan. Jangan menjumlahkan durasi permintaan paralel seolah berurutan.
- **Privasi** — gunakan log yang sudah disaring. Hapus token, cookie, email, alamat, parameter sensitif dan isi unggahan sebelum menyimpan bukti. Gunakan tangkapan bagian yang aman jika jejak mentah belum dapat disanitasi.
- **Bukti** — simpan ringkasan di subfolder bukti tahap seperti `bukti/00A/` bila diizinkan. Sertakan ringkasan tertulis, tabel hasil, cuplikan jaringan yang aman dan lokasi hasil lengkap. Rekam penyebab yang terukur, bukti tandingan dan perubahan terkecil yang dapat membuktikan dugaan. Jangan memaksakan tiga penyebab jika bukti hanya mendukung satu.

### D. Sasaran kerja awal

| Metrik | Sasaran | Cara membacanya |
|---|---:|---|
| Lighthouse Performance desktop / mobile | ≥ 95 / ≥ 90 | Catat URL, versi, preset dan median. Pisahkan tiap halaman. |
| LCP | ≤ 2,5 detik | Identifikasi elemen terbesar. Bedakan angka laboratorium dengan p75 pengguna nyata bila tersedia. |
| INP | ≤ 200 ms | Gunakan p75 lapangan bila ada. Sementara itu rekam latensi interaksi spesifik di lab. Jangan melaporkan TBT atau satu klik sebagai INP lapangan. |
| CLS | ≤ 0,1 | Ukur juga setelah banner, gambar dan font muncul. Catat sumber pergeseran. |
| API katalog p95 | ≤ 300 ms | Laporkan rute, ukuran data, jumlah sampel, cache dan jaringan. Definisikan sasaran awal untuk waktu respons di lingkungan uji lokal terkendali. |
| JavaScript awal | ≤ 200 kB terkompresi | Hitung total berkas JS yang dibutuhkan rute publik pertama saat cache dingin, sertakan modul bersama. Tulis apakah gzip atau Brotli dan satuan yang dipakai. |
| Gerakan | Mendekati 60 fps pada layar 60 Hz | Rekam buka menu, gulir dan keranjang. Catat frame terlambat serta perangkat. |
| Produk siap dibeli | Terlihat pada layar pertama | Ukur letak dan waktu sampai nama, harga dan tindakan aktif. Ini bisa berbeda dari LCP. |

Contoh dari mesin audit berupa satu hasil build JS sekitar 382 kB di disk. Angka itu tidak menunjukkan jumlah transfer terkompresi ataupun kondisi build terkini. Jangan menyatakannya sebagai bukti pelanggaran anggaran.

## 00B · Urutan eksperimen sesuai bukti

| Jika pengukuran menunjukkan | Perubahan yang disarankan | Bukti manfaat dan batasan |
|---|---|---|
| Produk menunggu panggilan lain | Pisahkan status permintaan di `Home.jsx`. Mulai bagian penting paralel, tampilkan masing-masing saat siap. Gunakan kerangka berukuran tetap. | Pada P07, produk tetap bisa dibuka. Coba lagi hanya meminta bagian gagal. Satu endpoint agregat tidak otomatis lebih cepat. |
| Gambar besar terlambat | Prioritaskan gambar pertama yang tampak. Tunda slide lain dan media di bawah layar. Hasilkan ukuran responsif saat unggah, contoh lebar 320, 640, 960 dan 1.440 sesuai resolusi asli. Sediakan WebP/AVIF bila didukung, cadangan yang tersedia, `srcset`, `sizes` dan rasio tetap. | Periksa jaringan ponsel, ketajaman, ukuran unduhan dan CLS. Jangan menunda gambar LCP atau mengunduh empat variasi sekaligus. |
| Waktu hilang pada host foto atau font | Ukur DNS, koneksi, antrean dan kegagalan eksternal. Gunakan foto milik toko yang cocok, avatar inisial lokal, font minimum dan fallback dengan ukuran serupa. | Simulasikan pemblokiran aset eksternal. Teks, foto cadangan dan pembelian tetap tersedia. |
| Semua halaman masuk muatan awal | Pisahkan rute akun, autentikasi, pesanan dan checkout di `App.jsx`. Pertahankan komponen umum dan rute utama yang benar-benar diperlukan. | Bandingkan transfer awal dan waktu navigasi kedua. Sediakan pemulihan jika modul dinamis gagal. |
| GET kategori dan produk berulang | Berbagi hasil dan permintaan yang masih berjalan. Batalkan permintaan usang, normalisasi parameter filter. Pertimbangkan TanStack Query bila sesuai izin dependensi. | P02 tidak memicu pemuatan penuh setiap kembali. Kata kunci terakhir menang. Data pribadi tidak bercampur. |
| Sesi dan API tampak macet | Pisahkan batas waktu, batal, gangguan jaringan, 401, 403, 404, 422 dan 5xx. Pertahankan data terakhir yang masih aman ditampilkan dan sediakan coba lagi. | Gangguan `/me` sementara tidak menghapus token. Jangan membuka data pribadi sebelum autentikasi dipastikan. Jangan mengulang POST transaksi secara buta. |
| Respons katalog terlalu besar | Berikan representasi ringkas opsional untuk kartu dan relasi yang diperlukan. Pertahankan bentuk lama untuk konsumen v1. Pisahkan deskripsi lengkap dari daftar. | Bandingkan byte dan jumlah query. Uji produk, keranjang, wishlist dan detail yang berbagi `ProductResource`. |
| Waktu query dominan | Periksa rencana query dan hitungan dahulu. Tinjau agregat rating, sortir ulasan, pencarian substring dan `inRandomOrder`. Pertimbangkan gabungan indeks sesuai pola aktual atau rekomendasi deterministik. | Ukur ulang data kecil dan representatif. Periksa indeks yang sudah ada. Pertahankan arti sortir. Jangan mengasumsikan indeks biasa mempercepat semua pencarian berawalan wildcard. |
| Server padat atau tugas berat sinkron | Pindahkan pembuatan thumbnail, ekspor dan notifikasi berat ke antrean yang diawasi. Evaluasi cache Laravel, Redis, OPcache dan kompresi HTTP sesuai lingkungan. | Pastikan worker hidup, kegagalan terlihat, pekerjaan aman diulang dan aset tetap tersedia sebelum hasil baru siap. Perubahan hosting memerlukan lingkup tersendiri. |

### Aturan cache usulan

**Ditunda.** Dengan OPcache, API katalog sudah sekitar 50 ms. Pakai tabel ini hanya jika pengukuran berikutnya menunjukkan query sebagai hambatan.

| Data | Masa segar awal | Kunci dan pemicu penyegaran |
|---|---:|---|
| Kategori dan merek | 15 menit | Bahasa, versi katalog, perubahan kategori, produk aktif atau jumlah produk |
| Banner dan navigasi publik | 10 menit | Versi publik, urutan, tautan, waktu mulai/akhir kampanye |
| Produk unggulan | 5 menit | Versi koleksi, perubahan harga, ketersediaan dan pemilihan admin |
| Hasil katalog | 2 menit | Semua filter, pencarian, urutan, halaman, jumlah per halaman, versi katalog dan bahasa |
| Detail produk publik | 1 menit | Slug, varian, perubahan stok, harga, foto dan ulasan |
| Keranjang, favorit dan sesi | Per akun aktif | Perbarui dari hasil mutasi. Bersihkan saat logout/pergantian akun. Hindari cache publik. |
| Checkout dan transaksi | Server memvalidasi ulang | Harga, stok, kupon, penawaran ongkir dan status pembayaran dicek saat tindakan. |

Angka ini titik awal, dapat dipendekkan berdasarkan kebutuhan. Batasi masa segar hingga perubahan kampanye berikutnya. Publikasi CMS, pengembalian versi, perubahan admin dan mutasi stok perlu memicu invalidasi setelah transaksi berhasil. Invalidasi di Laravel saja tidak menyegarkan cache di browser yang masih aktif. Gunakan versi konten, validasi ulang saat fokus atau mekanisme pemberitahuan yang sesuai, lalu uji dengan dua sesi.

Pisahkan `is_wishlisted`, `can_review` dan izin lain dari cache publik. Data pribadi, bukti bayar, respons admin dan konten draf tetap di jalur terotorisasi. Jangan menambahkan penyimpanan berlapis sekaligus tanpa data pembanding.

## 00C · Perbandingan dan keputusan

Ulangi 00A pada skenario yang sama, termasuk koneksi lambat dan kegagalan. Isi satu baris per metrik, rute, perangkat dan kondisi cache.

| ID skenario, perangkat, cache | Revisi awal / akhir | Metrik dan satuan | Sampel awal / akhir | Awal | Akhir | Selisih | Sasaran | Bukti dan keputusan |
|---|---|---|---|---|---|---|---|---|
| P01, mobile, dingin | — | LCP, ms | — | — | — | — | ≤ 2.500 | Belum diukur |
| P02, desktop, hangat | — | GET produk, p95 ms | — | — | — | — | ≤ 300 | Belum diukur |

Untuk durasi dan ukuran, persentase pengurangan menggunakan `(awal − akhir) / awal × 100` hanya bila nilai awal positif dan satuan setara. Gunakan selisih poin untuk skor. Tandai hasil tak sebanding jika versi alat, data, jaringan atau konfigurasi berubah. Selisih di dalam variasi normal membutuhkan pengulangan.

Catat perubahan yang dipertahankan, perubahan tanpa manfaat dan regresi per rute. Jika optimasi mengubah harga, kehilangan pesanan, mengganggu login, atau salah menampilkan data pengguna, pulihkan bagian itu dahulu. Jalankan kembali pengukuran yang relevan setelah navbar, media dan checkout diperbarui, lalu keseluruhan rangkaian pada tahap 12.
