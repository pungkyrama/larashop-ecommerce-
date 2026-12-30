# 06 · Kontrak data dan transaksi

[Panduan](README.md) · [API yang sudah ada](01-audit.md) · [Uji lintas alur](07-pengujian.md) · [Keputusan terbuka](STATUS.md)

Dokumen ini menghubungkan tahap 05, 07, 09, 10 dan 11. **Bagian “Saat ini” menjelaskan revisi audit. Seluruh perluasan di bawahnya berupa rancangan.** Sesuaikan penamaan dengan pola yang ada. Pertahankan kompatibilitas selama kedua sisi bermigrasi. Semua uang dalam rupiah bulat. Simpan waktu secara konsisten dan tampilkan dalam zona waktu toko yang dikonfigurasi.

## 1. Saat ini

- `Product` memuat satu SKU, harga, berat dan stok. Satu user memiliki satu cart. `cart_items` unik per pasangan `cart_id, product_id`. `wishlists` dan `reviews` unik per pasangan `user_id, product_id`. Produk mempunyai beberapa gambar serta tag.
- `OrderService::checkout` memuat keranjang, memeriksa alamat milik pengguna, kurir aktif, produk dan stok dengan penguncian di dalam transaksi. Layanan membuat order, item, pembayaran, shipment, riwayat dan pemakaian kupon lalu menghapus seluruh isi keranjang. Job invoice dan pembatalan terlambat dijadwalkan setelah transaksi tersebut.
- `payments.order_id` dan `shipments.order_id` masing-masing unik. Status pembayaran manual adalah `pending`, `verified` dan `rejected`. Pesanan memiliki status terpisah dari pembayaran. Tenggat dikonfigurasi di `config/shop.php`, nilai cadangan 1.440 menit. Jangan mengunci durasi itu di UI.
- `OrderService::changeStatus` menangani riwayat, stok, kupon, waktu pengiriman dan email. `OrderStatus::nextStatuses` membatasi perubahan admin umum. Menuju `paid` berlangsung lewat verifikasi khusus. `OrderPolicy` mengatur aksi pelanggan. Periksa seluruh pemanggil termasuk job, controller web dan API.

| Status awal | Peristiwa yang ada | Status akhir | Pemeriksaan penting |
|---|---|---|---|
| pending | Pembayaran diverifikasi petugas | paid | Ada bukti yang sah, nominal benar dan status masih memenuhi syarat |
| pending | Pembatalan oleh pemilik, petugas atau job | cancelled | Periksa ulang status dan bukti. Rekonsiliasi bila dana berpotensi sudah dikirim. |
| paid | Petugas mulai memproses | processing | Catat waktu dan pelaku |
| paid atau processing | Admin/staff membatalkan | cancelled | Pemulihan stok dan kupon tersedia. Alur pengembalian uang perlu ditambahkan. |
| processing | Petugas mengisi nomor resi | shipped | Simpan nomor resi dan waktu dikirim |
| shipped | Pemilik mengonfirmasi diterima | completed | Simpan waktu diterima. Aktifkan kelayakan ulasan. |
| completed atau cancelled | Tidak ada transisi umum lanjutan | Tetap | Gunakan alur retur dan refund tersendiri setelah disepakati |

## 2. Perbaikan berprioritas tinggi

**F08 dan F09 sudah diperbaiki pada 30 Desember 2026.** Hasilnya ada di [STATUS](STATUS.md). Teks di bawah adalah rancangan awalnya.

### F08 · Bukti transfer

Alur yang harus dilacak mencakup `Api/V1/OrderController::pay`, trait `HandlesUploads`, `Models/Payment.php`, `Http/Resources/OrderResource.php`, `resources/views/admin/orders/show.blade.php` dan `react-larashop/src/pages/OrderDetail.jsx`. Berkas bukti menggunakan penyimpanan publik saat ini. Jangan mengubah akses gambar katalog atau avatar secara massal saat memperbaikinya.

