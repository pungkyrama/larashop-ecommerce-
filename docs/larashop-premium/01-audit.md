# 01 · Audit dan peta kode

[Kembali ke panduan](README.md) · [Performa](02-performa.md) · [Status](STATUS.md)

## Bukti yang sudah tersedia

Pada 29 Desember 2026, audit lokal memeriksa beranda, katalog dan detail publik, mengamati pengalihan tamu saat menambah produk serta membaca implementasi area yang memerlukan login. Dua aplikasi dijalankan pada port sementara karena port bawaan dipakai layanan lain. Server sementara itu sudah dihentikan. Angka berikut berlaku untuk data dan ukuran layar saat itu.

| Bukti | Observasi | Uji ulang setelah perbaikan |
|---|---|---|
| [Desktop awal](bukti/awal-desktop.jpg) | Pada 1366 × 855, banner elektronik memakai foto hutan. Judul Produk Unggulan mulai sekitar y = 1.115 piksel. | Satu produk relevan dengan harga dan aksi terlihat pada layar pertama. |
| [Beranda ponsel](bukti/awal-beranda.jpg) | Pada 390 × 844, lebar isi browser saat pengukuran 375 piksel. Kategori mulai sekitar y = 815. Kartu produk pertama mulai sekitar y = 1.801. | Ukur posisi atas gambar produk serta posisi bawah harga dan aksi. |
| [Katalog ponsel](bukti/awal-katalog.jpg) | Pada 390 × 844, filter penuh mendahului daftar. Kartu pertama mulai sekitar y = 787. | Tampilkan setidaknya dua produk lengkap dalam baris pertama tanpa membuka filter. |
| [Detail ponsel](bukti/awal-detail.jpg) | Pada 390 × 844, tombol tambah mulai sekitar y = 857. Lebar dokumen 383 piksel saat lebar isi 375. Selisih horizontal 8, 38 dan 78 piksel pada jendela 390, 360 dan 320. | Bandingkan `scrollWidth` dan `clientWidth` dokumen. Periksa tombol dan harga pada layar sempit. |

Posisi dihitung dari atas halaman dengan gulir awal nol. Tinggi dan lebar yang diukur adalah piksel CSS. Foto layar membuktikan tata letak. Waktu muat, latensi, konsumsi memori dan penyebab dominan kelambatan masih perlu diukur.

- Respons lokal menampilkan 52 produk dalam 8 kategori berisi produk dan satu kategori kosong bertajuk “Qui Est”. Jangan mengunci jumlah, nama, harga atau ID ini di aplikasi atau tes.
- Audit rute API menemukan 36 rute di bawah `/api/v1`. Tes historis memakai Pest dengan SQLite dalam memori. Subset API dan pesanan lulus 13 tes dengan 84 pemeriksaan. Seluruh paket lulus 58 tes dengan 262 pemeriksaan, sudah termasuk subset tadi.
- Belum ada hasil uji beban, pengukuran produksi, pengujian penyedia pembayaran nyata, penagihan nyata atau koneksi kurir eksternal. Verifikasi contoh desain dilakukan terpisah dari aplikasi. Jangan menyimpulkan alur baru telah berfungsi dari gambar simulasi.
- Saat audit, port 5173 menampilkan proyek lain dan layanan di 8000 merespons 404 untuk kategori. Periksa kembali pada setiap lingkungan. Respons salah aplikasi dapat menyerupai masalah kinerja.

## Peta aplikasi

Semua jalur kode di dokumen ini relatif terhadap akar repositori. Nama berkas dalam tabel berikut relatif terhadap direktori yang disebut pada judul bagian.

| Lokasi | Fungsi dan perhatian |
|---|---|
| `react-larashop` | Toko React 19, Vite, Tailwind CSS 4, React Router, Axios, Lucide. Kode berupa JSX/JavaScript. Periksa `package.json` dan lockfile. Perintah npm yang ada ialah `dev`, `build` dan `preview`. |
| `laravel-larashop` | Laravel 13, Sanctum, Blade, Tailwind CSS dan Pest. Audit lokal melihat PHP 8.4, framework 13.35.0, Sanctum 4.3.3 dan Pest 5.3.2. Periksa versi terpasang saat berganti mesin. |
| `laravel-larashop/AGENTS.md` | Instruksi Laravel Boost, keterampilan domain, pengujian, pembuatan berkas dan format PHP. Periksa `.ai/rules` bila ada. Ikuti ketentuan proyek untuk dependensi. |
| `laravel-larashop/README.md` | Panduan pembelajaran panjang yang memuat salinan kode dan contoh data. Kode aktif, migrasi, rute dan tes pada revisi kerja menentukan perilaku aktual. |
| `laravel-larashop/storage/app/public` | Aset unggahan lokal diabaikan Git. Pada salinan baru, belum tentu ada foto yang sama. Jangan menyalin seluruh penyimpanan pelanggan untuk keperluan demo. |
| `laravel-larashop/config/shop.php` | URL frontend, ambang stok, tenggat dan konfigurasi transfer. Pastikan data pembayaran benar sebelum dipublikasikan. |

