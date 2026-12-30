# 04 · Pengalaman pelanggan dari beranda sampai purnajual

[Panduan](README.md) · [Identitas dan navbar](03-identitas-navigasi.md) · [Kontrak transaksi](06-transaksi.md) · [Skenario uji](07-pengujian.md)

## Cara menggunakan contoh

| Tampilan | Contoh | Yang perlu dipertahankan |
|---|---|---|
| Beranda desktop | [Lihat konsep](bukti/konsep-desktop.jpg) | Foto dominan, nama dan harga jelas, pemilihan ukuran, satu aksi kuat, produk berikutnya mudah dipindai |
| Beranda ponsel | [Lihat konsep](bukti/konsep-ponsel.jpg) | Foto dan informasi satu kolom, varian mudah disentuh, grid produk dua kolom |
| Keranjang | [Lihat simulasi](bukti/konsep-keranjang.jpg) | Ukuran terpilih, kontrol jumlah, subtotal, lanjut belanja |
| Pengiriman | [Lihat simulasi](bukti/konsep-ongkir.jpg) | Biaya dapat diperiksa saat mengganti layanan. Total akhir langsung diperbarui. |

Gunakan navbar baru menurut dokumen 03. Contoh memilih blouse sebagai produk utama untuk menunjukkan cara kerja varian. Beranda aktual harus tetap melayani elektronik, buku, olahraga, rumah tangga dan suku cadang. Semua judul, stok, rating dan harga produksi berasal dari data valid. Jangan memakai foto beresolusi rendah dari tangkapan layar sebagai aset toko.

## 04 · Beranda yang langsung menampilkan barang

**Jalur kerja** — `pages/Home.jsx`, `components/Layout.jsx`, `components/ProductCard.jsx`, `components/Footer.jsx` dan `components/Spinner.jsx` di bawah `react-larashop/src`. Sumber awal ialah banner, kategori, produk unggulan dan terbaru. Pengaturan dari admin dijelaskan pada [05](05-admin.md).

| Urutan | Isi dan perilaku | Bila data terbatas |
|---|---|---|
| 1 | Pengumuman pendek yang bisa ditutup untuk kampanye atau informasi pengiriman. Hindari menutup navbar tetap. | Sembunyikan jika tidak ada konten aktif. |
| 2 | Navbar KOSMIKPOD versi LaraShop. | Tampilkan tautan katalog umum jika menu kategori gagal dimuat. |
| 3 | Satu produk atau kampanye utama. Desktop menggunakan bidang teks sekitar 45–48% dan foto sisanya. Ponsel menumpuk foto di atas informasi. Nama, harga, ketersediaan dan CTA masuk layar pertama 390 × 844. | Bila banner hanya kampanye, tautkan ke koleksi spesifik dan majukan kartu produk nyata. Gunakan produk aktif tersedia sebagai cadangan jika kampanye gagal. |
| 4 | Kategori populer dalam jalur ringkas dengan pilihan “Semua kategori”. | Sembunyikan kategori kosong dari home tanpa menghapusnya dari admin. Hindari blok panjang ikon sebelum produk. |
| 5 | Pilihan pekan ini, produk unggulan dengan hati, lihat cepat dan harga. | Jangan ulang produk utama pada baris yang sama. Jangan promosikan produk habis bila alternatif tersedia. |
| 6 | Promo terbatas bila ada jadwal valid, syarat, batas potongan dan tautan. | Hilangkan hitung mundur tanpa waktu akhir. Cegah hitung mundur yang berulang setiap pemuatan. |
| 7 | Koleksi tematik misalnya kebutuhan ruang kerja, aktivitas luar atau perawatan kendaraan. | Gunakan hanya kombinasi yang tersedia di katalog. |
| 8 | Produk terlaris menurut unit terjual valid, lalu terbaru menurut tanggal. | Label “Terpopuler” sesuai API saat ini jika data transaksi belum tersedia. |
| 9 | Rekomendasi, pernah dilihat atau produk terkait. | Gunakan kategori relevan saat tidak ada riwayat. Sediakan tindakan menghapus riwayat perangkat. |
| 10 | Ulasan yang disetujui dan informasi layanan singkat. | Hindari bintang, jumlah ulasan atau jaminan fiktif. |
| 11 | Footer dengan bantuan, kontak, kebijakan retur, pengiriman, metode bayar, privasi dan kanal resmi. | Tampilkan hanya tautan yang punya tujuan. Pindahkan keterangan teknologi dari ruang layanan pelanggan. |