1. Simpan bukti baru di disk privat, validasi tipe dan ukuran di server. Ukuran lama maksimum 2.048 KiB berupa gambar. Simpan metadata secukupnya dan ID bukti yang membedakan setiap unggahan.
2. Akses bukti harus memeriksa pengguna dan hak atas pesanan. Pilihan rancangan adalah respons berkas melalui sesi web untuk admin serta GET terotorisasi di API untuk pemilik. Di React gunakan klien terautentikasi saat mengambil data berkas, lalu lepaskan URL objek setelah selesai. Tautan browser biasa tidak otomatis membawa token Axios.
3. Lindungi respons dari penyimpanan cache bersama. Jangan menyertakan lokasi penyimpanan, token, isi bukti atau detail rekening di log. Jangan merusak lampiran yang sedang sah jika unggahan ulang gagal.
4. Rancang migrasi bertahap dengan inventaris ID dan status, salin privat, periksa integritas, ubah referensi dan uji baca. Tutup akses publik lama secara terkendali dan periksa salinan yang mungkin tertinggal. Pemindahan atau penghapusan berkas nyata harus mengikuti otorisasi tugas dan rencana pemulihan. Jangan memulihkan akses publik sebagai solusi rollback.
5. Uji pelanggan pemilik, pelanggan lain, tamu, admin dan staff. Pastikan URL lama tidak menyajikan bukti langsung. Gunakan gambar uji tanpa data nyata.

### F09 · Tenggat dan keputusan pembayaran manual

Penolakan lama mempertahankan `proof`. `CancelUnpaidOrder` mengabaikan pesanan dengan bukti terisi. Bila bukti ditolak atau job sudah lewat, stok bisa tetap tertahan. Pisahkan keadaan tampilan berikut tanpa memaksa penambahan enum pada tahap awal.

| Keadaan | Pesan dan tindakan | Perilaku server yang diusulkan |
|---|---|---|
| Belum membayar | Nominal, instruksi, tenggat dan unggah bukti | Sesudah tenggat, periksa ulang status dalam transaksi. Batalkan hanya jika masih layak. |
| Bukti diterima, sedang diperiksa | Waktu unggah dan status verifikasi. Jangan tetap mengancam pembatalan otomatis. | Tahan pembatalan otomatis dan cegah keputusan ganda. Sediakan antrean pemeriksaan untuk petugas. |
| Bukti ditolak | Alasan yang boleh dilihat pelanggan, batas kirim ulang dan tombol unggah ulang | Tetapkan tenggat sesuai keputusan bisnis. Jadwalkan ulang pekerjaan dengan acuan tenggat dan versi bukti terbaru. |
| Bukti diganti | Pratinjau terbaru dan menunggu pemeriksaan | Kembali ke pending pemeriksaan. Pisahkan metadata keputusan lama. Tindakan pada versi lama ditolak. |
| Sudah dibayar | Konfirmasi, invoice dan status berikutnya | Verifikasi pembayaran, `paid_at`, perubahan order dan riwayat harus konsisten. Job kedaluwarsa lama tidak berlaku. |

Simpan tenggat efektif secara stabil untuk pesanan baru bila aturan masa tenggang berubah. Tampilkan tanggal dari server. Sebelum aturan penolakan diputuskan, uji dengan kebijakan contoh terisolasi. Jangan membatalkan pesanan lama secara massal. Bila pelanggan membatalkan saat bukti sedang ditinjau, sediakan jalur peninjauan dana dan rekonsiliasi sesuai kebijakan.

## 3. Katalog, varian dan stok

**Varian dan keranjang per SKU sudah dibuat pada 30 Desember 2026.** Pilihan yang dipakai:

