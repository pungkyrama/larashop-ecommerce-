# 08 · Rencana eksekusi

[Panduan](README.md) · [Status dan catatan kerja](STATUS.md) · [Data dummy](09-data-dummy.md) · [Pengujian](07-pengujian.md)

Dokumen ini menentukan **urutan kerja yang berlaku**. Nomor langkah 1–8 menggantikan urutan tahap 00A–12. Dokumen 03–06 tetap menjadi spesifikasi isi, dengan perubahan yang disebut di sini. Jika keduanya berbeda, ikuti dokumen ini.

Potongan kode di bawah adalah arahan. Kode itu **belum dijalankan**. Nomor baris mengacu pada revisi `9a67f01`, jadi cocokkan dulu dengan kode terkini.

## Urutan

| Langkah | Isi | Tahap lama | Syarat mulai |
|---|---|---|---|
| 1 | Kecepatan | 00B, 00C | Izin pengguna untuk K-02 |
| 2 | Bug transaksi dan keamanan | F08, F09, F19–F29 | Tidak ada |
| 3 | Hapus data dummy lama, isi 75 produk baru | Baru | Langkah 2 selesai, K-04 terjawab |
| 4 | Logo, navbar, beranda, katalog, detail | 01–04, 09 | Langkah 3 selesai |
| 5 | Keranjang tamu, autentikasi, admin inti | 05, 06, 07A, 07B, sebagian 10 | Langkah 4 selesai |
| 6 | Varian, pembayaran otomatis, ongkir, retur | 07A, 10, 11 | K-07 sampai K-09 terjawab |
| 7 | SEO dan persiapan online | 12 dan bagian baru | Langkah 1–5 selesai |
| 8 | CMS sederhana dan fitur tambahan | 07C, 07D, 08, 11 | Langkah 7 selesai |

**Kenapa data dummy di nomor 3.** Bug pembayaran dan stok harus beres dulu supaya pesanan contoh mengikuti aturan yang benar. Desain di langkah 4 baru bisa dinilai kalau foto, harga, dan jumlah produknya sudah masuk akal. Data berat barang juga dipakai untuk ongkir di langkah 6.

## Aturan kerja untuk setiap agen

1. Baca [STATUS.md](STATUS.md) sebelum mulai. Kerjakan hanya langkah yang diminta pengguna.
2. **Catat setiap pekerjaan di STATUS.md**, termasuk yang gagal, dibatalkan, atau tidak sengaja. Pencatatan adalah syarat sebuah tugas disebut selesai.
3. Tulis tes yang gagal dulu untuk setiap bug di langkah 2, lalu perbaiki sampai lulus.
4. Jalankan tes terkait dengan `php vendor/bin/pest --compact <berkas>`. Data awal: 58 tes lulus, 262 pemeriksaan.
5. **Jangan menjalankan `php artisan config:cache` atau `optimize` di komputer pengembangan.** Konfigurasi yang tersimpan membuat pengaturan `phpunit.xml` diabaikan. Tes dengan `RefreshDatabase` lalu bisa mengosongkan database MySQL asli.
6. Sebelum mengukur atau menjalankan server, cek port. LaraShop memakai 8100 (API), 5183 (toko), dan 5184 (aset admin). Port 8000 dan 5173 disisakan untuk TIKETING SISTEM milik pengguna. Sesi lain juga bisa memakai port uji. Hentikan hanya proses yang ID-nya Anda catat sendiri saat menyalakannya.
7. Jangan menambah dependensi, melakukan commit, push, atau mengubah `.env` dan `php.ini` tanpa izin pengguna.

## Langkah 1 · Kecepatan

**Selesai 30 Desember 2026.** Bagian ini dipertahankan sebagai catatan alasan. Hasil akhir dan perbedaannya dari rencana ada di [STATUS.md](STATUS.md). Saat menambah halaman baru, pakai `useApi`, `ErrorState`, dan `Skeleton`.