### Toko di react-larashop/src

| Tugas | Berkas utama | Hal yang perlu dijaga |
|---|---|---|
| Masuk aplikasi dan pindah halaman | `main.jsx`, `App.jsx`, `components/Layout.jsx`, `components/RouteGuards.jsx` | Urutan penyedia Toast → Auth → Cart. Alamat katalog dapat dibuka ulang lewat URL. Layout menggulir ke atas saat pathname berubah. |
| Pencarian, navigasi, bahasa visual | `components/Navbar.jsx`, `Footer.jsx` di folder yang sama, `index.css`, `../index.html` | Navbar saat ini menempel di atas. Logo tas indigo, Inter dan tombol masih tersebar dalam komponen. |
| Beranda dan katalog | `pages/Home.jsx`, `pages/Products.jsx`, `components/ProductCard.jsx`, `Pagination.jsx`, `EmptyState.jsx` dan `Spinner.jsx` di folder komponen | Produk berupa tautan penuh. Jangan menaruh tombol interaktif di dalam tautan saat menambah favorit dan lihat cepat. |
| Detail | `pages/ProductDetail.jsx`, `components/ProductReviews.jsx`, `components/Rating.jsx` | Galeri, jumlah, wishlist, tag, ulasan dan produk terkait sudah ada. |
| Sesi dan kesalahan | `context/AuthContext.jsx`, `context/ToastContext.jsx`, `lib/api.js`, `lib/format.js` | Token Sanctum, respons 401, pesan validasi 422, format rupiah dan tanggal lokal. |
| Belanja | `context/CartContext.jsx`, `pages/Cart.jsx`, `pages/Checkout.jsx`, `components/AddressForm.jsx` | Perubahan kuantitas mengembalikan keranjang server. Checkout sekarang memesan seluruh isi keranjang. |
| Akun | `pages/auth/`, `pages/account/`, `pages/Wishlist.jsx`, `pages/Orders.jsx`, `pages/OrderDetail.jsx`, `components/StatusBadge.jsx` | Bedakan akun pelanggan dari sesi admin. Ada konfirmasi terima, pembatalan, unggah bukti dan riwayat. |

Rute publik React adalah `/`, `/products` dan `/products/:slug`. Halaman khusus tamu meliputi `/login`, `/register`, `/forgot-password`, `/reset-password`. Saat audit `/cart`, `/checkout`, `/orders`, `/orders/:id`, `/wishlist`, `/account` dan `/account/addresses` berada di balik login. Rancangan keranjang tamu akan mengubah batas akses `/cart` di React.

### Laravel di laravel-larashop

- `routes/api.php`, `app/Http/Controllers/Api/V1/` dan `app/Http/Resources/` mengatur API. `app/Models/Product.php` mengatur filter. `app/Models/Coupon.php` menghitung potongan dan memeriksa kelayakan.
- `routes/web.php`, `app/Http/Controllers/Admin/`, `app/Http/Requests/Admin/`, `resources/views/admin/` dan `resources/views/components/layouts/admin.blade.php` mengatur panel. `resources/views/auth/` dan `app/Http/Controllers/Auth/` mengatur sesi web.
- `app/Providers/AppServiceProvider.php`, `app/Policies/`, `app/Http/Middleware/` dan `bootstrap/app.php` mendefinisikan hak akses, verifikasi dan pengalihan.
- `app/Services/OrderService.php` menangani checkout, kupon, perubahan status, pembatalan dan verifikasi. Telusuri `app/Enums/OrderStatus.php`, `app/Jobs/CancelUnpaidOrder.php`, `SendOrderInvoice.php`, `SendOrderStatusUpdate.php` serta `resources/views/mail/orders/` saat mengubah status.
- `database/migrations/` menentukan kendala data. `database/seeders/` menghasilkan data contoh. `tests/Feature/ApiTest.php` dan `tests/Feature/Admin/` menjadi titik awal verifikasi regresi.

## Kontrak API yang tersedia pada revisi audit

Awalan `/api/v1` berlaku untuk semua baris. `{slug}` adalah slug produk, `{id}` adalah ID sumber terkait. Tanda kurung kurawal menandai parameter. Jaga tipe data, isi respons dan konsumen lain ketika memperkecil respons.