**Aturan pemuatan.** Tampilkan kerangka mengikuti ukuran foto dan teks. Render bagian yang siap. Jangan menunggu empat respons untuk menampilkan seluruh halaman. Jika slider digunakan, sediakan kontrol manual berlabel, tombol jeda, hentikan peralihan saat fokus/hover, dan cegah tautan slide tersembunyi menerima Tab. Pilihan awal adalah satu kampanye utama tanpa putar otomatis. Tiga kotak layanan yang kini mendahului katalog dapat diringkas di bawah pilihan produk.

## 05 · Masuk, daftar dan verifikasi

- Desain kartu autentikasi dengan logo vertikal, satu judul, penjelasan singkat, label tetap terlihat, tindakan tampilkan/sembunyikan sandi dan status saat mengirim. Gunakan `pages/auth/`, `AuthCard.jsx`, `RouteGuards.jsx`, `AuthContext.jsx` dan `lib/api.js`. Jangan menghapus alur lupa dan reset sandi.
- Saat tamu melanjutkan checkout, simpan tujuan internal beserta filter, varian dan jumlah. Setelah sukses masuk atau mendaftar, gabungkan keranjang lebih dulu. Jika perlu koreksi stok, arahkan ke keranjang dengan penjelasan. Jika tidak ada konflik, kembalikan ke tujuan. Jangan memasukkan token atau data alamat ke URL.
- Pertahankan tujuan ketika berpindah dari login ke daftar. Tolak tujuan eksternal dan loop autentikasi. Keadaan `?verified=1` perlu memicu penyegaran profil bila sesi sudah aktif. Tampilkan bantuan kirim ulang dan tangani pembatasan permintaan.
- Tampilkan pesan 422 di bidang yang tepat. Gangguan jaringan sementara memberi pilihan ulang. Sesi ditolak server kembali ke alur login tanpa membocorkan data lama. Pengguna yang sudah masuk tidak melihat kilatan tombol “Masuk” saat data sedang dipulihkan.
- Pendaftaran React menghasilkan pelanggan. Pendaftaran web Laravel menghasilkan staff nonaktif. Pisahkan secara eksplisit di antarmuka dan pengujian.

## 09 · Katalog, pencarian dan detail

### Pencarian dan daftar

1. Aktifkan pencarian dari ikon navbar. Fokus ke kolom, tampilkan saran nama, SKU, merek atau kategori yang memang didukung. API awal mencari nama dan SKU. Tambahan merek dan kategori dapat memakai koleksi yang sudah diambil atau perluasan teruji.
2. Usulan awal pencarian langsung sesudah dua karakter dan jeda 250 ms. Enter tetap melakukan pencarian penuh. Batalkan permintaan lama, dukung panah, Enter dan Escape. Jangan menyimpan kata sensitif dalam analitik.
3. URL menjadi acuan untuk kategori, merek, tag, rentang harga, urutan dan halaman. Pastikan input mengikuti URL saat Back/Forward. Reset ke halaman pertama ketika filter berubah. Validasi harga minimum/maksimum. Pilihan nol harus diproses dengan benar. Pertahankan urutan dan posisi gulir ketika kembali dari produk.
4. Desktop memakai filter samping. Ponsel menampilkan “Filter”, jumlah filter aktif dan “Urutkan” di atas grid. Panel bawah memuat kategori, merek, harga numerik dan slider, rating, stok dan promo setelah API siap. Simpan pilihan draf hingga “Terapkan”. Sediakan “Atur ulang”, tutup tanpa menerapkan, hapus per filter dan tampilkan hasil kosong yang mudah dipulihkan.
5. Kartu menampilkan foto sesuai SKU, nama, harga, rating beserta jumlah jika tersedia, status stok dan favorit. Saat hover atau fokus, tampilkan foto kedua bila ada. Aksi cepat dapat diakses tanpa hover. Jangan memanggil detail untuk setiap kartu. Gunakan paginasi yang ada terlebih dahulu, dengan pilihan grid/daftar bila diperlukan.
6. “Lihat cepat” membuka dialog atau panel dengan foto, nama, harga, varian, stok, tambah dan tautan detail. “Tambah cepat” langsung untuk barang tanpa pilihan wajib. Barang bervarian membuka pemilih. Tutup memulihkan fokus dan posisi daftar. Tahan klik ganda selama mutasi aktif.