Data awal ada di [02 · Hasil pengukuran](02-performa.md). Kerjakan berurutan.

### 1.1 Aktifkan OPcache

- **Masalah (F13).** `php -m` tidak menampilkan OPcache. PHP mengompilasi ulang Laravel di setiap permintaan. Halaman `/up` saja butuh 213 ms, dan 24 ms dengan OPcache.
- **Berkas.** `C:\laragon\bin\php\php-8.4.24-nts-Win32-vs17-x64\php.ini`. Ini berlaku untuk **semua** proyek PHP, jadi perlu izin (K-02).
- **Cara.** Salin `php.ini` ke `php.ini.cadangan-larashop`, lalu ubah:

```ini
; baris 954, hapus titik koma di depan
zend_extension=opcache
; bagian [opcache], mulai baris 1667
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=0
```

- **Setelahnya.** Minta pengguna menyalakan ulang servernya sendiri.
- **Terima jika.** `php -m` menampilkan `Zend OPcache`. Perubahan berkas PHP langsung terlihat tanpa menyalakan ulang server.
- **Batalkan dengan.** Kembalikan berkas cadangan.

### 1.2 Bersihkan `public/hot`

- **Masalah (F15).** `laravel-larashop/public/hot` berisi `http://[::1]:5174`. Panel admin mengambil CSS dan JS dari port itu, padahal Vite milik LaraShop sudah mati. Port tersebut bahkan sempat dipakai proyek lain.
- **Cara.** Pastikan tidak ada Vite LaraShop yang berjalan, hapus berkas itu, lalu jalankan `npm.cmd run build` di `laravel-larashop`. Berkas ini diabaikan Git dan dibuat ulang otomatis oleh `npm run dev`.
- **Terima jika.** Sumber halaman `/login` memuat aset dari `/build/assets/` dan tampilannya utuh.

### 1.3 Satu alamat untuk toko dan API

- **Masalah (F14, F16).** Toko di `localhost:5173` memanggil `127.0.0.1:8000`. Setelah login, browser mengirim permintaan izin (`OPTIONS`) sebelum setiap permintaan, dan `max_age` bernilai 0. Jumlah permintaan menjadi dua kali lipat.
- **Berkas.** `react-larashop/vite.config.js`, `react-larashop/.env`, `react-larashop/.env.example` (baru), `laravel-larashop/config/cors.php`.
- **Cara.** Teruskan `/api` dan `/storage` lewat Vite:

```js
import { defineConfig, loadEnv } from 'vite'

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  const target = env.LARASHOP_API_TARGET || 'http://127.0.0.1:8000'
  const proxy = {
    '/api': { target, changeOrigin: true },
    '/storage': { target, changeOrigin: true },
  }
  return {
    plugins: [react(), tailwindcss()],
    server: { port: 5173, strictPort: true, proxy },
    preview: { proxy },
  }
})
```

  Isi `.env` toko menjadi `VITE_API_URL=/api/v1` dan `LARASHOP_API_TARGET=http://127.0.0.1:<port LaraShop>`.
- **CORS sebagai cadangan.** Ubah `max_age` menjadi `7200`. Batasi `allowed_origins` ke `config('shop.frontend_url')` pada langkah 7, saat alamat final sudah ada.
- **Port.** Usulan K-03: API 8100, toko 5183, aset admin 5184. Sesuaikan `APP_URL`, `FRONTEND_URL`, `vite.config.js` di kedua aplikasi, dan README yang menyebut port lama.
- **Terima jika.** Tab Network tidak menampilkan `OPTIONS` setelah login, dan foto produk tetap tampil.

### 1.4 Beranda tampil bertahap

- **Masalah (F01, F16).** `Home.jsx:14` menunggu empat permintaan dengan `Promise.all` tanpa `catch`. Satu kegagalan membuat halaman berputar selamanya. Ini sudah terbukti saat API salah alamat.
- **Cara.** Buat `src/lib/useApi.js`, lalu pakai per bagian:

