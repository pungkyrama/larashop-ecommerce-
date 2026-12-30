# LaraShop Premium

**Panduan desain dan implementasi untuk agen berikutnya**
Edisi 1.1 · 29 Desember 2026 · dasar audit `main`, revisi `9a67f01`

LaraShop adalah toko multikategori. Tujuannya agar pengunjung cepat menemukan produk, yakin barang sesuai kebutuhan, mengetahui total biaya, lalu bisa mengikuti pesanan sampai selesai. Tim toko perlu mengelola proses tersebut dari panel Laravel yang sudah ada.

**Posisi saat ini** — rancangan sudah direvisi dan siap dikerjakan. Belum ada kode aplikasi yang diubah. Urutan kerja yang berlaku ada di [08 · Rencana eksekusi](08-rencana-eksekusi.md). Tunggu tugas implementasi yang eksplisit sebelum mengubah aplikasi. Jika pengguna meminta memulai seluruh rencana, mulai dari **langkah 1**.

## Mulai dalam satu menit

1. Baca [STATUS.md](STATUS.md) untuk memeriksa pekerjaan terakhir, lingkup yang diminta dan keputusan terbuka. Periksa status Git, perubahan lokal dan instruksi yang berlaku pada direktori tujuan.
2. Baca [peta kode dan audit](01-audit.md). Bedakan implementasi yang sudah ada dari rancangan baru. Verifikasi ulang jika revisi kode telah berubah.
3. Pilih satu langkah di [08 · Rencana eksekusi](08-rencana-eksekusi.md) yang sesuai dengan penugasan. Baca spesifikasi yang dirujuknya dan catat pemeriksaan yang relevan dari [panduan pengujian](07-pengujian.md).
4. Kerjakan bagian tersebut sampai bisa diperiksa dari antarmuka hingga data yang mendukungnya. Jika tugasnya hanya desain, serahkan desain dan kriteria penerimaan. Jika hanya pengukuran, jangan mencampurnya dengan optimasi.
5. **Catat setiap pekerjaan di [STATUS.md](STATUS.md)**, termasuk yang gagal: perubahan, jalur berkas, bukti, hasil yang belum teruji, dan satu langkah berikutnya. Ini permintaan pengguna.

### Pesan siap dikirim kepada agen berikutnya

> Baca AGENTS.md, lalu docs/larashop-premium/STATUS.md dan 08-rencana-eksekusi.md di repositori LaraShop. Kerjakan langkah 1 saja. Verifikasi hasilnya, lalu catat pekerjaan di STATUS.md. Berhenti dan tanyakan jika keputusan yang dibutuhkan masih menunggu. Jangan mengarang angka.

Untuk langkah lain, ganti nomornya.

## Yang berasal dari pengguna dan yang masih berupa rekomendasi

| Sumber | Isi | Perlakuan |
|---|---|---|
| Permintaan pengguna | Pengalaman belanja modern, mewah dan interaktif. Rancang logo LaraShop. Navbar sebelum login mengikuti KOSMIKPOD. Lengkapi tampilan dan isi halaman admin. Tinjau kelambatan. Simpan rencana supaya agen lain dapat meneruskannya. Catat setiap pekerjaan. Hapus data dummy lama dan ganti dengan sekitar 109 data baru yang keterangan dan fotonya sesuai. | Jaga tujuan ini pada semua tahap. Ikuti lingkup yang benar-benar ditugaskan. |
| Hasil pemeriksaan | Ada dua aplikasi, panel Blade, API, fitur transaksi dasar dan tes. Ada masalah tata letak, konten dan sejumlah risiko transaksi. | Telusuri bukti di [01](01-audit.md). Jangan membangun panel admin kedua tanpa alasan baru. |
| Arah desain yang disarankan | Monogram LS, hijau zamrud, ivory, emas champagne, judul serif, katalog ringkas, desain dengan prioritas ponsel. | Gunakan sebagai arah awal. Logo final, font dan aset produksi belum dipilih. |
| Usulan teknis | Pertahankan React, Laravel, Blade dan REST v1. Optimasi melalui pengukuran. Rancang varian, keranjang tamu, CMS, pembayaran dan pengiriman secara bertahap. | Nama entitas dan endpoint baru adalah usulan. Cek konvensi serta kompatibilitas sebelum menulis migrasi. |
| Keputusan bisnis terbuka | Penyedia pembayaran dan kurir, aturan retur, ongkir, pembatasan promosi, kecocokan kendaraan, manfaat keanggotaan dan izin baru staff. | Lihat [daftar keputusan](STATUS.md). Gunakan data uji atau jalur yang lama bila keputusan belum tersedia. |