- Produk tanpa varian tetap memakai `products.price` dan `products.stock`. Tidak ada varian baku.
- Produk bervarian menyimpan harga, berat, dan stok di `product_variants`. Kolom `price`, `max_price`, dan `stock` di `products` hanya ringkasan, dihitung ulang oleh `Product::syncVariants()` di transaksi yang sama. Jangan mengubahnya langsung.
- Urutan kunci selalu produk dulu, lalu varian.
- Keranjang unik per `cart_id, product_id, variant_key`. `variant_key` bernilai 0 untuk barang tanpa varian.
- Subkategori dan kecocokan kendaraan belum dibuat. Tabel di bawah adalah rancangan awal.

| Kebutuhan | Perluasan yang disarankan | Ketentuan penting |
|---|---|---|
| Subkategori | Relasi induk opsional pada kategori, urutan tampilan dan status aktif | Cegah siklus dan referensi ke diri sendiri. Definisikan apakah filter induk mencakup anak. |
| Varian | Varian per produk dengan SKU, atribut terstruktur, harga, bobot, stok, gambar, status | Kombinasi atribut unik per produk. Tetapkan satu sumber kebenaran stok. Validasi unit berat sebelum koneksi kurir. |
| Keranjang | Referensi SKU yang dapat dibeli pada tiap baris | Kunci unik lama mencegah dua ukuran satu produk. Gunakan varian baku untuk produk sederhana, atau kunci non-null setara. Uji perilaku NULL pada mesin tujuan. |
| Item pesanan | Salinan tetap nama, SKU, atribut pilihan, harga, jumlah, berat dan alokasi diskon saat checkout | Perubahan berikutnya pada katalog tidak mengubah invoice lama. Jaga informasi historis saat produk diarsipkan. |
| Inventaris | Catatan keluar/masuk per SKU dengan alasan, waktu, aktor, ID peristiwa dan sisa | Satu peristiwa memengaruhi stok sekali. Stok tidak negatif. Retur barang rusak tidak otomatis kembali dijual. |
| Kendaraan | Entitas merek, model, generasi/tipe, rentang tahun, mesin dan relasi banyak-ke-banyak dengan SKU | Verifikasi sumber sebelum menandai cocok. Jaga hasil “belum diketahui”. Hindari mencocokkan dari teks deskripsi. |

**Urutan migrasi.** Tambahkan struktur secara kompatibel. Bentuk varian baku satu per produk lama dengan nilai setara jika pendekatan ini dipilih. Petakan baris aktif, periksa duplikasi, harga dan total stok sebelum mengalihkan pembacaan. Jangan menggandakan stok produk menjadi stok penuh untuk setiap ukuran. Ganti kendala unik setelah baris lama memiliki pemetaan yang sah. Uji migrasi ulang pada salinan data serta order historis dengan produk yang sudah hilang. Tunda penghapusan kolom lama sampai pembacaan lama tidak diperlukan.

## 4. Keranjang tamu, favorit dan pembelian langsung

**Keputusan rancangan awal** — pengunjung dapat memilih barang sebelum login. Checkout tetap memakai akun aktif. Simpan hanya identitas barang, varian, jumlah dan ID operasi lokal. Jangan simpan bukti, alamat atau harga tepercaya dalam keranjang tamu. Semua nilai dibaca ulang dari server.