```jsx
export function useApi(path, params) {
  const key = JSON.stringify([path, params ?? null])
  const [attempt, setAttempt] = useState(0)
  const [state, setState] = useState({ data: null, error: null, loading: true })

  useEffect(() => {
    const controller = new AbortController()
    setState((current) => ({ ...current, error: null, loading: true }))
    api
      .get(path, { params, signal: controller.signal })
      .then(({ data }) => setState({ data, error: null, loading: false }))
      .catch((error) => {
        if (!controller.signal.aborted) setState({ data: null, error, loading: false })
      })
    return () => controller.abort()
  }, [key, attempt])

  return { ...state, retry: () => setAttempt((n) => n + 1) }
}
```

  Setiap bagian menampilkan kerangka berukuran tetap, pesan gagal, dan tombol **Coba lagi** untuk bagian itu saja.
- **Terima jika.** ERR-01 lulus. Saat kategori gagal, produk tetap tampil.

### 1.5 Halaman lain yang bisa berputar terus

- **Masalah (F18).** `Orders.jsx:29`, `Wishlist.jsx:15`, `Checkout.jsx:25`, dan `CartContext.jsx:19` tidak menangani kegagalan. `Products.jsx` menampilkan "Produk tidak ditemukan" saat jaringan putus.
- **Cara.** Pakai `useApi` atau `catch` dengan tombol **Coba lagi**. Bedakan 401, 404, 422, 5xx, dan jaringan putus.
- **Sekalian F10.** `AuthContext.jsx:15` hanya boleh menghapus token saat 401. `OrderDetail.jsx` hanya menampilkan "tidak ditemukan" untuk 404 atau 403.
- **Terima jika.** ERR-02 lulus.

### 1.6 Detail produk tidak mengambil data dua kali

- **Masalah (F17).** Efek di `ProductDetail.jsx:30–42` bergantung pada `[slug, user]`. Setelah `/me` selesai, produk diambil lagi. Status `notFound` juga tidak pernah dikembalikan, sehingga produk berikutnya ikut tampil "tidak ditemukan".
- **Cara.** Ubah ketergantungan menjadi `[slug]`. Token sudah dikirim pada permintaan pertama, jadi status favorit dan hak ulasan tetap benar. Panggil `setNotFound(false)` di awal efek dan batalkan permintaan lama saat slug berubah.
- **Terima jika.** Pelanggan login hanya memicu satu `GET /products/{slug}`. Berpindah dari produk yang hilang ke produk yang ada berhasil.

### 1.7 Banner

- **Masalah (F02).** Empat gambar dari picsum.photos (580 KB) diunduh sekaligus, masing-masing lebih dari 1 detik.
- **Cara.** Render gambar aktif saja, beri `fetchpriority="high"`, `width`, dan `height`. Muat gambar berikutnya setelah halaman siap. Gambar lokal menyusul di langkah 3.
- **Terima jika.** Hanya satu banner diunduh sebelum produk tampil.

### 1.8 Email pendaftaran lewat antrean

- **Masalah (F28).** `event(new Registered($user))` mengirim email verifikasi langsung lewat SMTP, sehingga pendaftaran menunggu server email. Ini dari pembacaan kode dan **belum diukur**.
- **Cara.** Buat notifikasi turunan `VerifyEmail` yang memakai `ShouldQueue`, lalu timpa `sendEmailVerificationNotification()` di `User.php`. Isi email dari `AppServiceProvider` tetap berlaku.
- **Perhatian.** Email tidak terkirim kalau `php artisan queue:work` mati. Catat syarat ini di README aplikasi.

### 1.9 Ukur ulang

Jalankan [alat/ukur-api.mjs](alat/ukur-api.mjs) sebelum dan sesudah, pada kondisi laptop yang sama. Isi tabel di [02](02-performa.md). Sasaran: data beranda tamu ≤ 250 ms, beranda login ≤ 350 ms, dan p95 katalog ≤ 100 ms.