## Peta dokumen

| Dokumen | Isi yang dicari |
|---|---|
| [01 · Audit dan peta kode](01-audit.md) | Bukti layar lama, temuan bernomor, kontrak API yang sudah ada, lokasi file dan risiko salah diagnosis |
| [02 · Performa](02-performa.md) | Tahap 00A–00C, metode ukur, anggaran, cache, optimasi, kondisi gagal dan cara membandingkan |
| [03 · Identitas dan navbar](03-identitas-navigasi.md) | Tahap 01–03, alternatif logo, spesifikasi visual, perilaku KOSMIKPOD, desktop, ponsel, aksesibilitas |
| [04 · Toko pelanggan](04-toko.md) | Tahap 04, 05, 09–11, urutan konten, perilaku setiap halaman, kasus kosong dan simulasi visual |
| [05 · Admin dan pengelolaan toko](05-admin.md) | Tahap 06–08, struktur menu, hak akses, metrik, formulir, publikasi dan pemulihan |
| [06 · Kontrak transaksi dan data](06-transaksi.md) | Bagian lintas tahap, stok per SKU, favorit, keranjang, pembayaran, ongkir, retur, kontrak dan migrasi |
| [07 · Pengujian dan rilis](07-pengujian.md) | Cara verifikasi, perangkat, pemeriksaan negatif, kriteria penerimaan bernomor dan bukti yang perlu disimpan |
| [08 · Rencana eksekusi](08-rencana-eksekusi.md) | **Urutan kerja yang berlaku**, rincian perbaikan per berkas, kriteria selesai, dan aturan kerja agen |
| [09 · Data dummy](09-data-dummy.md) | Langkah 3: hapus data lama, 75 produk baru, foto, dan penjualan contoh |
| [10 · Persiapan online](10-persiapan-online.md) | Langkah 7: server, Nginx, antrean, cadangan harian, pemantauan, dan daftar periksa sebelum dibuka |
| [Status pekerjaan](STATUS.md) | Catatan keputusan, progres tiap tahap, templat laporan dan daftar bukti |

## Peta tahap lama

**Urutan di tabel ini sudah digantikan** oleh langkah 1–8 di [08 · Rencana eksekusi](08-rencana-eksekusi.md). Tabel dipertahankan karena dokumen 02–07 masih memakai nomornya.

Nomor tahap menjaga kesinambungan dengan diskusi. Nomor dokumen dan nomor tahap berbeda. Kolom terakhir menunjukkan kelompok uji di dokumen 07. Tahap boleh dikerjakan terpisah bila diminta, dengan mencatat ketergantungan yang belum tersedia.