| Akses | Operasi | Kontrak penting |
|---|---|---|
| Publik | GET `/banners`, `/categories`, `/brands`, `/tags`, `/couriers` | Koleksi `data`. Banner aktif terurut, kategori memuat hitungan, kurir aktif memuat biaya dan estimasi tetap. |
| Publik | GET `/products` | Filter `search, category, brand, tag, min_price, max_price, featured, sort, page, per_page`. Pencarian nama atau SKU. Urutan terbaru, `popular` berdasarkan jumlah ulasan, `price_asc` dan `price_desc`. Paginasi normal 12, dibatasi atas 48. Respons `data, links, meta`. |
| Publik dengan personalisasi opsional | GET `/products/{slug}`, GET `/products/{slug}/reviews` | Detail berisi `data, related, can_review`. Status wishlist terkait sesi. Ulasan disetujui dipaginasi 5. |
| Tamu | POST `/register`, `/login`, `/forgot-password`, `/reset-password` | Registrasi pelanggan dan login mengembalikan `token` serta `user`. Reset memakai email dan token yang diterima. |
| Sesi aktif | POST `/logout`, `/email/verification-notification`, GET dan POST `/me`, PUT `/me/password` | Profil bisa mengunggah avatar. Jangan meletakkan data pengguna di cache bersama. |
| Sesi aktif | GET dan POST `/addresses`, GET, PUT/PATCH dan DELETE `/addresses/{id}` | Alamat milik pengguna. Pertahankan alamat utama. |
| Sesi aktif | GET `/cart`, POST `/cart/items`, PATCH dan DELETE `/cart/items/{id}` | Tambah dengan `product_id, quantity`. Ubah dan hapus memakai ID baris keranjang. Respons berisi `items, total_quantity, subtotal` di dalam `data`. |
| Sesi aktif | GET `/wishlist`, POST `/wishlist/{id}`, POST `/products/{slug}/reviews` | Favorit menggunakan ID produk dan bersifat toggle. Ulasan menggunakan `rating` 1–5 dan `comment` opsional, maksimal 1.000 karakter. |
| Sesi aktif | POST `/coupons/check`, POST `/checkout` | Periksa `code`. Pesan dengan `address_id, courier_id, coupon_code?, notes?`. Sukses checkout 201. |
| Sesi aktif | GET `/orders`, GET `/orders/{id}`, POST `/orders/{id}/payment`, `/cancel` dan `/complete` di bawah pesanan yang sama | Filter status, paginasi, `can.pay/cancel/complete` sesuai otorisasi. Pembayaran multipart menggunakan `bank_name, account_name, proof`. |

## Daftar temuan untuk ditindaklanjuti

| ID | Fakta atau potensi masalah | Arah dan uji |
|---|---|---|
| F01 | Empat permintaan paralel di `Home.jsx` disatukan dengan `Promise.all`. Bila satu ditolak, tidak ada penanganan untuk keluar dari pemuat halaman. | Pisahkan status per bagian, PERF dan ERR. |
| F02 | Keempat gambar banner dirender sekaligus. Data contoh memakai Picsum. Kartu produk sudah memakai `loading="lazy"`. | Ukur gambar utama dan urutan permintaan. Prioritaskan satu gambar, PERF. |
| F03 | Kategori diambil ulang, semua halaman diimpor di awal, daftar produk mengirim atribut detail. | Ukur, bagi kode dan kecilkan respons dengan cara kompatibel, PERF. |
| F04 | Jarak ke produk pertama dan luapan detail seperti bukti di atas. | Pindahkan filter, tampilkan barang lebih awal, HOME dan CAT. |
| F05 | Foto earbuds menunjukkan headphone, power bank menunjukkan aki mobil, lampu meja memakai gambar bohlam. Banner generik menuju `/products`. | Audit aset per SKU dan tautan spesifik, CMS. Hindari menebak kompatibilitas suku cadang. |
| F06 | Pengunjung diarahkan ke login sebelum menambahkan barang. Jumlah dan varian belum tersimpan lintas masuk. | Keranjang tamu lalu gabung tepat sekali, CART dan AUTH. |
| F07 | Klaim “Garansi uang kembali 100%” di beranda. Data contoh juga memuat janji tukar 7 hari. Belum ada pengajuan retur terpadu. Kode DISKON25K merupakan potongan nominal pada data contoh walau banner menyebut gratis ongkir. | Gunakan klaim sesuai aturan nyata. Periksa nominal di checkout, CMS dan SHIP. |
| F08 | `Payment.php` dan `HandlesUploads.php` memakai disk publik untuk bukti transfer. | Pindahkan bukti ke akses terotorisasi, PAY. |
| F09 | Proses pembatalan melewati semua pesanan yang memiliki bukti, termasuk bukti yang ditolak. Pesan tenggat di detail belum membedakan verifikasi. | Bedakan status, jadwalkan ulang dan uji waktu, PAY dan TX. |
| F10 | `ProductDetail.jsx` dan `OrderDetail.jsx` memperlakukan kegagalan pengambilan sebagai tidak ditemukan. `AuthContext.jsx` menghapus token pada seluruh kegagalan pemeriksaan profil. | Bedakan jaringan, 401, 403, 404, 422 dan 5xx, ERR dan AUTH. |
| F11 | `DashboardController.php` menghitung produk teratas dari item tanpa saringan status yang sama dengan pendapatan. | Sepakati rumus, keluarkan transaksi batal dari penjualan, ADM. |
| F12 | Order dapat dibatalkan oleh admin setelah dibayar. Pemulihan stok dan kupon sudah ada. Pengembalian dana belum tercatat. | Pisahkan pembatalan dan refund, uji rekonsiliasi, TX dan SHIP. |