**Tidak dikerjakan di langkah ini:** cache data, Redis, dan pemecahan JavaScript. API katalog sudah sekitar 50 ms dengan OPcache, dan JavaScript hanya 117 KB terkompresi. Kerjakan nanti kalau pengukuran menunjukkan kebutuhan.

## Langkah 2 · Bug transaksi dan keamanan

Tulis tes di `tests/Feature/Admin/OrderTest.php`, `UserTest.php`, `ApiTest.php`, atau berkas baru yang sesuai.

### 2.1 Pembayaran lunas tidak bisa ditolak (F19, terbukti)

- `Admin/OrderController.php:80` dan `OrderService.php:168` tidak memeriksa status. Pesanan `completed` bisa berubah menjadi pembayaran `rejected`.
- Izinkan verifikasi dan penolakan hanya jika pesanan `pending`, bukti ada, dan status pembayaran `pending`. Periksa di service, bukan hanya di tombol Blade.
- **Tes.** Menolak pesanan lunas menghasilkan pesan galat dan data tidak berubah. Bukti yang sudah ditolak tidak bisa langsung diverifikasi.

### 2.2 Perubahan status dikunci (F20, terbukti)

- `OrderService::changeStatus` memakai data lama tanpa kunci. Dua pembatalan mengembalikan stok dua kali (41 → 42 → 43).

```php
DB::transaction(function () use ($order, $status, $by, $note, $trackingNumber) {
    $locked = Order::lockForUpdate()->findOrFail($order->id);

    $allowed = $status === OrderStatus::Paid
        ? $locked->isPending()
        : $locked->status->canTransitionTo($status);

    if (! $allowed) {
        throw ValidationException::withMessages([
            'status' => "Status tidak bisa diubah dari {$locked->status->label()} ke {$status->label()}.",
        ]);
    }

    // lanjutkan dengan $locked, bukan $order
});

$order->refresh();
```

- Bungkus `verifyPayment` dan `rejectPayment` dalam satu transaksi dengan kunci yang sama. `CancelUnpaidOrder` harus berhenti tenang ketika transisi ditolak.
- **Tes.** Ambil dua objek dari pesanan yang sama, batalkan keduanya, dan pastikan stok hanya kembali sekali. SQLite mengabaikan `lockForUpdate`, jadi uji dua koneksi bersamaan di MySQL uji (TX-01, TX-03).

### 2.3 Harga pesanan dan checkout ganda (F29, dari pembacaan kode)

- `OrderService.php:30` membaca keranjang sebelum transaksi. Subtotal memakai harga terkunci (baris 51), sedangkan item memakai harga lama (baris 75–77).
- Kunci baris `carts` di awal transaksi, muat ulang isinya, urutkan berdasarkan `product_id`, lalu pakai produk terkunci untuk subtotal, item, dan pengurangan stok.
- **Tes.** Jumlah `subtotal` item selalu sama dengan `subtotal` pesanan. Checkout kedua mendapat pesan keranjang kosong.

### 2.4 Riwayat pesanan tidak hilang (F21, terbukti)

- `orders.user_id` memakai `cascadeOnDelete`. Menghapus satu pelanggan menurunkan pendapatan dari Rp63.324.000 menjadi Rp60.162.000.
- Buat migrasi baru yang mengganti kunci asing menjadi `restrictOnDelete`. Di `Admin/UserController::destroy`, tolak penghapusan pengguna yang punya pesanan dan sarankan **Nonaktifkan**.
- **Tes.** Pelanggan dengan pesanan tidak terhapus. Pelanggan tanpa pesanan tetap bisa dihapus.

### 2.5 Token login (F22, terbukti)

- `ProfileController::password` tidak mencabut token lain, dan `config/sanctum.php:52` bernilai `null`.
- Setelah ganti password, hapus semua token selain token yang sedang dipakai. Tangani `TransientToken` saat tes memakai `actingAs`.
- Isi masa berlaku dari `SANCTUM_EXPIRATION`, bawaan 43200 menit (30 hari). Jadwalkan `sanctum:prune-expired --hours=24` setiap hari.
- **Tes.** Token perangkat kedua menerima 401 setelah password diganti.