| Tahap | Hasil yang harus dapat diperiksa | Ketergantungan dan bagian yang perlu dibaca | Uji |
|---|---|---|---|
| 00A | Identitas server, data awal, jejak jaringan, ukuran berkas, respons API dan tiga hambatan berbukti | 01, 02, 07 | PERF |
| 00B | Perbaikan kecil per penyebab yang terukur, dengan skenario gagal yang bisa pulih | Angka 00A, 02 | PERF, ERR |
| 00C | Tabel sebelum dan sesudah, regresi dicatat, keputusan mempertahankan atau mengembalikan perubahan | Lingkungan yang sama dengan 00A | PERF, REG |
| 01 | Tiga alternatif logo, satu rekomendasi dengan bukti keterbacaan, paket aset setelah pilihan jelas | 03 | ID |
| 02 | Warna, tipografi, jarak, komponen dan keadaan interaksi konsisten di toko dan admin | Arah 01, 03 | ID, A11Y |
| 03 | Navbar tamu ala KOSMIKPOD beserta keadaan ringkas, terbuka dan seluler | 02, 03, API kategori saat ini. Kaitkan keranjang tamu ketika tersedia. | NAV, A11Y |
| 04 | Beranda baru, produk dan harga langsung terlihat, banner relevan, footer layanan | 03, 04. Gunakan data yang ada hingga CMS siap. | HOME, ERR |
| 05 | Login, daftar, lupa dan reset sandi, verifikasi, pemulihan tujuan pengunjung | 04, 06 | AUTH |
| 06 | Akses admin yang jelas, tata letak Blade responsif dan dashboard yang dapat ditelusuri | 02, 05, sesi web Laravel | ADM |
| 07 | Modul admin per prioritas, hak akses, fondasi subkategori, varian, stok dan transaksi | 05, 06. Pecah per modul, ikuti dependensi data. | ADM, TX |
| 08 | Pengelolaan logo, menu, banner, konten, pratinjau, publikasi dan pemulihan | 03–05, admin 06 dan pengaturan 07 | CMS |
| 09 | Katalog, pencarian, detail, varian dan kecocokan suku cadang | 04, 06. Integrasikan kemampuan yang sudah dimiliki panel. | CAT, A11Y |
| 10 | Keranjang tamu, gabung setelah login, beli langsung, pembayaran, logistik dan retur | 04, 06, modul admin terkait | CART, PAY, SHIP, TX |
| 11 | Akun, pelacakan, notifikasi, bantuan, ulasan, pembelian ulang dan loyalitas sesuai aturan | 04–06, status pesanan tervalidasi | ACCOUNT |
| 12 | Regresi lintas peran, audit visual, performa ulang, rencana rilis dan pemulihan | 02 dan 07, semua tahap dalam lingkup rilis | REG, PERF, A11Y |

**Perbaikan transaksi dan keamanan sekarang wajib** dan menjadi langkah 2, sebelum fitur baru.

## Batas prioritas

- **P0 · Fondasi dan kepercayaan.** Kecepatan, perbaikan layar kecil, isi katalog benar, respons gagal yang jelas, pengamanan bukti, stok dan transaksi konsisten. Dalam target toko lengkap, masukkan varian, keranjang tamu, pembayaran otomatis, tarif dinamis, retur dan refund.
- **P1 · Kemudahan belanja.** Pencarian langsung, lihat cepat, beli sekarang, lacak paket, ulasan dengan media, notifikasi dan bantuan.
- **P2 · Pengembangan lanjutan.** Rekomendasi personal, riwayat dilihat, bandingkan produk, pemberitahuan stok, poin dan membership. Catat kebutuhan data sebelum mengaktifkannya.

Lakukan rilis kecil yang tetap berfungsi. Contoh urutannya adalah keterbacaan produk dan navigasi, kemudian pengelolaan produk sampai ke keranjang, lalu pembayaran dan purnajual. Jangan menampilkan aksi yang tidak berfungsi hanya untuk melengkapi menu.

Perkiraan lama 29–49 hari kerja tidak dipakai lagi. Buat estimasi baru per langkah setelah langkah 1 dan 2 selesai.

## Contoh visual dan urutan acuan

![Konsep etalase desktop dengan produk utama dan pilihan ukuran](bukti/konsep-desktop.jpg)

[Etalase ponsel](bukti/konsep-ponsel.jpg) · [Keranjang](bukti/konsep-keranjang.jpg) · [Simulasi pengiriman](bukti/konsep-ongkir.jpg) · [Tampilan sebelum perubahan](01-audit.md)