### Detail dan kecocokan produk

| Bagian | Desain dan perilaku |
|---|---|
| Galeri | Gambar utama, thumbnail, geser, pembesaran dan tampilan penuh via keyboard. Sediakan nama aksesibel untuk tiap tombol foto. Video opsional memiliki poster dan kontrol, tanpa unduh penuh saat masuk. |
| Informasi | Breadcrumb yang bisa membungkus, merek, nama, rating nyata, harga akhir, promo sah dan stok varian. Tampilkan harga coret hanya jika ada harga pembanding yang valid. |
| Pilihan | Nama warna bersama contoh warna, ukuran, panduan ukuran, jumlah dan sisa stok. Kombinasi habis diberi keterangan. Saat stok nol, jangan biarkan tombol jumlah menghasilkan angka nol yang bisa dibeli. |
| Beli | Tombol “Tambah ke keranjang”, “Beli sekarang” dan hati. Di mobile pisahkan pengatur jumlah dari dua tombol bila sempit. Bilah bawah hanya satu. Perhitungkan ruang aman dan area akhir halaman. |
| Layanan | Estimasi ongkir berdasarkan tujuan yang diperlukan saja. Jelaskan waktu dan syarat retur sesuai aturan toko. Konfirmasi biaya akhir di checkout. |
| Informasi rinci | Spesifikasi terstruktur, deskripsi, garansi dan ulasan dalam tab atau accordion. Format tergantung kategori seperti ukuran pakaian, daya elektronik dan nomor suku cadang. |
| Bukti sosial | Ulasan pembeli yang memenuhi syarat, urutan dan saringan rating, media termoderasi bila sudah tersedia. Segarkan rata-rata, jumlah dan hak mengulas setelah perubahan. |
| Rekomendasi | Produk terkait, pelengkap dan perbandingan atribut sejenis. Jangan menghalangi tindakan beli saat rekomendasi gagal. |

**Pencocokan kendaraan.** Untuk spare part, gunakan Merek → Model → Tahun → Tipe/mesin bila diperlukan. Perubahan pilihan induk menghapus pilihan anak yang sudah tidak valid. Tampilkan “Cocok” hanya jika data relasi yang telah diperiksa mendukung kombinasi tepat. Bedakan “Tidak cocok” yang terkonfirmasi dari “Kecocokan belum diketahui”. Tampilkan nomor part dan tautan bantuan. Jangan menyimpulkan dari nama, merek produk atau foto. Lihat kontrak relasi di dokumen 06.

## 10 · Keranjang, checkout dan pembayaran