1. Saat tamu menambah, pastikan produk aktif dan pilihan wajib lengkap. Gabung hanya SKU sama. Tampilkan informasi jika jumlah melampaui ketersediaan. Muat ulang halaman tidak menghapus keranjang lokal.
2. Setelah login sukses, tunggu identitas akun jelas dan kirim satu operasi gabung ber-ID stabil. Contoh usulan `POST /api/v1/cart/merge` dengan `merge_id` dan `items[]` yang memuat ID, varian dan jumlah. Periksa server per akun dan ID operasi. Pengulangan setelah respons terputus tidak boleh menggandakan isi.
3. Gabung kuantitas varian yang sama jika stok mencukupi. Bila tidak cukup, laporkan jumlah diminta dan tersedia untuk dikonfirmasi. Barang nonaktif atau pemetaan hilang tetap ditampilkan sebagai masalah. Hapus catatan lokal yang sudah diterima hanya setelah respons pasti. Jangan membawa data akun A ke akun B.
4. Kembalikan `data` sesuai bentuk keranjang lama ditambah daftar konflik dan identitas operasi bila diperlukan. Perbarui badge berdasarkan jumlah unit. Saat logout kosongkan data sesi dan cache pribadi. Keranjang akun tetap di server.
5. Endpoint favorit lama membalik status. Untuk sinkronisasi favorit tamu, gunakan operasi tambah idempoten atau gabung himpunan. Hindari pengiriman toggle berulang yang justru menghapus favorit lama. Muat status favorit akun secara terpisah dari listing publik.
6. Untuk Beli sekarang, tawarkan mode langsung pada kontrak checkout dengan satu baris terpilih dan alur penilaian server yang sama. Hanya mode keranjang menghapus baris yang benar-benar dipesan. Jangan mengosongkan atau menimpa keranjang akun untuk menyimulasikan mode langsung.

## 5. Harga, diskon, pengiriman dan checkout

### Kontrak usulan

| Langkah | Operasi usulan | Isi dan hasil |
|---|---|---|
| Minta tarif | POST `/api/v1/shipping/quotes` | Alamat milik pengguna dan referensi pilihan barang. Server menentukan asal, tujuan, berat, layanan, estimasi, nominal, identitas tarif dan masa berlaku. |
| Tinjau | POST `/api/v1/checkout/preview` | Mode, pilihan, alamat, layanan/tarif dan kode kupon. Kembalikan baris, rincian biaya, konflik dan identitas versi. Jangan mengurangi stok di sini. |
| Pesan | Perluas POST `/api/v1/checkout` secara kompatibel | Terima identitas operasi yang sama untuk pengulangan satu niat beli. Server mengunci dan memvalidasi kondisi terbaru. Hasil sukses menunjuk satu invoice. |
| Cek hasil | GET pesanan yang berwenang atau pencarian aman berdasarkan ID operasi | Bila respons hilang, temukan hasil yang sudah terjadi sebelum meminta ulang. |

**Contoh uji terhitung.** Fixture terpisah memakai blouse seharga Rp794.000 sebanyak 2 unit. Subtotal Rp1.588.000. Tanpa diskon, tarif Rp9.000 memberi total Rp1.597.000 dan tarif Rp25.000 memberi Rp1.613.000. Dengan kupon aktif 10%, batas Rp50.000, minimum Rp100.000, potong Rp50.000. Pada tarif Rp25.000 total menjadi Rp1.563.000. Nilai ini untuk tes, bukan harga yang ditetapkan toko.

- Subtotal merupakan jumlah harga server setiap unit dikalikan kuantitas. Diskon barang tidak melampaui subtotal. Potongan ongkir tidak melampaui ongkir. Total = subtotal − diskon barang + ongkir − diskon ongkir. Jangan menambah pajak atau biaya baru tanpa aturan produk.
- Pertahankan pembulatan rupiah sesuai implementasi `Coupon::calculateDiscount`. Validasi minimum, masa aktif, kuota global dan penggunaan per pelanggan ketika pesanan dibuat, termasuk dua pelanggan memperebutkan kuota terakhir. Mengganti kode atau komposisi pesanan membatalkan hasil lama sampai divalidasi kembali.
- Perubahan alamat, jumlah, jenis layanan, varian atau masa berlaku perlu tarif baru. Jika layanan tarif gagal, tampilkan coba lagi atau metode tetap yang secara eksplisit masih berlaku. Jangan menyimpulkan ongkir nol dari kegagalan.
- Dalam transaksi, baca ulang baris yang relevan, kunci SKU dalam urutan tetap dan cek harga, ketersediaan, status dan kupon. Gunakan rekaman harga yang sama untuk subtotal dan salinan item. Periksa duplikasi operasi. Batalkan seluruh perubahan jika satu syarat gagal. Kirim notifikasi setelah commit sukses.
- Contoh respons konflik baru dapat memakai 409 dengan rincian perubahan. Pertahankan respons validasi 422 yang ada. Perbarui UI dan dokumentasi konsumen bila menambah bentuk respons.
- Jangan menunggu panggilan jaringan pihak ketiga dalam transaksi yang mengunci stok. Pisahkan pembuatan order lokal dari percobaan pembayaran. Catat kegagalan sehingga pelanggan bisa melanjutkan dengan invoice sama.