Foto dan harga berasal dari contoh katalog saat audit. Ukuran, pembagian stok dan interaksi transaksi pada gambar rancangan adalah simulasi. Header dalam gambar dibuat **sebelum** arahan KOSMIKPOD. Gunakan [spesifikasi 03](03-identitas-navigasi.md) untuk navbar dan logo. Gunakan foto ini sebagai contoh hierarki produk, ruang, warna dan interaksi. Jangan menjadikannya data bisnis, klaim produk atau gambar yang wajib diterbitkan.

## Cadangan database

Folder `LARASHOP-cadangan/` di akar proyek menyimpan **satu** salinan terbaru database `larashop`. Gunanya mengembalikan data jika migrasi atau penghapusan data berakibat salah. Toko tidak memakainya saat berjalan.

| Isi sekarang | Dibuat | Hasil uji pulih |
|---|---|---|
| `larashop-sebelum-ganti-sandi-contoh-20261230-173455.sql` | 30 Desember 2026, tepat sebelum sandi 25 pelanggan contoh diganti | 41 tabel sama persis dengan database asli |

- **Jangan dimasukkan ke Git atau dibagikan.** Isinya data pengguna, sedangkan repositori GitHub proyek ini publik. `.gitignore` sudah mengabaikan folder ini.
- **Cadangan ikut hilang** jika folder proyek dihapus atau `git clean -fdx` dijalankan.
- **Foto tidak termasuk.** Foto toko ada di `laravel-larashop/storage/app/public`.

**Di server**, cadangan harian dibuat otomatis oleh `php artisan shop:backup`. Lihat [10 · Persiapan online](10-persiapan-online.md#6-cadangan-dan-pemulihan). Langkah di bawah ini untuk komputer pengembangan.

Buat cadangan baru sebelum setiap migrasi atau penghapusan data di database asli. Jalankan di PowerShell dari akar proyek. Password diminta lewat prompt.

```powershell
$mysql = "C:\laragon\bin\mysql\mysql-26.7.0-winx64\bin"
& "$mysql\mysqldump.exe" -u <pengguna> -p --single-transaction --routines --triggers --set-gtid-purged=OFF --result-file="LARASHOP-cadangan\<berkas>.sql" larashop
```

Buktikan berkasnya bisa dipulihkan ke database sementara, bandingkan isinya dengan `CHECKSUM TABLE`, lalu hapus database sementara itu. Cadangan sebelumnya baru boleh dihapus setelah cadangan baru lulus.

```powershell
& "$mysql\mysql.exe" -u <pengguna> -p -e "CREATE DATABASE larashop_uji_pulih"
cmd /c "$mysql\mysql.exe -u <pengguna> -p larashop_uji_pulih < LARASHOP-cadangan\<berkas>.sql"
```

**Memulihkan database asli** memakai perintah kedua dengan nama `larashop`. Semua perubahan data setelah cadangan dibuat akan hilang, jadi minta izin pengguna dulu. Cadangan yang ada sekarang dibuat sebelum langkah 8. Hapus dulu tabel `review_photos`, `notifications`, dan `store_settings` di `larashop`, pulihkan, lalu jalankan `php artisan migrate` di `laravel-larashop/`. Tanpa menghapusnya, migrasi gagal karena tabelnya sudah ada.

## Cara membagikan dan memelihara

Berkas Markdown di repositori adalah acuan yang dapat diperbarui. Buka `docs/larashop-premium/README.md` terlebih dahulu. Jika hanya menerima arsip dokumen, gunakan bersama salinan repositori yang sesuai agar jalur kode bisa diperiksa. Paket ini tidak berisi konfigurasi lokal, basis data, akun atau kunci layanan. Bukti awal tetap bersifat historis. Tambahkan bukti baru dengan nama tahap dan tanggal yang berbeda.