- Saat berhasil menambah, perbarui jumlah badge, beri pengumuman aksesibel dan buka panel kanan pada desktop atau panel bawah di ponsel. Berikan foto, nama, varian, kuantitas, subtotal, “Lanjut belanja” dan “Lihat keranjang”. Sediakan halaman penuh untuk daftar panjang. Hapus dapat dibatalkan bila operasi aman.
- Tamu boleh menyusun keranjang. Usulan batas login adalah saat melanjutkan checkout. Jangan menyebutnya checkout tamu penuh. Stok/harga yang berubah dicantumkan pada baris terkait. Simpan pilihan lain yang masih benar.
- “Beli sekarang” membuat pilihan checkout sementara untuk varian dan jumlah yang dipilih. Keranjang sebelumnya tetap utuh setelah pembelian langsung berhasil ataupun dibatalkan. Backend lama menghapus seluruh keranjang, maka aktifkan fitur ini hanya setelah kontraknya tersedia.
- Urutan informasi adalah **Alamat → Pengiriman → Pembayaran → Konfirmasi**. Boleh satu halaman dengan bagian yang dapat diedit. Tampilkan alamat utama, tambah/edit di tempat, layanan dan estimasi, kode kupon dengan syarat dan hapus, catatan opsional serta rincian biaya yang terus terlihat. Jangan memicu pembuatan pesanan saat mengganti langkah.
- Tampilkan subtotal, diskon barang, ongkir asli, potongan ongkir bila didukung dan total final. Jika biaya atau isi berubah, perlihatkan selisih dan minta pelanggan meninjau sebelum menekan “Buat pesanan”. Tombol dinonaktifkan saat belum siap, dengan alasan terbaca.
- Setelah dikirim, tampilkan nomor pesanan dan tindakan berikutnya. Saat jaringan putus setelah kirim, periksa hasil permintaan sebelum mencoba lagi. Jangan menggandakan pesanan. Transfer manual menyediakan salin rekening/jumlah, instruksi, batas file, preview dan status verifikasi. Bedakan belum bayar, ditinjau, ditolak dan lunas.
- Untuk pembayaran otomatis tampilkan metode yang diaktifkan di lingkungan tersebut, tenggat, coba bayar kembali jika valid dan jalur kembali ke detail. UI mengikuti status server. Contoh pengujian nominal ada di [06](06-transaksi.md).

## 11 · Pusat akun dan layanan pelanggan

| Modul | Isi yang dituju | Kondisi penting |
|---|---|---|
| Ringkasan | Nama, tindakan mendesak, jumlah pesanan aktif, tautan alamat dan favorit | Prioritaskan pembayaran atau tindakan yang benar-benar perlu dilakukan. |
| Pesanan | Filter status yang ada, cari invoice, detail baris dan varian, riwayat, konfirmasi diterima, beri ulasan | Tampilkan aksi berdasarkan izin `can`. Beli lagi memeriksa harga dan stok terbaru. |
| Pengiriman | Kurir, layanan, nomor resi yang dapat disalin, estimasi, kejadian dan waktu pembaruan | Resi manual tetap berfungsi. Tampilkan “Belum ada pembaruan kurir” saat data belum ada. |
| Retur dan bantuan | Pilih barang, kuantitas, alasan, unggah bukti, nomor kasus dan tindak lanjut | Tampilkan aturan dan batas waktu yang benar. Jangan menjanjikan pengembalian otomatis. |
| Favorit dan pemberitahuan | Hapus/simpan, pindah ke keranjang, pelanggan memilih menerima kabar stok kembali | Beri pilihan berhenti. Pastikan tidak mengirim pemberitahuan ganda. |
| Profil dan alamat | Identitas, avatar, ganti sandi, alamat utama dan pengelolaan alamat | Perubahan alamat tersimpan tidak boleh mengganti alamat pesanan yang sudah dibuat. |
| Voucher dan loyalitas | Syarat, kuota, masa aktif, histori poin, tingkat dan manfaat yang disetujui | Tunda menu bila sumber data belum ada. Poin dan pembalikannya mengikuti transaksi. |
| Notifikasi dan layanan | Status baca, tautan menuju objek milik sendiri, tiket atau kanal resmi yang tersedia | Jangan mengirim pesan keluar otomatis melalui prototipe atau pengujian. |

Untuk setiap halaman, uji keadaan normal, lambat, kosong, data gagal, sesi berakhir dan pemulihan. Pastikan tombol utama bisa dioperasikan dengan satu tangan, papan ketik dan layar sentuh. Tangkapan layar desain saja belum membuktikan alur transaksi.