### 2.6 Pembatasan percobaan (F23, sebagian terbukti)

| Rute API | Batas usulan |
|---|---|
| `register`, `reset-password` | 6 per menit per IP |
| `coupons/check` | 10 per menit per pengguna |
| `checkout`, `orders/{order}/payment` | 10 per menit per pengguna |

- `forgot-password` harus memberi jawaban yang sama untuk email terdaftar dan tidak terdaftar.
- Jangan memasang batas global dulu. Cache memakai database, jadi setiap batas menambah query.
- **Tes.** Percobaan kupon ke-11 menerima 429.

### 2.7 Masukan API (F24, terbukti)

- `per_page=-1` dan `search[]=a` menghasilkan galat 500.
- Di `Api/V1/ProductController.php`, jepit `per_page` ke 1–48 dan abaikan filter yang bukan teks. Batasi `search` 100 karakter serta lepaskan arti khusus `%` dan `_`.
- **Tes.** Kedua masukan itu menerima 200 atau 422, bukan 500.

### 2.8 Bukti transfer privat dan tenggat (F08, F09)

Ikuti [06 · Perbaikan berprioritas tinggi](06-transaksi.md). Saat pemeriksaan 29 Desember 2026, belum ada bukti tersimpan di database, jadi migrasi berkas lama tidak diperlukan. Periksa lagi sebelum mulai. Uji dengan PAY-02 dan PAY-03.

### 2.9 Database di repositori publik (F25)

- `laravel-larashop/larashop` adalah database SQLite yang ikut terunggah ke GitHub publik. Isinya hanya akun contoh.
- Jalankan `git rm --cached laravel-larashop/larashop`. `.gitignore` sudah memuatnya. Riwayat Git tidak perlu ditulis ulang karena tidak ada data asli.
- Hapus berkasnya bersama data dummy lama di langkah 3.

**Langkah 2 selesai jika** semua tes baru dan 58 tes lama lulus, dan setiap temuan punya baris hasil di STATUS.md.

## Langkah 3 · Data dummy

Ikuti [09 · Data dummy](09-data-dummy.md). Seluruh data dummy lama dihapus atas permintaan pengguna.

## Langkah 4 · Logo, navbar, beranda, dan katalog

Spesifikasi: [03](03-identitas-navigasi.md) dan [04](04-toko.md) bagian 04 dan 09. Kerjakan berurutan: logo → warna dan komponen → navbar → beranda → katalog → detail.

- **Logo.** Tunjukkan tiga alternatif, lalu tunggu pilihan pengguna (K-06). Jangan memasang logo sebelum dipilih.
- **Navbar.** Pertahankan bentuk dan gerak KOSMIKPOD. Menu besar cukup dua kolom, karena kategori belum punya subkategori.
- **Beranda.** Produk dan harga harus terlihat di layar pertama 390 × 844. Ganti klaim "Garansi uang kembali 100%" dan "Gratis ongkir" dengan informasi yang benar (F07).
- **Katalog.** Di ponsel, pindahkan filter ke panel bawah.
- **Ditunda.** Kecocokan kendaraan, perbandingan produk, dan rekomendasi personal.
- **Uji.** ID, NAV, HOME, CAT-01, A11Y, lalu ukur ulang kecepatan.

## Langkah 5 · Keranjang tamu, autentikasi, dan admin inti

- **Keranjang tamu.** Ikuti [06](06-transaksi.md) bagian 4. Uji CART-01 dan CART-02.
- **Autentikasi.** Ikuti [04](04-toko.md) bagian 05. `GuestRoute` di `RouteGuards.jsx` saat ini membuang filter di URL, jadi simpan `pathname` beserta `search`.
- **Admin.** Kerjakan hanya tata letak responsif, dashboard, produk, stok, pesanan, dan antrean pembayaran dari [05](05-admin.md). Perbaiki produk terlaris yang menghitung pesanan batal (F11).
- **Uji.** AUTH, CART, ADM-01 sampai ADM-03.