## 6. Pembayaran otomatis, pengiriman dan retur

**Penyedia.** Pembayaran memakai Midtrans mode uji (K-07). Ongkir memakai simulasi menurut wilayah dan berat (K-08), jadi tidak memerlukan layanan luar. Periksa dokumentasi penyedia yang dipilih pada tahap integrasi. Periksa dukungan metode, cakupan layanan dan akses uji. Buat antarmuka internal yang bisa diuji memakai simulasi lokal tanpa kredensial.

- Pertahankan transfer manual selama masih digunakan. Sediakan riwayat percobaan pembayaran terpisah bila satu pesanan dapat mencoba lebih dari satu metode. Hindari menimpa referensi lama pada relasi satu pembayaran per order.
- Tampilkan QRIS, virtual account dan e-wallet hanya ketika aktif. Status akhir berasal dari konfirmasi server yang divalidasi sesuai penyedia. Cocokkan referensi order, mata uang, nominal dan ID peristiwa. Abaikan peristiwa duplikat, tangani urutan terbalik dan masukkan selisih ke antrean rekonsiliasi. Redirect sukses di browser tidak cukup untuk menandai lunas.
- Jika pembayaran tiba setelah pembatalan, jangan menghidupkan order atau mengurangi stok secara otomatis. Catat kasus untuk petugas. Hindari dua verifikasi dari transfer dan gateway atas invoice sama.
- Simpan identitas dan biaya layanan saat pemesanan. Untuk pengiriman, pisahkan riwayat kejadian kurir dari status bisnis order. Deduplicasikan peristiwa, pertahankan waktu kejadian dan waktu sinkronisasi terakhir. Resi manual, histori dan tindakan pelanggan harus tetap bisa dipakai.
- Usulan retur per baris mengikuti alur diajukan → ditinjau → disetujui atau ditolak → dikirim balik bila diperlukan → diterima → diperiksa → selesai. Catat jumlah dan kondisi barang. Pisahkan status refund diajukan, diproses, berhasil dan gagal dari status retur. Batasi jumlah kumulatif pada unit yang dibeli dan uang bersih yang diterima. Tentukan alokasi diskon dan ongkir dengan pemilik toko.
- Jangan menyamakan pembatalan dengan uang kembali. Cegah pengembalian stok, kupon, refund dan poin ganda. Laporan membedakan dana masuk, pengembalian dana selesai dan kasus tertunda. Uji retur sebagian, barang rusak, penolakan dan proses ulang setelah gangguan.

## 7. Perluasan akun

Satu ulasan per produk dan pengguna yang sudah menyelesaikan pesanan tetap menjadi aturan awal. Simpan media ulasan terpisah dengan moderasi. Untuk notifikasi, simpan pemilik, jenis, waktu baca dan referensi objek yang masih terotorisasi. Untuk poin, gunakan catatan kredit/debit yang dapat ditelusuri ke peristiwa order, pembatalan dan refund. Nilai poin, masa berlaku, kanal keluar dan jadwal notifikasi masih memerlukan aturan bisnis. Gunakan data agregat atau riwayat perangkat yang dapat dihapus untuk rekomendasi awal.
