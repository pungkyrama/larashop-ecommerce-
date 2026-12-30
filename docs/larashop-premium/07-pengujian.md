# 07 · Pengujian, bukti penerimaan dan pemulihan

[Panduan](README.md) · [Metode pengukuran](02-performa.md) · [Status dan format laporan](STATUS.md)

Jalankan hanya pemeriksaan yang sesuai dengan penugasan. Perintah di bawah adalah referensi untuk implementasi nanti. Menyimpan paket rancangan tidak memerlukan eksekusi aplikasi, build atau migrasi.

## Persiapan yang aman

1. Periksa cabang, perubahan lokal, aturan proyek, versi dan dependensi. Kenali dua root npm yang berbeda. Gunakan lockfile yang sesuai. Hindari mengubah konfigurasi Git global atau mematikan layanan lain untuk mengatasi konflik port.
2. Pastikan tes memakai basis data uji terisolasi. Baca `laravel-larashop/phpunit.xml` dan periksa override lingkungan serta konfigurasi yang dicache. Audit awal menggunakan `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `MAIL_MAILER=array` dan `QUEUE_CONNECTION=sync`. Jangan memakai data pengguna, mengirim pesan asli, mengaktifkan gateway live atau menghapus basis data untuk memulai tes.
3. Tes yang membutuhkan kunci baris, konkurensi, batas unik, hasil query atau migrasi spesifik MySQL perlu lingkungan MySQL uji terpisah. SQLite in-memory tidak membuktikan perilaku ini. Gunakan antrean palsu atau waktu simulasi untuk tenggat lalu verifikasi integrasi worker di lingkungan uji. Mode sync tidak membuktikan penjadwalan tertunda.
4. Siapkan akun sintetis tamu, pelanggan A, pelanggan B, admin dan staff aktif terverifikasi serta pengguna nonaktif/belum terverifikasi. Gunakan produk stok 0, 1 dan banyak, judul panjang, beberapa ukuran, produk nonaktif, kupon kedaluwarsa, kuota satu, dua alamat dan dua layanan. Tambahkan kasus tanpa foto dan tanpa ulasan. Jangan menyalin sandi contoh dari panduan ke laporan.

## Referensi perintah berdasarkan direktori

| Direktori | Pemeriksaan | Perintah setelah lingkungan sesuai |
|---|---|---|
| `laravel-larashop` | Paket dan rute | `composer show --direct`, `php artisan route:list --path=api --no-interaction`, `php artisan route:list --path=admin --no-interaction` |
| `laravel-larashop` | Tes terfokus API dan pesanan | `php vendor/bin/pest --compact tests/Feature/ApiTest.php tests/Feature/Admin/OrderTest.php` |
| `laravel-larashop` | Tes panel | `php vendor/bin/pest --compact tests/Feature/Admin` atau file modul terkait |
| `laravel-larashop` | Format PHP bila PHP diubah | Ikuti `AGENTS.md` lokal. Perintah proyek `vendor/bin/pint --dirty --format agent` atau bentuk Windows `php vendor/bin/pint --dirty --format agent`. Periksa diff agar perubahan pengguna tidak ikut berubah tanpa sengaja. |
| `laravel-larashop` | Regresi backend penuh | `php vendor/bin/pest --compact` bila sesuai lingkup. Hasil historis 58 tes, 262 pemeriksaan hanya untuk revisi audit. |
| `laravel-larashop` | Aset Blade | `npm.cmd run build` ketika aset panel berubah atau diperlukan untuk pengujian produksi |
| `react-larashop` | Build toko | `npm.cmd run build`, lalu `npm.cmd run preview -- --host 127.0.0.1 --port 4173 --strictPort` bila port bebas dan konfigurasi origin sesuai |
| `react-larashop` | Pemeriksaan UI | Gunakan peramban atau alat otomatisasi yang tersedia. Belum ada skrip `test`, `lint` atau `typecheck` pada package.json frontend saat audit. |

Periksa hasil proses dan kegagalannya. Jangan menambahkan `--no-interaction` di akhir pemanggilan Pest. Runner pada mesin audit menolaknya. Jangan menjadikan perintah setup yang dapat melakukan migrasi sebagai langkah pertama pada proyek pengguna. Bedakan tidak dijalankan dari lulus.

## Matriks penerimaan

Untuk setiap kasus, catat ID, revisi, prasyarat, tindakan, hasil aktual, lulus/gagal/belum diuji/terhambat, serta jalur bukti. Uji tindakan lewat UI dan periksa keadaan server untuk transaksi. Pernyataan sukses saja belum cukup.

### Performa, pemulihan dan aksesibilitas

| ID | Tindakan | Hasil yang dapat diperiksa |
|---|---|---|
| PERF-01 | Jalankan P01–P07 dari [02](02-performa.md) sesuai lingkup. | Profil, data, asal aplikasi, respons, ukuran dan statistik tersimpan beserta kekurangan alat. Pada 00A cukup baseline yang sah. |
| PERF-02 | Bandingkan revisi awal dan akhir di kondisi setara pada 00C dan 12. | Laporkan per metrik, per rute, per perangkat. Tunjukkan penyebab, dampak dan regresi tanpa menyembunyikan target yang gagal. |
| ERR-01 | Tunda lalu gagalkan satu koleksi beranda. Gagalkan satu gambar. | Bagian sehat tetap dapat digunakan. Pengguna melihat fallback dan dapat memuat ulang bagian gagal saja. |
| ERR-02 | Simulasikan offline, 404, 422 dan 500 pada detail, akun dan checkout. | Gangguan sementara tidak berubah menjadi halaman produk hilang atau logout. Pesan bidang muncul untuk 422. Pesanan tidak dibuat dua kali. |
| A11Y-01 | Uji 320, 360, 390, 768, 1024, 1366 dan 1440 px serta pembesaran 200%. | Tidak ada gulir horizontal dokumen, kontrol bertumpuk, judul menimpa harga atau tombol ditutup bilah tetap. Ukur `scrollWidth ≤ clientWidth` pada dokumen. |
| A11Y-02 | Tab, Shift+Tab, Enter, spasi, panah dan Escape pada menu, pencarian, dialog, keranjang dan filter. | Fokus terlihat, kontrol ikon punya nama, lapisan tertutup tidak menerima fokus, urutan logis dan fokus dipulihkan. |
| A11Y-03 | Aktifkan pengurangan gerakan, matikan hover lalu gunakan layar sentuh. | Semua informasi dan aksi tetap tersedia. Tidak ada gerak dekoratif wajib, hitungan ganda pembaca layar atau kontrol sulit disentuh. |

### Logo, navigasi, beranda dan autentikasi

| ID | Tindakan | Hasil yang dapat diperiksa |
|---|---|---|
| ID-01 | Bandingkan tiga alternatif dengan kondisi sama di ukuran ikon dan header. | Nama LaraShop benar, LS terbaca, versi terang/gelap dan monokrom dapat dievaluasi. Rekomendasi tidak diklaim sebagai persetujuan. |
| ID-02 | Terapkan komponen pada halaman pelanggan dan Blade contoh. | Warna, skala, status galat, fokus, tombol nonaktif, font cadangan dan harga konsisten. |
| NAV-01 | Tamu membuka beranda, gulir dari posisi 0 ke 36, 37 lalu kembali ke 0. | Nama penuh → simbol ringkas setelah ambang → nama penuh. Logo tetap di pusat. Tidak ada kedipan atau lonjakan isi. |
| NAV-02 | Buka pada posisi gulir, ganti kategori cepat dengan hover dan panah, tutup dan buka lagi sebelum transisi selesai. | Logo penuh saat terbuka. Penanda, tautan, preview dan fokus sesuai pilihan terakhir. Tutup mengembalikan keadaan ringkas bila perlu. |
| NAV-03 | Ponsel membuka menu, berpindah accordion, memakai kategori dan pencarian. Ulangi setelah login. | Semua tujuan dapat diakses, satu panel dominan, label akun benar, keranjang sinkron, isi tidak tertutup navigasi. |
| HOME-01 | Bandingkan beranda baru dengan bukti awal di 390 × 844 dan 1366 × 855. | Pengguna melihat foto, nama, harga dan aksi produk pada layar pertama. Catat letak aktual sebelum dan sesudah. |
| HOME-02 | Pilih kampanye, buka kategori kosong lalu uji promo berakhir. | Tujuan sesuai konten dan produk. Klaim, syarat kupon, tanggal dan ongkir cocok. Foto cadangan tidak menyesatkan. |
| AUTH-01 | Tamu memilih barang dan checkout. Berpindah dari login ke daftar lalu selesaikan autentikasi. | Tujuan dan pilihan dipertahankan. Penggabungan keranjang terjadi satu kali. |
| AUTH-02 | Verifikasi email, uji reset sandi, token kedaluwarsa, logout lalu masuk sebagai pengguna B. | Alur tepat per jenis akun. Sesi tidak berlaku dibersihkan. Riwayat, favorit, keranjang dan bukti akun A tidak terlihat oleh B. |

### Katalog dan transaksi

| ID | Tindakan | Hasil yang dapat diperiksa |
|---|---|---|
| CAT-01 | Cari cepat dengan urutan respons terbalik. Terapkan filter, bagikan URL, buka produk lalu kembali. | Hasil terakhir benar. URL, filter, harga dan posisi tetap konsisten. Pada 390 × 844 dua produk lengkap terlihat sebelum filter dibuka. |
| CAT-02 | Pilih varian tersedia, ganti ke kombinasi habis, uji galeri dan lihat cepat. | Foto, harga, stok, tombol dan jumlah benar. Tidak ada pembelian varian kosong. |
| CAT-03 | Pilih kendaraan diketahui cocok, tidak cocok terkonfirmasi dan kombinasi tak dikenal. | Tiga hasil jelas. Perubahan merek menghapus model dan tahun lama. |
| CART-01 | Tamu menyimpan 2 unit M dan 1 L. Akun sudah punya 1 M. Kirim ulang ID gabung yang sama. | Dengan stok cukup hasil tepat 3 M dan 1 L, badge 4. Tidak terbentuk baris ganda atau item hilang. |
| CART-02 | Gabungkan saat stok turun dan satu barang nonaktif. Ulangi setelah gangguan jaringan. | Konflik terbaca. Pengguna bisa mengoreksi pilihan. Tidak ada pemotongan jumlah diam-diam atau transfer ke akun lain. |
| CART-03 | Isi keranjang A, beli langsung produk B, batalkan lalu ulangi sampai sukses. | Keranjang A tidak berubah pada kedua percobaan. Checkout penuh hanya membersihkan baris yang dipesan. |
| PAY-01 | Terapkan kupon dan ubah layanan menurut fixture [06](06-transaksi.md). | Untuk subtotal Rp1.588.000 dan tarif Rp25.000, total tanpa diskon Rp1.613.000 dan dengan diskon Rp50.000 menjadi Rp1.563.000. Invoice dan server sesuai. |
| PAY-02 | Unggah bukti uji, lihat sebagai pemilik, akun B, tamu, petugas dan lewat tautan publik lama. | Hanya pihak berwenang yang melihat gambar. Bukti tidak dapat diambil sebagai aset publik. |
| PAY-03 | Bukti ditolak sebelum dan setelah job semula. Uji kirim ulang, verifikasi dan lewat tenggat baru. | Setiap keputusan memeriksa versi bukti. Tenggat mengikuti kebijakan yang dipilih. Tidak ada pembatalan setelah lunas atau pesanan tertahan tanpa tindak lanjut. |
| PAY-04 | Simulasikan pembayaran berhasil, gagal, kedaluwarsa, konfirmasi duplikat, nominal berbeda dan peristiwa terlambat. | Hanya konfirmasi tervalidasi yang mengubah status. Selisih muncul pada rekonsiliasi. Email, stok dan histori tidak berulang. |
| TX-01 | Dua sesi berusaha membeli unit terakhir secara bersamaan di basis data uji representatif. | Maksimal satu order berhasil. Stok akhir nol. Sesi lain mendapat alasan dan dapat memperbaiki keranjang. |
| TX-02 | Klik dua kali, hilangkan respons pertama dan ulangi kunci transaksi. Uji dua pengguna untuk kupon berkuota satu. | Satu invoice per niat beli, satu konsumsi kupon. Hasil pengulangan konsisten. |
| TX-03 | Batalkan pesanan dua kali dan jalankan ulang job yang sama. Coba transisi tidak sah. | Stok dan kupon dipulihkan sekali. Tidak ada transisi tidak sah, notifikasi atau perubahan uang ganda. |
| SHIP-01 | Ubah alamat setelah memilih tarif, gunakan tarif lama lalu putus koneksi kurir. | Tarif dihitung kembali atau kegagalan dijelaskan. Biaya tidak menjadi nol tanpa aturan yang sah. |
| SHIP-02 | Isi resi, periksa jejak, terima pesanan, ajukan retur sebagian dan ulangi refund. | Status dan waktu konsisten. Dana, stok layak jual, diskon dan poin diperhitungkan sekali sesuai kebijakan. |

### Admin, CMS, akun dan regresi

| ID | Tindakan | Hasil yang dapat diperiksa |
|---|---|---|
| ADM-01 | Masuk sebagai setiap peran, gunakan navigasi dan rute langsung untuk fitur yang sama. | Hak server sesuai matriks 05. Staff tidak memperoleh pemasaran, hapus produk atau pengguna. Akun pelanggan tidak mendapat panel. |
| ADM-02 | Buat skenario pesanan pending, dibayar, batal, selesai dan refund. Pilih rentang tanggal lalu buka rincian dan ekspor. | Angka kartu, grafik, baris dan laporan bisa direkonsiliasi sesuai tanggal dan status yang didefinisikan. |
| ADM-03 | Simpan produk, ubah stok, susun foto, ubah kategori dan variasi. Uji data tidak lengkap dan siapa yang berhak. | Nilai tetap benar setelah refresh dan di toko. Perubahan gagal tidak merusak data lama. Log perubahan dapat ditelusuri. |
| CMS-01 | Admin mengedit draf, pelanggan membuka toko pada sesi kedua, lalu admin menerbitkan dan memulihkan versi lama. | Draf privat, publikasi utuh, cache disegarkan, tampilan kembali tanpa mengubah data pesanan. |
| CMS-02 | Simulasikan dua editor, URL salah, kampanye kedaluwarsa, kategori kosong dan aset gagal. | Tidak ada penimpaan diam-diam. Kesalahan ditunjukkan sebelum terbit atau ada cadangan yang sesuai. |
| ACCOUNT-01 | Uji alamat utama, filter pesanan, notifikasi, ulasan pembeli dan akses pengguna lain. | Hanya data sendiri. Satu ulasan per produk dan pembeli sesudah order selesai. Ulasan tersembunyi tidak menaikkan rating. |
| ACCOUNT-02 | Untuk fitur lanjutan aktif, uji berhenti notifikasi stok, media dimoderasi, poin dan pembalikan refund. | Preferensi dihormati. Riwayat perubahan terlihat. Tidak ada pengkreditan atau pemberitahuan ganda. |
| REG-01 | Jalankan alur pengunjung → produk → keranjang → login → alamat → kupon → checkout → bayar → petugas verifikasi → kirim → diterima → ulasan. | Semua langkah terhubung dan bertahan setelah refresh. Bandingkan order pelanggan, panel dan data tersimpan. Gunakan jalur lama sebelum fitur baru tersedia. |
| REG-02 | Jalankan tes relevan, build terpengaruh, uji peran, pengukuran ulang dan periksa perubahan Git. | Laporan berisi bukti nyata, kendala, perubahan kontrak, data dan cara kembali ke versi sebelumnya. |

### Tambahan dari audit ulang

| ID | Tindakan | Hasil yang dapat diperiksa |
|---|---|---|
| PERF-03 | Pelanggan login membuka beranda dan detail dengan tab Network terbuka. | Tidak ada permintaan `OPTIONS`. Detail produk diambil satu kali. |
| PERF-04 | Buka halaman `/login` panel setelah build. | Aset berasal dari `/build/assets/`, bukan dari port Vite. |
| SEC-01 | Ganti password dari perangkat A, lalu pakai token perangkat B. | Perangkat B menerima 401. |
| SEC-02 | Coba kupon salah 11 kali dalam satu menit. | Percobaan ke-11 menerima 429. |
| SEC-03 | Lupa password dengan email terdaftar dan tidak terdaftar. | Jawabannya sama. |
| SEC-04 | Kirim `per_page=-1`, `per_page=0`, dan `search[]=a`. | Tidak ada galat 500. |
| TX-04 | Tolak pembayaran pada pesanan lunas. | Ditolak dan data tidak berubah. |
| TX-05 | Hapus pelanggan yang punya pesanan. | Ditolak. Pesanan dan pendapatan tidak berubah. |
| DATA-01 s.d. 06 | Ikuti [09 · Data dummy](09-data-dummy.md). | 109 produk dengan foto dan penjualan yang sesuai. |
| SEO-01 | Ambil HTML detail produk tanpa menjalankan JavaScript. | Judul, deskripsi, dan data produk tersedia. |
| OPS-01 | Pulihkan cadangan ke database kosong. | Jumlah baris dan total pesanan sama. |

## Saat menyerahkan hasil atau merilis

1. Laporkan ID yang lulus beserta bukti dan ID yang belum lulus beserta alasan. Pisahkan pengujian simulasi, sandbox penyedia dan transaksi nyata. Lulus tes unit tidak menggantikan pengujian browser.
2. Sebelum perubahan data, uji migrasi pada salinan, periksa jumlah baris, stok, total dan keterbacaan histori. Siapkan pemulihan yang telah dicoba pada data uji.
3. Lepas perubahan per fitur bila memungkinkan. Jika terjadi salah harga, stok negatif, akses lintas akun atau order ganda, hentikan jalur baru dan kembali ke jalur aman yang masih kompatibel. Jangan menghapus pesanan yang sudah masuk. Rekonsiliasi data terdampak.
4. Untuk CMS pulihkan versi terbit terakhir. Untuk kode gunakan versi aplikasi dan skema yang tetap kompatibel. Untuk integrasi nonaktifkan metode bermasalah sambil tetap merekonsiliasi upaya yang telah dikirim.
5. Simpan bukti yang aman, perbarui keputusan dan bagian serah terima. Jangan menganggap penugasan lokal sebagai izin publikasi eksternal atau aktivasi transaksi nyata.