### Temuan tambahan dari audit ulang

Diperiksa pada 29 Desember 2026, revisi `9a67f01`. **Terbukti** berarti direproduksi pada salinan database atau diukur. Cara memperbaikinya ada di [08 · Rencana eksekusi](08-rencana-eksekusi.md).

| ID | Temuan | Status | Langkah |
|---|---|---|---|
| F13 | OPcache mati di PHP Laragon. Laravel dikompilasi ulang di setiap permintaan. | Terbukti | 1.1 |
| F14 | Setelah login, setiap panggilan API didahului permintaan izin CORS karena `max_age` 0 dan alamat toko berbeda dari API. | Terbukti | 1.3 |
| F15 | `public/hot` tertinggal dan mengarahkan aset panel ke port 5174 yang bukan milik LaraShop. | Terbukti | 1.2 |
| F16 | Port 8000 dipakai proyek lain. Saat API salah alamat, beranda berputar terus tanpa pesan. | Terbukti | 1.3, 1.4 |
| F17 | Detail produk diambil dua kali setelah login. Status "tidak ditemukan" terbawa ke produk berikutnya. | Terbukti untuk pengambilan ganda, sisanya dari kode | 1.6 |
| F18 | Pesanan, favorit, checkout, dan keranjang tidak menangani kegagalan jaringan. | Dari kode | 1.5 |
| F19 | Pembayaran pesanan yang sudah lunas atau selesai masih bisa ditolak. | Terbukti | 2.1 |
| F20 | Perubahan status tidak dikunci. Pembatalan ganda mengembalikan stok dua kali. | Terbukti dengan dua objek pesanan, belum dengan dua koneksi | 2.2 |
| F21 | Menghapus pengguna ikut menghapus pesanannya, sehingga pendapatan berubah. | Terbukti | 2.4 |
| F22 | Ganti password tidak mencabut token lain. Token tidak pernah kedaluwarsa. | Terbukti untuk token lain, masa berlaku dari konfigurasi | 2.5 |
| F23 | Pendaftaran, reset password, kupon, dan checkout tanpa batas percobaan. Lupa password membocorkan email yang terdaftar. | Terbukti untuk kupon dan lupa password | 2.6 |
| F24 | `per_page=-1` dan `search[]=a` menghasilkan galat 500. | Terbukti | 2.7 |
| F25 | Database SQLite `laravel-larashop/larashop` ikut terunggah ke repositori publik. Isinya akun contoh. | Terbukti | 2.9 |
| F26 | Harga dan berat produk acak, dan 52 produk hanya memakai 42 foto. Tes foto bergantung pada berkas yang tidak ada di Git. | Terbukti | 3 |
| F27 | Nama pelanggan dikirim ke ui-avatars.com untuk membuat avatar. | Dari kode | 7 |
| F28 | Email verifikasi dikirim langsung saat pendaftaran, bukan lewat antrean. | Dari kode, belum diukur | 1.8 |
| F29 | Subtotal memakai harga terkunci, sedangkan item memakai harga yang dibaca sebelum transaksi. | Dari kode | 2.3 |
| F30 | Belum ada rencana cadangan data, pemantauan galat, tes otomatis saat push, dan SEO per produk. | Terbukti | 7 |

Temuan dari pembacaan kode menyatakan risiko yang harus direproduksi di lingkungan uji. Jangan menganggap semua risiko pernah terjadi pada pelanggan.