## Langkah 6 · Varian, pembayaran, ongkir, dan retur

Ikuti [06](06-transaksi.md) bagian 3, 5, dan 6. Urutannya varian → ongkir → pembayaran otomatis → retur.

- **Varian.** Kodenya sudah dibuat, lihat [STATUS](STATUS.md). Kolom `calon_varian` di `laravel-larashop/database/seeders/data/produk.csv` sudah berisi pilihan varian. Daftar awalnya di [produk-109.csv](data/produk-109.csv). Bagi stok produk ke varian, jangan digandakan.
- **Ongkir.** Simulasi menurut wilayah tujuan dan berat (K-08), lihat [STATUS](STATUS.md). Berat diambil dari kolom `weight` produk atau varian.
- **Pembayaran otomatis.** Midtrans mode uji (K-07), lihat [STATUS](STATUS.md). Aktif jika `MIDTRANS_SERVER_KEY` Sandbox diisi di `laravel-larashop/.env`. Transfer bank tetap ada.
- **Pembayaran.** Mulai dari mode uji penyedia. Jangan mengaktifkan transaksi nyata tanpa izin.
- **Uji.** CAT-02, PAY, TX, SHIP.

## Langkah 7 · SEO dan persiapan online

**Bagian yang tidak membutuhkan server selesai** pada 30 Desember 2026. Hasilnya di [STATUS.md](STATUS.md), dan cara memasangnya di [10 · Persiapan online](10-persiapan-online.md). Yang belum: pemasangan di server sungguhan.

| Bagian | Yang harus ada |
|---|---|
| SEO | Judul dan deskripsi per halaman, `sitemap.xml`, `robots.txt`, alamat kanonik, data terstruktur Product. Periksa HTML yang diterima mesin pencari, karena toko dirender di browser. |
| Server | HTTPS, Nginx atau Apache dengan PHP-FPM, OPcache, kompresi, dan cache panjang untuk aset serta foto. |
| Proses | `queue:work` dan `schedule:run` yang hidup kembali otomatis setelah server menyala ulang. |
| Keamanan | `APP_DEBUG=false`, akun contoh dihapus, CORS dibatasi, dan rekening di `config/shop.php` diganti rekening asli. |
| Cadangan | Pencadangan database dan unggahan setiap hari, serta satu uji pemulihan yang berhasil. |
| Pemantauan | Pencatatan galat backend dan frontend, log harian (`LOG_STACK=daily`), dan pemeriksaan `/up`. Log lokal saat ini 67 MB. |
| Tes otomatis | Tes Laravel, build React, dan tes alur belanja dijalankan pada setiap push. |
| Hukum | Syarat layanan dan kebijakan privasi yang ditinjau pemilik. Avatar tidak lagi mengirim nama pelanggan ke ui-avatars.com (F27). |

Tes frontend dimulai dari satu alur Playwright: cari → detail → keranjang → login → checkout. Sudah ada di `react-larashop/e2e`. Tetap minta izin sebelum menambah dependensi lain.

## Langkah 8 · CMS sederhana dan fitur tambahan

- **CMS.** Kelola banner, jadwal tayang, urutan kategori, dan teks footer. Sistem draf, versi, dan pemulihan ditunda.
- **Tambahan.** Notifikasi, ulasan dengan foto, laporan CSV, dan pembelian ulang. Pilih bersama pengguna.
- **Ditunda.** Poin dan membership.

## Format tugas untuk agen berikutnya

> Baca AGENTS.md, lalu `docs/larashop-premium/STATUS.md` dan `08-rencana-eksekusi.md`. Kerjakan langkah **[nomor]** saja. Tulis tes, verifikasi hasilnya, lalu catat pekerjaan di STATUS.md. Berhenti dan tanyakan jika keputusan yang dibutuhkan masih berstatus menunggu.
