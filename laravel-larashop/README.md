# 🛒 LaraShop: Proyek Toko Online dengan Laravel 13 + React.js

> **Tugas Proyek Bootcamp.** Panduan langkah demi langkah, **mulai dari instalasi sampai proyek selesai**, untuk membangun sistem toko online (e-commerce) yang terdiri dari:
>
> 1. **Backend + Panel Admin**: Laravel 13, Blade Template, TailwindCSS 4
> 2. **RESTful API**: Laravel Sanctum (Bearer Token)
> 3. **Frontend Toko**: React.js 19 + TailwindCSS 4 yang mengonsumsi API di atas

| Komponen | Teknologi | Versi yang dipakai saat panduan ini diuji |
|---|---|---|
| Backend | Laravel | 13.35 |
| Bahasa | PHP | 8.4 (minimal 8.3) |
| Database | MySQL | 8.0 |
| Autentikasi API | Laravel Sanctum | 4.3 |
| CSS | TailwindCSS (via Vite) | 4.x |
| Build tool | Vite | 8.x |
| Frontend | React + React Router | 19.2 + 8.4 |
| HTTP Client | Axios | 1.x |
| Ikon | Lucide (`lucide` & `lucide-react`) | 1.x |

> ✅ **Seluruh kode di dokumen ini sudah diuji**: 18 *feature test* (309 *assertion*) untuk panel admin & API, ditambah uji klik-klik end-to-end di browser (login → keranjang → kupon → checkout → upload bukti bayar → verifikasi admin).

---

## 📑 Daftar Isi

- [Gambaran Proyek](#-gambaran-proyek)
  - [Tampilan Akhir](#tampilan-akhir)
  - [Materi yang Dipelajari](#materi-yang-dipelajari)
  - [Arsitektur Sistem](#arsitektur-sistem)
  - [Role & Hak Akses](#role--hak-akses)
  - [Alur Status Pesanan](#alur-status-pesanan)
  - [Rancangan Database (31 Tabel)](#rancangan-database-31-tabel)
  - [Struktur Folder Akhir](#struktur-folder-akhir)
- [BAGIAN A: Backend Laravel 13](#bagian-a-backend-laravel-13)
  - [Langkah 1: Persiapan Tools](#langkah-1-persiapan-tools)
  - [Langkah 2: Membuat Project Laravel 13](#langkah-2-membuat-project-laravel-13)
  - [Langkah 3: Konfigurasi Environment, Database & Email](#langkah-3-konfigurasi-environment-database--email)
  - [Langkah 4: Instalasi Paket Pendukung](#langkah-4-instalasi-paket-pendukung)
  - [Langkah 5: Migration (23 Tabel Baru)](#langkah-5-migration-23-tabel-baru)
  - [Langkah 6: Enum, Trait, Helper & Config](#langkah-6-enum-trait-helper--config)
  - [Langkah 7: Model & Relasi Eloquent](#langkah-7-model--relasi-eloquent)
  - [Langkah 8: Factory & Seeder](#langkah-8-factory--seeder)
  - [Langkah 9: Middleware](#langkah-9-middleware)
  - [Langkah 10: Gate & Policy](#langkah-10-gate--policy)
  - [Langkah 11: Service Layer (Logika Pesanan)](#langkah-11-service-layer-logika-pesanan)
  - [Langkah 12: Queue Job & Email](#langkah-12-queue-job--email)
  - [Langkah 13: Membuat Controller & Route Web](#langkah-13-membuat-controller--route-web)
  - [Langkah 14: Tampilan Dasar Admin (Tailwind + Blade Component)](#langkah-14-tampilan-dasar-admin-tailwind--blade-component)
  - [Langkah 15: Autentikasi Tanpa Starter Kit](#langkah-15-autentikasi-tanpa-starter-kit)
  - [Langkah 16: Dashboard & Profil Admin](#langkah-16-dashboard--profil-admin)
  - [Langkah 17: CRUD Master Data (dengan Upload File)](#langkah-17-crud-master-data-dengan-upload-file)
  - [Langkah 18: CRUD Produk (Multiple Upload + Many-to-Many)](#langkah-18-crud-produk-multiple-upload--many-to-many)
  - [Langkah 19: Manajemen Pesanan & Ulasan](#langkah-19-manajemen-pesanan--ulasan)
  - [Langkah 20: Manajemen Pengguna (Policy)](#langkah-20-manajemen-pengguna-policy)
  - [Langkah 21: RESTful API](#langkah-21-restful-api)
  - [Langkah 22: Menjalankan Queue & Menguji Backend](#langkah-22-menjalankan-queue--menguji-backend)
- [BAGIAN B: Frontend React.js](#bagian-b-frontend-reactjs)
  - [Langkah 23: Membuat Project React](#langkah-23-membuat-project-react)
  - [Langkah 24: Konfigurasi Tailwind, Env & HTML](#langkah-24-konfigurasi-tailwind-env--html)
  - [Langkah 25: Helper API & Format](#langkah-25-helper-api--format)
  - [Langkah 26: Context (State Global)](#langkah-26-context-state-global)
  - [Langkah 27: Komponen UI](#langkah-27-komponen-ui)
  - [Langkah 28: Halaman (Pages)](#langkah-28-halaman-pages)
  - [Langkah 29: Routing & Entry Point](#langkah-29-routing--entry-point)
  - [Langkah 30: Menjalankan Aplikasi & Skenario Uji](#langkah-30-menjalankan-aplikasi--skenario-uji)
- [Troubleshooting](#-troubleshooting)
- [Tugas Pengembangan (Bonus)](#-tugas-pengembangan-bonus)
- [Kriteria Penilaian](#-kriteria-penilaian)

---

## 🧭 Gambaran Proyek

**LaraShop** adalah toko online sederhana namun lengkap. Admin & staff mengelola katalog dan pesanan melalui **Panel Admin (Blade)**, sedangkan pembeli berbelanja melalui **aplikasi React** yang mengambil data dari **RESTful API** Laravel.

### Tampilan Akhir

**Panel Admin (Blade + TailwindCSS)**

| Login | Dashboard |
|---|---|
| ![Login admin](docs/screenshots/admin-login.png) | ![Dashboard admin](docs/screenshots/admin-dashboard.png) |
| **Daftar Produk** | **Form Produk (multiple upload + tag)** |
| ![Daftar produk](docs/screenshots/admin-products.png) | ![Form produk](docs/screenshots/admin-product-form.png) |
| **Detail Pesanan (verifikasi pembayaran & ubah status)** | |
| ![Detail pesanan admin](docs/screenshots/admin-order-detail.png) | |

**Aplikasi Toko (React.js + TailwindCSS)**

| Beranda | Katalog + Filter |
|---|---|
| ![Beranda](docs/screenshots/react-home.png) | ![Katalog](docs/screenshots/react-products.png) |
| **Detail Produk** | **Checkout (alamat, kurir, kupon)** |
| ![Detail produk](docs/screenshots/react-product-detail.png) | ![Checkout](docs/screenshots/react-checkout.png) |
| **Detail Pesanan & Upload Bukti Bayar** | **Tampilan Mobile** |
| ![Detail pesanan](docs/screenshots/react-order-detail.png) | <img src="docs/screenshots/react-mobile.png" alt="Tampilan mobile" width="260"> |

> 💡 Gambar produk & kategori pada data contoh diambil dari `picsum.photos`, sehingga gambar yang tampil di komputer Anda bisa berbeda.

### Materi yang Dipelajari

| Materi | Implementasi di LaraShop | Langkah |
|---|---|---|
| **Migration** | 23 tabel baru + 8 tabel bawaan Laravel/Sanctum = **31 tabel**, termasuk migration *alter table* | 5 |
| **Model & Eloquent ORM** | 20 model, *PHP Attribute* `#[Fillable]` (gaya Laravel 13), *accessor*, *local scope* `#[Scope]`, *enum casting* | 6–7 |
| **Seeder & Factory** | 10 factory (dengan *state*) + 8 seeder berisi data toko yang realistis | 8 |
| **Route** | Route group, prefix, name, middleware, `Route::resource`, `Route::apiResource`, *route model binding* (id & slug) | 13, 21 |
| **CRUD + Upload File** | 8 modul CRUD penuh + manajemen pesanan & ulasan. Upload: gambar kategori, logo brand, banner, avatar, **multiple upload** galeri produk, bukti transfer | 17–20 |
| **Autentikasi tanpa Starter Kit** | Register, Login (*remember me* + *rate limit*), Logout, Verifikasi Email, Lupa Password, Reset Password, Ubah Profil & Password, untuk **Web (session)** dan **API (token Sanctum)** | 15, 21 |
| **Queue Job** | Kirim invoice via email, notifikasi perubahan status, **pembatalan otomatis** pesanan yang tidak dibayar (*delayed job*), *retry* & *backoff* | 12, 22 |
| **Middleware** | Custom `role:admin,staff` (dengan parameter) & `active`, serta `auth`, `guest`, `verified`, `signed`, `throttle`, `can`, `auth:sanctum` | 9 |
| **Gate & Policy** | Gate `access-admin` & `manage-marketing`; Policy `Product`, `Order`, `User`, `Review`, `Address` | 10 |
| **Relasi Antar Tabel** | One-to-One (4), One-to-Many (12+), Many-to-Many (4, termasuk pivot dengan kolom tambahan) | 7 |
| **RESTful API** | 36 endpoint, API Resource, pagination, filter & sorting, status code yang tepat (200/201/401/403/404/422) | 21 |
| **Frontend React** | 15 halaman, Context API, *protected route*, interceptor Axios, upload file dengan `FormData` | 23–30 |

### Arsitektur Sistem

```mermaid
flowchart LR
    C["👤 Customer"] --> R["⚛️ larashop-web<br/>React + Tailwind<br/>localhost:5183"]
    R -- "JSON + Bearer Token" --> API["🔌 RESTful API<br/>/api/v1/*"]
    A["🧑‍💼 Admin & Staff"] --> W["🖥️ Panel Admin<br/>Blade + Tailwind<br/>127.0.0.1:8100/admin"]
    API --> L["🟥 Laravel 13<br/>Eloquent ORM"]
    W --> L
    L --> DB[("🗄️ MySQL")]
    L -- "dispatch()" --> Q[["⏱️ Queue Worker<br/>(tabel jobs)"]]
    Q -- "SMTP" --> M["✉️ Mailtrap<br/>(Email Sandbox)"]
```

Kita akan membuat **dua project terpisah** di satu folder kerja:

```
tugas-laravel/
├── larashop/        ← BAGIAN A: Laravel 13 (Panel Admin + RESTful API)
└── larashop-web/    ← BAGIAN B: React.js (Aplikasi Toko)
```

### Role & Hak Akses

| Fitur | Admin | Staff | Customer |
|---|:---:|:---:|:---:|
| Login ke Panel Admin | ✅ | ✅ | ❌ |
| Dashboard & profil | ✅ | ✅ | ❌ |
| CRUD Kategori, Brand, Tag, Kurir | ✅ | ✅ | ❌ |
| Tambah & edit Produk | ✅ | ✅ | ❌ |
| **Hapus** Produk (ProductPolicy) | ✅ | ❌ | ❌ |
| Proses pesanan & verifikasi pembayaran | ✅ | ✅ | ❌ |
| Moderasi ulasan | ✅ | ✅ | ❌ |
| Kupon & Banner (Gate `manage-marketing`) | ✅ | ❌ | ❌ |
| Kelola pengguna (UserPolicy) | ✅ | ❌ | ❌ |
| Belanja di aplikasi React (API) | ✅ | ✅ | ✅ |

> 📝 Pendaftaran lewat **Panel Admin** membuat akun **staff yang belum aktif** (harus diaktifkan admin). Pendaftaran lewat **aplikasi React** membuat akun **customer**.

### Alur Status Pesanan

```mermaid
stateDiagram-v2
    [*] --> pending: Customer checkout
    pending --> paid: Admin verifikasi bukti transfer
    pending --> cancelled: Dibatalkan customer/admin, atau otomatis oleh Queue Job
    paid --> processing: Admin memproses
    paid --> cancelled
    processing --> shipped: Admin input no. resi
    processing --> cancelled
    shipped --> completed: Customer konfirmasi diterima
    completed --> [*]
    cancelled --> [*]
```

Setiap perubahan status dicatat di tabel `order_status_histories` dan dikirim ke email customer **melalui Queue**. Jika pesanan dibatalkan, **stok dikembalikan** dan **kupon bisa dipakai lagi**.

### Rancangan Database (31 Tabel)

**23 tabel yang kita buat:**

| No | Tabel | Keterangan |
|---:|---|---|
| 1 | `roles` | Role pengguna: admin, staff, customer |
| 2 | `users` *(alter)* | Ditambah kolom `role_id`, `phone`, `avatar`, `is_active` |
| 3 | `profiles` | Biodata pengguna (1 user = 1 profil) |
| 4 | `addresses` | Alamat pengiriman milik user |
| 5 | `categories` | Kategori produk (+ gambar) |
| 6 | `brands` | Merek produk (+ logo) |
| 7 | `tags` | Label produk |
| 8 | `products` | Produk |
| 9 | `product_images` | Galeri foto produk |
| 10 | `product_tag` | **Pivot** produk ↔ tag |
| 11 | `carts` | Keranjang (1 user = 1 keranjang) |
| 12 | `cart_items` | Isi keranjang (**pivot** keranjang ↔ produk + `quantity`) |
| 13 | `wishlists` | **Pivot** user ↔ produk favorit |
| 14 | `couriers` | Jasa kirim & ongkir flat |
| 15 | `coupons` | Kupon diskon (nominal / persen) |
| 16 | `orders` | Pesanan |
| 17 | `order_items` | Item pesanan (snapshot nama & harga) |
| 18 | `payments` | Pembayaran + bukti transfer (1 pesanan = 1 pembayaran) |
| 19 | `shipments` | Pengiriman + no. resi (1 pesanan = 1 pengiriman) |
| 20 | `order_status_histories` | Riwayat perubahan status pesanan |
| 21 | `coupon_user` | **Pivot** kupon ↔ user (riwayat pemakaian + `order_id`) |
| 22 | `reviews` | Ulasan & rating produk |
| 23 | `banners` | Banner promo halaman depan |

**8 tabel bawaan:** `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` (dari Laravel) dan `personal_access_tokens` (dari Sanctum).

```mermaid
erDiagram
    roles ||--o{ users : "punya"
    users ||--o| profiles : "1-1"
    users ||--o| carts : "1-1"
    users ||--o{ addresses : "punya"
    users ||--o{ orders : "membuat"
    users ||--o{ reviews : "menulis"
    users }o--o{ products : "wishlists"
    users }o--o{ coupons : "coupon_user"
    categories ||--o{ products : "punya"
    brands ||--o{ products : "punya"
    products ||--o{ product_images : "galeri"
    products }o--o{ tags : "product_tag"
    products ||--o{ reviews : "diulas"
    carts ||--o{ cart_items : "isi"
    products ||--o{ cart_items : "dipilih"
    couriers ||--o{ orders : "mengirim"
    coupons ||--o{ orders : "dipakai"
    orders ||--o{ order_items : "berisi"
    products ||--o{ order_items : "dibeli"
    orders ||--|| payments : "1-1"
    orders ||--|| shipments : "1-1"
    orders ||--o{ order_status_histories : "riwayat"
```

**Ringkasan relasi Eloquent:**

| Jenis | Relasi | Method |
|---|---|---|
| One-to-One | User → Profile | `hasOne` / `belongsTo` |
| One-to-One | User → Cart | `hasOne` / `belongsTo` |
| One-to-One | Order → Payment | `hasOne` / `belongsTo` |
| One-to-One | Order → Shipment | `hasOne` / `belongsTo` |
| One-to-Many | Role → Users, User → Addresses/Orders/Reviews | `hasMany` / `belongsTo` |
| One-to-Many | Category/Brand → Products, Product → Images/Reviews | `hasMany` / `belongsTo` |
| One-to-Many | Cart → CartItems, Order → Items/Histories, Courier/Coupon → Orders | `hasMany` / `belongsTo` |
| Many-to-Many | Product ↔ Tag (`product_tag`) | `belongsToMany` + `sync()` |
| Many-to-Many | User ↔ Product (`wishlists`) | `belongsToMany` + `toggle()` |
| Many-to-Many | User ↔ Coupon (`coupon_user`, pivot `order_id`) | `belongsToMany` + `withPivot()` |
| Many-to-Many | Cart ↔ Product (`cart_items`, pivot `quantity`) | `belongsToMany` + `withPivot()` |

### Struktur Folder Akhir

<details>
<summary><b>Klik untuk melihat struktur folder <code>larashop/</code> (Laravel)</b></summary>

```
larashop/
├── app/
│   ├── Enums/OrderStatus.php
│   ├── helpers.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/      Banner, Brand, Category, Coupon, Courier, Dashboard,
│   │   │   │               Order, Product, Profile, Review, Tag, User (Controller)
│   │   │   ├── Api/V1/     Address, Auth, Cart, Catalog, Checkout, Order,
│   │   │   │               Product, Profile, Review, Wishlist (Controller)
│   │   │   ├── Auth/       EmailVerification, ForgotPassword, Login,
│   │   │   │               Register, ResetPassword (Controller)
│   │   │   └── Concerns/HandlesUploads.php
│   │   ├── Middleware/     EnsureUserHasRole.php, EnsureUserIsActive.php
│   │   ├── Requests/Admin/ Banner, Brand, Category, Coupon, Courier,
│   │   │                   Product, Tag, User (Request)
│   │   └── Resources/      Address, Brand, Cart, Category, Order,
│   │                       Product, Review, Tag, User (Resource)
│   ├── Jobs/               CancelUnpaidOrder, SendOrderInvoice, SendOrderStatusUpdate
│   ├── Mail/               OrderInvoiceMail, OrderStatusUpdatedMail
│   ├── Models/             20 model + Concerns/HasSlug.php
│   ├── Policies/           Address, Order, Product, Review, User (Policy)
│   ├── Providers/AppServiceProvider.php
│   └── Services/OrderService.php
├── bootstrap/app.php
├── config/shop.php
├── database/
│   ├── factories/          10 factory
│   ├── migrations/         27 file migration
│   └── seeders/            8 seeder
├── lang/id/                (hasil laravel-lang)
├── resources/
│   ├── css/app.css
│   ├── js/app.js
│   └── views/
│       ├── admin/          dashboard, profile, products, categories, brands, tags,
│       │                   couriers, coupons, banners, orders, reviews, users
│       ├── auth/           login, register, forgot-password, reset-password, verify-email
│       ├── components/     layouts/(admin, auth), form/(input, select, textarea, checkbox, file),
│       │                   badge, flash, page-header, stat-card, sidebar-link,
│       │                   edit-button, delete-button
│       ├── errors/403.blade.php
│       ├── mail/orders/    invoice, status-updated
│       └── welcome.blade.php
└── routes/                 web.php, api.php
```

</details>

<details>
<summary><b>Klik untuk melihat struktur folder <code>larashop-web/</code> (React)</b></summary>

```
larashop-web/
├── .env
├── index.html
├── vite.config.js
└── src/
    ├── main.jsx
    ├── App.jsx
    ├── index.css
    ├── lib/            api.js, format.js
    ├── context/        AuthContext.jsx, CartContext.jsx, ToastContext.jsx
    ├── components/     AddressForm, AuthCard, EmptyState, Footer, Input, Layout,
    │                   Navbar, Pagination, ProductCard, ProductReviews, Rating,
    │                   RouteGuards, Spinner, StatusBadge
    └── pages/
        ├── Home, Products, ProductDetail, Cart, Checkout,
        │   Orders, OrderDetail, Wishlist, NotFound
        ├── account/    Profile, Addresses
        └── auth/       Login, Register, ForgotPassword, ResetPassword
```

</details>

---

# BAGIAN A: Backend Laravel 13

## Langkah 1: Persiapan Tools

Pastikan tools berikut sudah terpasang:

| Tools | Versi Minimal | Cek dengan |
|---|---|---|
| PHP (ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `intl`) | 8.3 | `php -v` |
| Composer | 2.x | `composer -V` |
| Node.js + npm | 22.22 (disarankan 24 LTS) | `node -v` |
| MySQL / MariaDB | 8.0 / 10.6 | via Laragon / XAMPP |
| Code editor | VS Code (+ ekstensi *Laravel*, *Tailwind CSS IntelliSense*, *ES7 React Snippets*) | |
| API client | Postman / Insomnia / Thunder Client (opsional) | |
| Akun **Mailtrap** (gratis) | Untuk menangkap email yang dikirim aplikasi (sandbox SMTP) | https://mailtrap.io |

> 💡 **Pengguna Windows** disarankan memakai **Laragon** (sudah berisi PHP, Composer, MySQL, Node). Klik **Start All** sebelum mulai.

## Langkah 2: Membuat Project Laravel 13

Buka terminal di folder kerja Anda (misal `D:\tugas-laravel`), lalu jalankan:

```bash
composer create-project laravel/laravel larashop
cd larashop
php artisan --version   # pastikan muncul "Laravel Framework 13.x"
```

> ℹ️ Laravel 13 secara default memakai SQLite. Jika muncul peringatan `could not find driver (Connection: sqlite...)` saat instalasi, **abaikan saja** karena kita akan memakai MySQL. Anda juga boleh memakai `laravel new larashop` (pilih **None** saat ditanya *starter kit*).

## Langkah 3: Konfigurasi Environment, Database & Email

**3.1 Buat database** bernama `larashop` (lewat HeidiSQL/phpMyAdmin atau terminal):

```sql
CREATE DATABASE larashop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

**3.2 Siapkan inbox Mailtrap (sandbox email).**

Semua email di proyek ini (verifikasi akun, reset password, invoice, update status pesanan) dikirim lewat **SMTP Mailtrap Sandbox**. Email **tidak sampai ke penerima sungguhan**, tetapi "ditangkap" dan ditampilkan di inbox Mailtrap. Jadi alamat palsu seperti `customer@larashop.test` tetap bisa dipakai, dan tidak ada email nyasar ke orang lain.

1. Daftar akun gratis di **https://mailtrap.io**.
2. Buka menu **Email Testing / Sandboxes**, lalu buka inbox bawaan (misal *My Inbox*). Buat inbox baru jika belum ada.
3. Buka tab **Integration** → pilih **SMTP**. Salin **Host**, **Port**, **Username**, dan **Password**.
   Pada pilihan *code samples* tersedia juga contoh **Laravel 9+** dengan isi yang sama.

> ℹ️ Nama menu bisa sedikit berbeda karena tampilan Mailtrap rutin diperbarui. Yang dicari adalah **kredensial SMTP milik inbox sandbox** (host `sandbox.smtp.mailtrap.io`).

**3.3 Ubah file `.env`** (bagian yang diubah/ditambah saja):

```ini
APP_NAME=LaraShop
APP_URL=http://127.0.0.1:8100
SERVER_PORT=8100

APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=larashop
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=database

# Email via Mailtrap Sandbox (SMTP)
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=isi_username_mailtrap_anda
MAIL_PASSWORD=isi_password_mailtrap_anda
MAIL_FROM_ADDRESS="noreply@larashop.test"
MAIL_FROM_NAME="${APP_NAME}"

# Tambahkan 2 baris ini di paling bawah
FRONTEND_URL=http://localhost:5183
ORDER_PAYMENT_DEADLINE_MINUTES=1440
```

| Variabel | Fungsi |
|---|---|
| `APP_URL` | **Wajib sama** dengan alamat `php artisan serve`, karena dipakai untuk membuat URL gambar upload & link di email |
| `SERVER_PORT` | Port yang dipakai `php artisan serve`, supaya tidak bentrok dengan proyek Laravel lain di port 8000 |
| `APP_FAKER_LOCALE=id_ID` | Data dummy (nama, alamat, no. HP) bergaya Indonesia |
| `QUEUE_CONNECTION=database` | Job disimpan di tabel `jobs`, dijalankan oleh `php artisan queue:work`. Email verifikasi, invoice, dan status pesanan **tidak terkirim** jika perintah ini mati |
| `MAIL_MAILER=smtp` | Email dikirim memakai protokol SMTP |
| `MAIL_HOST`, `MAIL_PORT` | Server SMTP sandbox Mailtrap. Port `2525` (alternatif: `587`) otomatis memakai enkripsi STARTTLS |
| `MAIL_SCHEME=null` | Biarkan `null` untuk port 2525/587. (Laravel 13 memakai `MAIL_SCHEME`, bukan `MAIL_ENCRYPTION` seperti tutorial lama) |
| `MAIL_USERNAME`, `MAIL_PASSWORD` | Kredensial SMTP dari inbox Mailtrap **milik Anda sendiri** |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Alamat & nama pengirim yang tampil di email |
| `FRONTEND_URL` | Alamat aplikasi React (untuk link reset password & redirect verifikasi email) |
| `ORDER_PAYMENT_DEADLINE_MINUTES` | Batas waktu bayar sebelum pesanan dibatalkan otomatis (isi `2` saat ingin menguji job) |
| `MIDTRANS_SERVER_KEY` | Opsional. Server Key mode uji (Sandbox) dari dasbor Midtrans untuk tombol "Bayar sekarang". Jika kosong, toko hanya menawarkan transfer bank |

> 🔒 `.env` berisi password database & Mailtrap. **Jangan pernah** meng-upload file `.env` ke GitHub (sudah otomatis diabaikan oleh `.gitignore` bawaan Laravel).

**3.4 Ubah zona waktu** di `config/app.php`:

```php
'timezone' => 'Asia/Jakarta',
```

> ⚠️ Jangan memakai `QUEUE_CONNECTION=sync` pada proyek ini. Driver `sync` mengabaikan `delay()`, sehingga job pembatalan otomatis akan langsung dijalankan saat checkout (meskipun kode kita sudah diberi pengaman).

**3.5 Uji kirim email ke Mailtrap.** Jalankan Tinker:

```bash
php artisan config:clear
php artisan tinker
```

Lalu ketik perintah berikut di dalam Tinker:

```php
Mail::raw('Halo! Email dari LaraShop berhasil terkirim.', fn ($message) => $message->to('tes@larashop.test')->subject('Tes Mailtrap'));
```

Buka inbox Mailtrap: email **"Tes Mailtrap"** harus muncul dalam beberapa detik. Ketik `exit` untuk keluar dari Tinker.

> ❗ Jika muncul error `535 5.7.0 Invalid credentials` atau `Connection to "sandbox.smtp.mailtrap.io:2525" has been closed unexpectedly`, berarti **username/password Mailtrap salah**. Salin ulang dari tab *Integration → SMTP*, lalu jalankan `php artisan config:clear`.

## Langkah 4: Instalasi Paket Pendukung

**4.1 RESTful API + Laravel Sanctum.** Perintah ini membuat `routes/api.php`, memasang Sanctum, dan menjalankan migration. Jawab **yes** saat ditanya menjalankan migration.

```bash
php artisan install:api
```

**4.2 Publish konfigurasi CORS** (agar aplikasi React di port lain boleh mengakses API):

```bash
php artisan config:publish cors
```

Isi default `config/cors.php` sudah cukup (`'paths' => ['api/*', ...]`, `'allowed_origins' => ['*']`), karena kita memakai **Bearer Token**, bukan cookie.

**4.3 Bahasa Indonesia** untuk pesan validasi, reset password, dan pagination:

```bash
composer require laravel-lang/common --dev
php artisan lang:add id
```

Sekarang pesan seperti *"The name field is required."* berubah menjadi **"Nama wajib diisi."**

**4.4 Paket frontend untuk panel admin** (Tailwind 4 sudah terpasang bawaan Laravel 13, kita tambah ikon Lucide):

```bash
npm install
npm install lucide
```

**4.5 Symbolic link storage** agar file upload di `storage/app/public` bisa diakses lewat URL `/storage/...`:

```bash
php artisan storage:link
```

## Langkah 5: Migration (23 Tabel Baru)

### 5.1 Generate model + migration + factory

Jalankan perintah berikut **satu per satu dan berurutan**. Urutan ini penting karena tabel yang memiliki *foreign key* harus dibuat **setelah** tabel induknya.

```bash
php artisan make:model Role -m
php artisan make:migration add_role_fields_to_users_table --table=users
php artisan make:model Profile -mf
php artisan make:model Address -mf
php artisan make:model Category -mf
php artisan make:model Brand -mf
php artisan make:model Tag -mf
php artisan make:model Product -mf
php artisan make:model ProductImage -m
php artisan make:migration create_product_tag_table
php artisan make:model Cart -m
php artisan make:model CartItem -m
php artisan make:migration create_wishlists_table
php artisan make:model Courier -mf
php artisan make:model Coupon -mf
php artisan make:model Order -m
php artisan make:model OrderItem -m
php artisan make:model Payment -m
php artisan make:model Shipment -m
php artisan make:model OrderStatusHistory -m
php artisan make:migration create_coupon_user_table
php artisan make:model Review -mf
php artisan make:model Banner -m
```

> 💡 `-m` = buat migration, `-f` = buat factory. Nama tabel otomatis menjadi bentuk jamak, contoh `OrderStatusHistory` → `order_status_histories`.
>
> ⚠️ Jika beberapa file migration memiliki *timestamp* (angka di depan nama file) yang **sama persis**, Laravel akan mengurutkannya berdasarkan abjad dan bisa menyebabkan error *foreign key*. Pastikan urutan file di `database/migrations` sama dengan urutan perintah di atas.

### 5.2 Isi file migration

Buka setiap file di `database/migrations/`, lalu **ganti method `up()`** dengan kode berikut. Method `down()` hasil generate (`Schema::dropIfExists(...)`) tidak perlu diubah.

**a) Role & User**

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_roles_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');                 // Administrator, Staff, Customer
            $table->string('slug')->unique();       // admin, staff, customer
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }
```

Migration untuk **mengubah tabel `users`** yang sudah ada (perhatikan `Schema::table`, bukan `Schema::create`). Ganti **seluruh isi file**:

📄 **`database/migrations/xxxx_xx_xx_xxxxxx_add_role_fields_to_users_table.php`**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('phone', 20)->nullable()->after('email');
            $table->string('avatar')->nullable()->after('phone');
            $table->boolean('is_active')->default(true)->after('avatar');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn(['phone', 'avatar', 'is_active']);
        });
    }
};
```

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_profiles_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete(); // unique = One-to-One
            $table->enum('gender', ['male', 'female'])->nullable();
            $table->date('birth_date')->nullable();
            $table->text('bio')->nullable();
            $table->timestamps();
        });
    }
```

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_addresses_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label');                // Rumah, Kantor, dll
            $table->string('recipient_name');
            $table->string('phone', 20);
            $table->string('province');
            $table->string('city');
            $table->string('district');
            $table->string('postal_code', 10);
            $table->text('full_address');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }
```

**b) Katalog Produk**

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_categories_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }
```

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_brands_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('logo')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }
```

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_tags_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });
    }
```

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_products_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('sku')->unique();
            $table->longText('description')->nullable();
            $table->unsignedInteger('price');                    // dalam Rupiah
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('weight')->default(0);       // dalam gram
            $table->string('thumbnail')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });
    }
```

> 📘 `restrictOnDelete()` mencegah kategori dihapus jika masih memiliki produk. `nullOnDelete()` membuat `brand_id` menjadi `NULL` saat brand dihapus.

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_product_images_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }
```

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_product_tag_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('product_tag', function (Blueprint $table) {
            // Tabel pivot Many-to-Many: products <-> tags
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'tag_id']);
        });
    }
```

**c) Keranjang & Wishlist**

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_carts_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete(); // 1 user = 1 cart
            $table->timestamps();
        });
    }
```

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_cart_items_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();

            $table->unique(['cart_id', 'product_id']);
        });
    }
```

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_wishlists_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('wishlists', function (Blueprint $table) {
            // Tabel pivot Many-to-Many: users <-> products
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'product_id']);
        });
    }
```

**d) Kurir & Kupon**

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_couriers_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('couriers', function (Blueprint $table) {
            $table->id();
            $table->string('name');                 // JNE, J&T, SiCepat
            $table->string('code')->unique();       // jne-reg, jnt-ez
            $table->string('service');              // REG, YES, EZ
            $table->unsignedInteger('cost');        // ongkir flat (Rupiah)
            $table->string('estimate');             // "2-3 hari"
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }
```

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_coupons_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('description')->nullable();
            $table->enum('type', ['fixed', 'percent']);
            $table->unsignedInteger('value');                    // nominal Rupiah / persen
            $table->unsignedInteger('min_purchase')->default(0);
            $table->unsignedInteger('max_discount')->nullable(); // batas potongan untuk tipe persen
            $table->unsignedInteger('usage_limit')->nullable();  // null = tanpa batas
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }
```

**e) Pesanan**

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_orders_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            // Snapshot alamat pengiriman (tidak ikut berubah jika alamat user diedit)
            $table->string('recipient_name');
            $table->string('phone', 20);
            $table->text('shipping_address');
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('discount')->default(0);
            $table->unsignedInteger('shipping_cost')->default(0);
            $table->unsignedInteger('total');
            $table->string('status')->default('pending')->index();
            $table->text('notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }
```

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_order_items_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');         // snapshot nama produk
            $table->unsignedInteger('price');       // snapshot harga saat checkout
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('subtotal');
            $table->timestamps();
        });
    }
```

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_payments_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete(); // One-to-One
            $table->string('method')->default('bank_transfer');
            $table->string('bank_name')->nullable();
            $table->string('account_name')->nullable();
            $table->unsignedInteger('amount');
            $table->string('proof')->nullable();    // path file bukti transfer
            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }
```

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_shipments_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete(); // One-to-One
            $table->string('tracking_number')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });
    }
```

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_order_status_histories_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // siapa yang mengubah
            $table->string('status');
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }
```

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_coupon_user_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('coupon_user', function (Blueprint $table) {
            // Tabel pivot Many-to-Many: coupons <-> users (riwayat pemakaian kupon)
            $table->id();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }
```

**f) Ulasan & Banner**

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_reviews_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');  // 1 - 5
            $table->text('comment')->nullable();
            $table->boolean('is_approved')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'product_id']); // 1 user = 1 ulasan per produk
        });
    }
```

📄 `database/migrations/xxxx_xx_xx_xxxxxx_create_banners_table.php` → ganti method `up()`:

```php
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('image');
            $table->string('link')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }
```

### 5.3 Jalankan migration

```bash
php artisan migrate
```

Cek hasilnya dengan `php artisan migrate:status`: semua (29 file) harus berstatus **Ran**. Di HeidiSQL/phpMyAdmin, database `larashop` kini berisi **32 tabel** (31 tabel + tabel `migrations`). Untuk menguji, migration bisa di-*rollback*:

```bash
php artisan migrate:rollback   # membatalkan batch terakhir
php artisan migrate            # jalankan lagi
```

## Langkah 6: Enum, Trait, Helper & Config

### 6.1 Enum status pesanan

PHP Enum membuat status pesanan lebih aman (tidak ada salah ketik `"payed"` vs `"paid"`) dan bisa memiliki method sendiri.

```bash
php artisan make:enum Enums/OrderStatus --string
```

📄 **`app/Enums/OrderStatus.php`**

```php
<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pembayaran',
            self::Paid => 'Sudah Dibayar',
            self::Processing => 'Diproses',
            self::Shipped => 'Dikirim',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Class warna Tailwind untuk badge status.
     */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::Paid => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::Processing => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            self::Shipped => 'bg-violet-50 text-violet-700 ring-violet-600/20',
            self::Completed => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Cancelled => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        };
    }

    /**
     * Status berikutnya yang boleh dipilih admin secara manual.
     * (Pending -> Paid hanya terjadi lewat verifikasi pembayaran.)
     *
     * @return array<int, self>
     */
    public function nextStatuses(): array
    {
        return match ($this) {
            self::Pending => [self::Cancelled],
            self::Paid => [self::Processing, self::Cancelled],
            self::Processing => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Completed],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->nextStatuses(), true);
    }
}
```

### 6.2 Trait slug otomatis

Trait ini dipakai oleh `Category`, `Brand`, `Tag`, dan `Product`. Setiap kali model disimpan, slug dibuat otomatis dari kolom `name`.

```bash
php artisan make:trait Models/Concerns/HasSlug
```

📄 **`app/Models/Concerns/HasSlug.php`**

```php
<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Membuat slug unik otomatis dari kolom "name" setiap kali model disimpan.
 * Contoh: "Kaos Polos" -> "kaos-polos", jika sudah ada -> "kaos-polos-2".
 */
trait HasSlug
{
    protected static function bootHasSlug(): void
    {
        static::saving(function ($model) {
            if ($model->isDirty('name') || blank($model->slug)) {
                $model->slug = static::generateUniqueSlug($model->name, $model->getKey());
            }
        });
    }

    protected static function generateUniqueSlug(string $name, mixed $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
```

### 6.3 Helper format Rupiah

Buat file baru **`app/helpers.php`**:

📄 **`app/helpers.php`**

```php
<?php

if (! function_exists('rupiah')) {
    /**
     * Format angka menjadi Rupiah. Contoh: rupiah(150000) => "Rp 150.000"
     */
    function rupiah(int|float|null $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }
}
```

Daftarkan helper di **`composer.json`** pada bagian `autoload`, tambahkan key `"files"`:

```json
"autoload": {
    "psr-4": {
        "App\\": "app/",
        "Database\\Factories\\": "database/factories/",
        "Database\\Seeders\\": "database/seeders/"
    },
    "files": [
        "app/helpers.php"
    ]
},
```

Lalu jalankan:

```bash
composer dump-autoload
```

### 6.4 File konfigurasi toko

```bash
php artisan make:config shop
```

📄 **`config/shop.php`**

```php
<?php

return [

    // URL aplikasi React (dipakai untuk link reset password & redirect verifikasi email customer)
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5183'),

    // Batas waktu pembayaran (menit) sebelum pesanan otomatis dibatalkan oleh Queue Job
    'payment_deadline_minutes' => (int) env('ORDER_PAYMENT_DEADLINE_MINUTES', 1440),

    // Produk dianggap "stok menipis" jika stok <= angka ini
    'low_stock_threshold' => 5,

    // Rekening tujuan transfer (ditampilkan di aplikasi React)
    'bank_accounts' => [
        ['bank' => 'BCA', 'number' => '1234567890', 'name' => 'PT LaraShop Indonesia'],
        ['bank' => 'Mandiri', 'number' => '1370012345678', 'name' => 'PT LaraShop Indonesia'],
    ],

];
```

> 💡 Nilai config diambil dengan `config('shop.frontend_url')`. Jangan memanggil `env()` langsung di luar folder `config/`, karena akan bernilai `null` saat config di-*cache*.

## Langkah 7: Model & Relasi Eloquent

Laravel 13 memperkenalkan gaya baru menulis konfigurasi model dengan **PHP Attribute**, misalnya `#[Fillable([...])]` dan `#[Hidden([...])]` sebagai pengganti properti `$fillable` dan `$hidden` (cara lama tetap bisa dipakai). *Local scope* juga ditulis dengan attribute `#[Scope]`.

> 📘 **Cara membaca relasi:**
> - `hasOne` / `hasMany` ditulis di tabel **induk** (yang *tidak* menyimpan foreign key).
> - `belongsTo` ditulis di tabel **anak** (yang menyimpan foreign key, misal `products.category_id`).
> - `belongsToMany` dipakai untuk Many-to-Many melalui **tabel pivot**.

### 7.1 Role & User

📄 **`app/Models/Role.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description'])]
class Role extends Model
{
    public const ADMIN = 'admin';
    public const STAFF = 'staff';
    public const CUSTOMER = 'customer';

    // One-to-Many: satu role dimiliki banyak user
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
```

📄 **`app/Models/User.php`**

```php
<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['role_id', 'name', 'email', 'phone', 'avatar', 'is_active', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /* ======================== RELASI ======================== */

    // Many-to-One (kebalikan dari Role hasMany User)
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    // One-to-One
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    // One-to-One
    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    // One-to-Many
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    // Many-to-Many: produk favorit (tabel pivot "wishlists")
    public function wishlist(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'wishlists')->withTimestamps();
    }

    // Many-to-Many: kupon yang pernah dipakai (tabel pivot "coupon_user")
    public function usedCoupons(): BelongsToMany
    {
        return $this->belongsToMany(Coupon::class)->withPivot('order_id')->withTimestamps();
    }

    /* ======================== HELPER ROLE ======================== */

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role?->slug, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN);
    }

    public function isStaff(): bool
    {
        return $this->hasRole(Role::STAFF);
    }

    public function isCustomer(): bool
    {
        return $this->hasRole(Role::CUSTOMER);
    }

    /* ======================== ACCESSOR ======================== */

    // Dipanggil dengan $user->avatar_url
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn () => $this->avatar
            ? Storage::disk('public')->url($this->avatar)
            : 'https://ui-avatars.com/api/?background=6366f1&color=fff&name='.urlencode($this->name));
    }
}
```

> 📘 `implements MustVerifyEmail` membuat Laravel otomatis mengirim email verifikasi saat event `Registered` dipicu. `HasApiTokens` (Sanctum) memberi method `createToken()` untuk API.

📄 **`app/Models/Profile.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'gender', 'birth_date', 'bio'])]
class Profile extends Model
{
    /** @use HasFactory<\Database\Factories\ProfileFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['birth_date' => 'date'];
    }

    // One-to-One (kebalikan dari User hasOne Profile)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

📄 **`app/Models/Address.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id', 'label', 'recipient_name', 'phone', 'province',
    'city', 'district', 'postal_code', 'full_address', 'is_default',
])]
class Address extends Model
{
    /** @use HasFactory<\Database\Factories\AddressFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Alamat lengkap dalam satu baris, dipakai sebagai snapshot di pesanan
    protected function fullText(): Attribute
    {
        return Attribute::get(fn () => "{$this->full_address}, Kec. {$this->district}, {$this->city}, {$this->province} {$this->postal_code}");
    }
}
```

### 7.2 Katalog

📄 **`app/Models/Category.php`**

```php
<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'description', 'image', 'is_active'])]
class Category extends Model
{
    /** @use HasFactory<\Database\Factories\CategoryFactory> */
    use HasFactory, HasSlug;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    // One-to-Many
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    // Local scope, dipakai: Category::active()->get()
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->image
            ? Storage::disk('public')->url($this->image)
            : "https://picsum.photos/seed/category-{$this->slug}/400/400");
    }
}
```

📄 **`app/Models/Brand.php`**

```php
<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'logo', 'description'])]
class Brand extends Model
{
    /** @use HasFactory<\Database\Factories\BrandFactory> */
    use HasFactory, HasSlug;

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->logo
            ? Storage::disk('public')->url($this->logo)
            : 'https://placehold.co/200x200/f1f5f9/475569?text='.urlencode($this->name));
    }
}
```

📄 **`app/Models/Tag.php`**

```php
<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name'])]
class Tag extends Model
{
    /** @use HasFactory<\Database\Factories\TagFactory> */
    use HasFactory, HasSlug;

    // Many-to-Many (tabel pivot "product_tag")
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }
}
```

📄 **`app/Models/Product.php`**

```php
<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'category_id', 'brand_id', 'name', 'sku', 'description', 'price',
    'stock', 'weight', 'thumbnail', 'is_active', 'is_featured',
])]
class Product extends Model
{
    /** @use HasFactory<\Database\Factories\ProductFactory> */
    use HasFactory, HasSlug;

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'stock' => 'integer',
            'weight' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    /* ======================== RELASI ======================== */

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    // One-to-Many: galeri foto produk
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    // Many-to-Many (tabel pivot "product_tag")
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    // Many-to-Many: user yang menyimpan produk ini ke wishlist
    public function wishlistedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'wishlists')->withTimestamps();
    }

    /* ======================== SCOPE ======================== */

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    #[Scope]
    protected function lowStock(Builder $query): void
    {
        $query->where('stock', '<=', config('shop.low_stock_threshold'));
    }

    /**
     * Filter katalog: ?search=&category=&brand=&tag=&min_price=&max_price=
     */
    #[Scope]
    protected function applyFilters(Builder $query, array $filters): void
    {
        $query
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%"));
            })
            ->when($filters['category'] ?? null, fn ($query, $slug) => $query->whereHas('category', fn ($q) => $q->where('slug', $slug)))
            ->when($filters['brand'] ?? null, fn ($query, $slug) => $query->whereHas('brand', fn ($q) => $q->where('slug', $slug)))
            ->when($filters['tag'] ?? null, fn ($query, $slug) => $query->whereHas('tags', fn ($q) => $q->where('slug', $slug)))
            ->when($filters['min_price'] ?? null, fn ($query, $min) => $query->where('price', '>=', (int) $min))
            ->when($filters['max_price'] ?? null, fn ($query, $max) => $query->where('price', '<=', (int) $max));
    }

    /* ======================== ACCESSOR ======================== */

    protected function thumbnailUrl(): Attribute
    {
        return Attribute::get(fn () => $this->thumbnail
            ? Storage::disk('public')->url($this->thumbnail)
            : "https://picsum.photos/seed/{$this->slug}/600/600");
    }
}
```

📄 **`app/Models/ProductImage.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['product_id', 'path', 'sort_order'])]
class ProductImage extends Model
{
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected function url(): Attribute
    {
        return Attribute::get(fn () => Storage::disk('public')->url($this->path));
    }
}
```

> 💡 Accessor `thumbnail_url` menampilkan gambar dari `picsum.photos` jika produk belum memiliki foto, sehingga data hasil seeder tetap terlihat menarik.

### 7.3 Keranjang, Kurir & Kupon

📄 **`app/Models/Cart.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id'])]
class Cart extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // One-to-Many
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    // Many-to-Many lewat tabel "cart_items" + kolom tambahan "quantity" di pivot
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'cart_items')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function subtotal(): int
    {
        return $this->items->sum(fn (CartItem $item) => $item->product->price * $item->quantity);
    }
}
```

📄 **`app/Models/CartItem.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['cart_id', 'product_id', 'quantity'])]
class CartItem extends Model
{
    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
```

📄 **`app/Models/Courier.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'code', 'service', 'cost', 'estimate', 'is_active'])]
class Courier extends Model
{
    /** @use HasFactory<\Database\Factories\CourierFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['cost' => 'integer', 'is_active' => 'boolean'];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
```

📄 **`app/Models/Coupon.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'description', 'type', 'value', 'min_purchase',
    'max_discount', 'usage_limit', 'starts_at', 'expires_at', 'is_active',
])]
class Coupon extends Model
{
    /** @use HasFactory<\Database\Factories\CouponFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'min_purchase' => 'integer',
            'max_discount' => 'integer',
            'usage_limit' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    // Many-to-Many: user yang sudah memakai kupon ini
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('order_id')->withTimestamps();
    }

    /**
     * Cek apakah kupon boleh dipakai. Return pesan error, atau null jika valid.
     */
    public function validateFor(User $user, int $subtotal): ?string
    {
        return match (true) {
            ! $this->is_active => 'Kupon tidak aktif.',
            $this->starts_at?->isFuture() === true => 'Kupon belum bisa digunakan.',
            $this->expires_at?->isPast() === true => 'Kupon sudah kedaluwarsa.',
            $this->usage_limit !== null && $this->users()->count() >= $this->usage_limit => 'Kuota kupon sudah habis.',
            $this->users()->whereKey($user->id)->exists() => 'Anda sudah pernah memakai kupon ini.',
            $subtotal < $this->min_purchase => 'Minimal belanja '.rupiah($this->min_purchase).' untuk memakai kupon ini.',
            default => null,
        };
    }

    public function calculateDiscount(int $subtotal): int
    {
        if ($this->type === 'percent') {
            $discount = intdiv($subtotal * $this->value, 100);

            return $this->max_discount ? min($discount, $this->max_discount) : $discount;
        }

        return min($this->value, $subtotal);
    }
}
```

### 7.4 Pesanan

📄 **`app/Models/Order.php`**

```php
<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'invoice_number', 'user_id', 'courier_id', 'coupon_id', 'recipient_name', 'phone',
    'shipping_address', 'subtotal', 'discount', 'shipping_cost', 'total', 'status', 'notes', 'paid_at',
])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class, // Enum casting
            'subtotal' => 'integer',
            'discount' => 'integer',
            'shipping_cost' => 'integer',
            'total' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    /* ======================== RELASI ======================== */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    // One-to-One
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    // One-to-One
    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('id');
    }

    /* ======================== HELPER ======================== */

    public static function generateInvoiceNumber(): string
    {
        return 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
    }

    public function isPending(): bool
    {
        return $this->status === OrderStatus::Pending;
    }
}
```

📄 **`app/Models/OrderItem.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'product_id', 'product_name', 'price', 'quantity', 'subtotal'])]
class OrderItem extends Model
{
    protected function casts(): array
    {
        return ['price' => 'integer', 'quantity' => 'integer', 'subtotal' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
```

📄 **`app/Models/Payment.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'order_id', 'method', 'bank_name', 'account_name', 'amount',
    'proof', 'status', 'verified_by', 'verified_at',
])]
class Payment extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'integer', 'verified_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    // Admin/staff yang memverifikasi pembayaran
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    protected function proofUrl(): Attribute
    {
        return Attribute::get(fn () => $this->proof ? Storage::disk('public')->url($this->proof) : null);
    }
}
```

📄 **`app/Models/Shipment.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'tracking_number', 'shipped_at', 'delivered_at'])]
class Shipment extends Model
{
    protected function casts(): array
    {
        return ['shipped_at' => 'datetime', 'delivered_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
```

📄 **`app/Models/OrderStatusHistory.php`**

```php
<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'user_id', 'status', 'note'])]
class OrderStatusHistory extends Model
{
    protected function casts(): array
    {
        return ['status' => OrderStatus::class];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

### 7.5 Ulasan & Banner

📄 **`app/Models/Review.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'product_id', 'rating', 'comment', 'is_approved'])]
class Review extends Model
{
    /** @use HasFactory<\Database\Factories\ReviewFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['rating' => 'integer', 'is_approved' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where('is_approved', true);
    }
}
```

📄 **`app/Models/Banner.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['title', 'subtitle', 'image', 'link', 'sort_order', 'is_active'])]
class Banner extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    // Mendukung path file upload maupun URL gambar eksternal (dipakai seeder)
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => str_starts_with($this->image, 'http')
            ? $this->image
            : Storage::disk('public')->url($this->image));
    }
}
```

## Langkah 8: Factory & Seeder

Factory membuat data palsu dalam jumlah banyak, sedangkan Seeder mengisi database dengan data awal (akun login, kategori, produk, pesanan contoh).

### 8.1 Factory

File factory sudah dibuat oleh perintah `-f` di Langkah 5. Ganti isinya:

📄 **`database/factories/UserFactory.php`**

```php
<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('08##########'),
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->withRole(Role::ADMIN);
    }

    public function staff(): static
    {
        return $this->withRole(Role::STAFF);
    }

    public function customer(): static
    {
        return $this->withRole(Role::CUSTOMER);
    }

    protected function withRole(string $slug): static
    {
        return $this->state(fn (array $attributes) => [
            'role_id' => Role::where('slug', $slug)->value('id'),
        ]);
    }
}
```

> 📘 Method `admin()`, `staff()`, `customer()` disebut **factory state**. Contoh pemakaian: `User::factory()->admin()->create()`.

📄 **`database/factories/ProfileFactory.php`**

```php
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Profile>
 */
class ProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'gender' => fake()->randomElement(['male', 'female']),
            'birth_date' => fake()->dateTimeBetween('-45 years', '-17 years'),
            'bio' => fake()->sentence(12),
        ];
    }
}
```

📄 **`database/factories/AddressFactory.php`**

```php
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Address>
 */
class AddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'label' => fake()->randomElement(['Rumah', 'Kantor', 'Kos']),
            'recipient_name' => fake()->name(),
            'phone' => fake()->numerify('08##########'),
            'province' => fake()->state(),
            'city' => fake()->city(),
            'district' => fake()->streetName(),
            'postal_code' => fake()->postcode(),
            'full_address' => fake()->streetAddress(),
            'is_default' => false,
        ];
    }

    public function default(): static
    {
        return $this->state(fn (array $attributes) => ['is_default' => true]);
    }
}
```

📄 **`database/factories/CategoryFactory.php`**

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ucwords(fake()->unique()->words(2, true)),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
```

📄 **`database/factories/BrandFactory.php`**

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Brand>
 */
class BrandFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'description' => fake()->sentence(),
        ];
    }
}
```

📄 **`database/factories/TagFactory.php`**

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Tag>
 */
class TagFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->word()),
        ];
    }
}
```

📄 **`database/factories/ProductFactory.php`**

```php
<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
            'name' => ucwords(fake()->words(3, true)),
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####-??')),
            'description' => fake()->paragraphs(3, true),
            'price' => fake()->numberBetween(15, 900) * 1000,
            'stock' => fake()->numberBetween(0, 80),
            'weight' => fake()->numberBetween(100, 3000),
            'is_active' => true,
            'is_featured' => fake()->boolean(25),
        ];
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => ['is_featured' => true]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => ['stock' => 0]);
    }
}
```

📄 **`database/factories/CourierFactory.php`**

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Courier>
 */
class CourierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'code' => fake()->unique()->slug(2),
            'service' => fake()->randomElement(['REG', 'YES', 'EZ', 'ECO']),
            'cost' => fake()->numberBetween(8, 30) * 1000,
            'estimate' => fake()->numberBetween(1, 3).'-'.fake()->numberBetween(4, 6).' hari',
            'is_active' => true,
        ];
    }
}
```

📄 **`database/factories/CouponFactory.php`**

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Coupon>
 */
class CouponFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('PROMO##??')),
            'description' => fake()->sentence(),
            'type' => 'fixed',
            'value' => fake()->randomElement([10000, 15000, 20000, 25000]),
            'min_purchase' => 50000,
            'max_discount' => null,
            'usage_limit' => 100,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addMonth(),
            'is_active' => true,
        ];
    }

    public function percent(int $value = 10, ?int $maxDiscount = 50000): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'percent',
            'value' => $value,
            'max_discount' => $maxDiscount,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_at' => now()->subMonths(2),
            'expires_at' => now()->subMonth(),
        ]);
    }
}
```

📄 **`database/factories/ReviewFactory.php`**

```php
<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Review>
 */
class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'product_id' => Product::factory(),
            'rating' => fake()->randomElement([3, 4, 4, 5, 5, 5]),
            'comment' => fake()->randomElement([
                'Barang sesuai deskripsi, pengiriman cepat!',
                'Kualitas bagus untuk harga segini. Recommended.',
                'Packing rapi dan aman, seller responsif.',
                'Lumayan, sesuai ekspektasi.',
                'Mantap, bakal order lagi.',
            ]),
            'is_approved' => true,
        ];
    }
}
```

### 8.2 Seeder

Buat file seeder:

```bash
php artisan make:seeder RoleSeeder
php artisan make:seeder UserSeeder
php artisan make:seeder CatalogSeeder
php artisan make:seeder CourierSeeder
php artisan make:seeder CouponSeeder
php artisan make:seeder BannerSeeder
php artisan make:seeder OrderSeeder
```

Ganti isi **`DatabaseSeeder.php`**:

📄 **`database/seeders/DatabaseSeeder.php`**

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Catatan: trait WithoutModelEvents sengaja DIHAPUS karena kita butuh
     * event "saving" pada trait HasSlug untuk membuat slug otomatis.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            CatalogSeeder::class,
            CourierSeeder::class,
            CouponSeeder::class,
            BannerSeeder::class,
            OrderSeeder::class,
        ]);
    }
}
```

> ⚠️ **Penting:** `DatabaseSeeder` bawaan Laravel 13 memakai trait `WithoutModelEvents`. Trait itu **harus dihapus**, karena mematikan event `saving` sehingga slug dari trait `HasSlug` tidak terisi dan seeder gagal karena kolom `slug` kosong.

📄 **`database/seeders/RoleSeeder.php`**

```php
<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Administrator', 'slug' => Role::ADMIN, 'description' => 'Akses penuh ke seluruh fitur'],
            ['name' => 'Staff', 'slug' => Role::STAFF, 'description' => 'Mengelola katalog & pesanan'],
            ['name' => 'Customer', 'slug' => Role::CUSTOMER, 'description' => 'Pembeli di aplikasi toko'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['slug' => $role['slug']], $role);
        }
    }
}
```

📄 **`database/seeders/UserSeeder.php`**

```php
<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Akun tetap untuk login (password semua: "password")
        User::factory()->admin()->has(Profile::factory(), 'profile')->create([
            'name' => 'Admin LaraShop',
            'email' => 'admin@larashop.test',
        ]);

        User::factory()->staff()->has(Profile::factory(), 'profile')->create([
            'name' => 'Staff Gudang',
            'email' => 'staff@larashop.test',
        ]);

        User::factory()->customer()
            ->has(Profile::factory(), 'profile')
            ->has(Address::factory()->default()->state(['label' => 'Rumah', 'recipient_name' => 'Budi Santoso']), 'addresses')
            ->create([
                'name' => 'Budi Santoso',
                'email' => 'customer@larashop.test',
            ]);

        // 20 customer acak, masing-masing punya profil + 2 alamat
        User::factory(20)->customer()
            ->has(Profile::factory(), 'profile')
            ->has(Address::factory()->count(2), 'addresses')
            ->create();
    }
}
```

> 📘 `->has(Profile::factory(), 'profile')` membuat data relasi sekaligus. Argumen kedua (`'profile'`) adalah **nama method relasi** di model `User`.

📄 **`database/seeders/CatalogSeeder.php`**

```php
<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Elektronik' => ['Earbuds Bluetooth ANC', 'Power Bank 20000mAh', 'Smartwatch Fitness', 'Speaker Portable Mini', 'Keyboard Mechanical RGB', 'Mouse Wireless Silent'],
            'Fashion Pria' => ['Kemeja Flanel Kotak', 'Kaos Polos Cotton Combed', 'Celana Chino Slim Fit', 'Jaket Bomber Waterproof', 'Sneakers Canvas Classic', 'Topi Baseball Basic'],
            'Fashion Wanita' => ['Blouse Linen Oversize', 'Rok Plisket Panjang', 'Tote Bag Kanvas', 'Hijab Voal Premium', 'Cardigan Rajut Lembut', 'Flat Shoes Comfort'],
            'Rumah Tangga' => ['Rice Cooker Digital 1.8L', 'Blender Serbaguna', 'Set Pisau Dapur Stainless', 'Rak Sepatu Susun 5', 'Lampu Meja LED', 'Botol Minum 1 Liter'],
            'Olahraga' => ['Matras Yoga Anti Slip', 'Dumbbell Set 10kg', 'Sepatu Lari Ringan', 'Jersey Futsal Dry-Fit', 'Tali Skipping Speed', 'Tas Gym Duffel'],
            'Buku' => ['Belajar Laravel dari Nol', 'Clean Code Edisi Indonesia', 'Atomic Habits', 'Mahir JavaScript Modern', 'Desain UI/UX Praktis', 'Filosofi Teras'],
            'Spare Part Motor' => [
                'Busi Iridium Racing Motor',
                'Kampas Rem Cakram Depan Motor',
                'Oli Mesin Motor Matic 10W-40 0.8L',
                'Aki Kering Motor GTZ5S 12V 3.5Ah',
                'V-Belt & Roller Set CVT Motor Matic',
                'Filter Udara Motor Matic Injeksi',
                'Rantai & Gear Paket Motor Bebek',
                'Shockbreaker Belakang Motor 330mm',
            ],
            'Spare Part Mobil' => [
                'Filter Oli Mesin Mobil Universal',
                'Kampas Rem Depan Mobil (Brake Pads)',
                'Oli Mesin Mobil Full Synthetic 5W-30 4L',
                'Aki Kering Mobil Maintenance Free 12V 45Ah',
                'Wiper Blade Frameless Kaca Depan Mobil',
                'Filter Udara Mesin Mobil (Air Filter)',
                'Busi Mobil Iridium Long Life',
                'Kopling Set (Clutch Disc & Cover) Mobil',
            ],
        ];

        $brands = collect([
            'Nusantara', 'Arkana', 'Bumi Living', 'Kinetik',
            'Pustaka Kita', 'Lumina', 'Rimba', 'Sentosa',
            'Aspira', 'Federal Parts', 'Denso', 'Bosch', 'Astra Otoparts',
        ])
            ->map(fn ($name) => Brand::create([
                'name' => $name,
                'description' => "Produk original dari brand {$name}.",
            ]));

        $tags = collect(['Best Seller', 'Promo', 'Terbaru', 'Original', 'Eksklusif', 'Ramah Lingkungan'])
            ->map(fn ($name) => Tag::create(['name' => $name]));

        $categoryBrandMap = [
            'Spare Part Motor' => ['Aspira', 'Federal Parts', 'Denso', 'Bosch', 'Astra Otoparts'],
            'Spare Part Mobil' => ['Bosch', 'Denso', 'Astra Otoparts', 'Aspira', 'Federal Parts'],
            'Buku' => ['Pustaka Kita', 'Nusantara', 'Sentosa'],
            'Elektronik' => ['Lumina', 'Kinetik', 'Arkana', 'Bosch'],
            'Fashion Pria' => ['Nusantara', 'Arkana', 'Rimba'],
            'Fashion Wanita' => ['Nusantara', 'Arkana', 'Lumina'],
            'Rumah Tangga' => ['Bumi Living', 'Lumina', 'Sentosa'],
            'Olahraga' => ['Kinetik', 'Rimba', 'Nusantara'],
        ];

        foreach ($catalog as $categoryName => $productNames) {
            $catSlug = Str::slug($categoryName);
            $categoryImage = Storage::disk('public')->exists("categories/{$catSlug}.jpg")
                ? "categories/{$catSlug}.jpg"
                : null;

            $category = Category::create([
                'name' => $categoryName,
                'description' => "Koleksi produk {$categoryName} pilihan.",
                'image' => $categoryImage,
            ]);

            $matchedBrandNames = $categoryBrandMap[$categoryName] ?? null;
            $categoryBrands = $matchedBrandNames
                ? $brands->filter(fn (Brand $brand) => in_array($brand->name, $matchedBrandNames))
                : $brands;

            if ($categoryBrands->isEmpty()) {
                $categoryBrands = $brands;
            }

            foreach ($productNames as $productName) {
                $brand = $categoryBrands->random();

                $prodSlug = Str::slug($productName);
                $thumbnail = Storage::disk('public')->exists("products/{$prodSlug}.jpg")
                    ? "products/{$prodSlug}.jpg"
                    : null;

                $product = Product::factory()->create([
                    'category_id' => $category->id,
                    'brand_id' => $brand->id,
                    'name' => $productName,
                    'thumbnail' => $thumbnail,
                    'description' => "{$productName} dari {$brand->name} adalah pilihan tepat untuk kebutuhan {$categoryName} Anda.\n\n"
                        ."Dibuat dengan material berkualitas, nyaman digunakan sehari-hari, dan sudah melalui quality control sebelum dikirim.\n\n"
                        .'Garansi 7 hari tukar barang jika produk yang diterima tidak sesuai.',
                ]);

                // Many-to-Many: pasang 1-3 tag acak ke produk
                $product->tags()->attach($tags->random(rand(1, 3))->pluck('id'));
            }
        }
    }
}
```

📄 **`database/seeders/CourierSeeder.php`**

```php
<?php

namespace Database\Seeders;

use App\Models\Courier;
use Illuminate\Database\Seeder;

class CourierSeeder extends Seeder
{
    public function run(): void
    {
        $couriers = [
            ['name' => 'JNE', 'code' => 'jne-reg', 'service' => 'REG', 'cost' => 12000, 'estimate' => '2-3 hari'],
            ['name' => 'JNE', 'code' => 'jne-yes', 'service' => 'YES', 'cost' => 25000, 'estimate' => '1 hari'],
            ['name' => 'J&T Express', 'code' => 'jnt-ez', 'service' => 'EZ', 'cost' => 11000, 'estimate' => '2-4 hari'],
            ['name' => 'SiCepat', 'code' => 'sicepat-reg', 'service' => 'REG', 'cost' => 10000, 'estimate' => '2-3 hari'],
            ['name' => 'AnterAja', 'code' => 'anteraja-reg', 'service' => 'Reguler', 'cost' => 9000, 'estimate' => '3-5 hari'],
        ];

        foreach ($couriers as $courier) {
            Courier::create($courier);
        }
    }
}
```

📄 **`database/seeders/CouponSeeder.php`**

```php
<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::factory()->percent(10, 50000)->create([
            'code' => 'HEMAT10',
            'description' => 'Diskon 10% maksimal Rp 50.000, min. belanja Rp 100.000',
            'min_purchase' => 100000,
        ]);

        Coupon::factory()->create([
            'code' => 'DISKON25K',
            'description' => 'Potongan Rp 25.000, min. belanja Rp 150.000',
            'value' => 25000,
            'min_purchase' => 150000,
        ]);

        Coupon::factory()->expired()->create([
            'code' => 'KADALUARSA',
            'description' => 'Contoh kupon yang sudah kedaluwarsa',
        ]);
    }
}
```

📄 **`database/seeders/BannerSeeder.php`**

```php
<?php

namespace Database\Seeders;

use App\Models\Banner;
use Illuminate\Database\Seeder;

class BannerSeeder extends Seeder
{
    public function run(): void
    {
        $banners = [
            ['title' => 'Belanja Hemat Akhir Bulan', 'subtitle' => 'Pakai kupon HEMAT10 untuk diskon 10%', 'image' => 'https://picsum.photos/seed/banner-1/1600/600'],
            ['title' => 'Koleksi Elektronik Terbaru', 'subtitle' => 'Gadget pilihan dengan garansi resmi', 'image' => 'https://picsum.photos/seed/banner-2/1600/600'],
            ['title' => 'Gratis Ongkir Tanpa Drama', 'subtitle' => 'Potongan Rp 25.000 dengan kode DISKON25K', 'image' => 'https://picsum.photos/seed/banner-3/1600/600'],
        ];

        foreach ($banners as $index => $banner) {
            Banner::create($banner + ['link' => '/products', 'sort_order' => $index + 1]);
        }
    }
}
```

📄 **`database/seeders/OrderSeeder.php`**

```php
<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Courier;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Urutan perjalanan status pesanan normal.
     */
    private const FLOW = [
        OrderStatus::Pending,
        OrderStatus::Paid,
        OrderStatus::Processing,
        OrderStatus::Shipped,
        OrderStatus::Completed,
    ];

    public function run(): void
    {
        $customers = User::whereRelation('role', 'slug', Role::CUSTOMER)->with('addresses')->get();
        $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
        $products = Product::all();
        $couriers = Courier::all();

        // Status diberi bobot supaya data dashboard terlihat realistis
        $statusPool = ['completed', 'completed', 'completed', 'shipped', 'processing', 'paid', 'pending', 'cancelled'];

        foreach (range(1, 40) as $i) {
            $customer = $customers->random();
            $address = $customer->addresses->first();
            $courier = $couriers->random();
            $status = OrderStatus::from($statusPool[array_rand($statusPool)]);
            $createdAt = now()->subDays(rand(0, 13))->subHours(rand(0, 12));

            $lines = $products->random(rand(1, 3))->map(function (Product $product) {
                $qty = rand(1, 3);

                return [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $qty,
                    'subtotal' => $product->price * $qty,
                ];
            });

            $subtotal = $lines->sum('subtotal');

            $order = new Order([
                'invoice_number' => Order::generateInvoiceNumber(),
                'user_id' => $customer->id,
                'courier_id' => $courier->id,
                'recipient_name' => $address->recipient_name,
                'phone' => $address->phone,
                'shipping_address' => $address->full_text,
                'subtotal' => $subtotal,
                'shipping_cost' => $courier->cost,
                'total' => $subtotal + $courier->cost,
                'status' => $status,
                'paid_at' => in_array($status, [OrderStatus::Pending, OrderStatus::Cancelled]) ? null : $createdAt->copy()->addHours(2),
            ]);
            $order->created_at = $createdAt;
            $order->save();

            $order->items()->createMany($lines->all());

            $isPaid = $order->paid_at !== null;
            $order->payment()->create([
                'amount' => $order->total,
                'bank_name' => $isPaid ? 'BCA' : null,
                'account_name' => $isPaid ? $customer->name : null,
                'status' => $isPaid ? 'verified' : 'pending',
                'verified_by' => $isPaid ? $admin->id : null,
                'verified_at' => $order->paid_at,
            ]);

            $isShipped = in_array($status, [OrderStatus::Shipped, OrderStatus::Completed]);
            $order->shipment()->create([
                'tracking_number' => $isShipped ? 'RESI'.rand(100000000, 999999999) : null,
                'shipped_at' => $isShipped ? $createdAt->copy()->addDay() : null,
                'delivered_at' => $status === OrderStatus::Completed ? $createdAt->copy()->addDays(3) : null,
            ]);

            // Riwayat status (One-to-Many)
            $path = $status === OrderStatus::Cancelled
                ? [OrderStatus::Pending, OrderStatus::Cancelled]
                : array_slice(self::FLOW, 0, array_search($status, self::FLOW, true) + 1);

            foreach ($path as $step => $historyStatus) {
                $order->histories()->create([
                    'status' => $historyStatus,
                    'user_id' => $step === 0 ? $customer->id : $admin->id,
                    'note' => $step === 0 ? 'Pesanan dibuat' : 'Status diubah menjadi '.$historyStatus->label(),
                ]);
            }

            // Pesanan selesai -> customer memberi ulasan
            if ($status === OrderStatus::Completed) {
                foreach ($lines as $line) {
                    $alreadyReviewed = Review::where('user_id', $customer->id)
                        ->where('product_id', $line['product_id'])
                        ->exists();

                    if (! $alreadyReviewed) {
                        Review::factory()->create([
                            'user_id' => $customer->id,
                            'product_id' => $line['product_id'],
                        ]);
                    }
                }
            }
        }
    }
}
```

### 8.3 Jalankan seeder

```bash
php artisan migrate:fresh --seed
```

**Akun untuk login** (password semua: `password`):

| Role | Email | Dipakai di |
|---|---|---|
| Admin | `admin@larashop.test` | Panel Admin & aplikasi React |
| Staff | `staff@larashop.test` | Panel Admin |
| Customer | `customer@larashop.test` | Aplikasi React |

**Kupon yang tersedia:** `HEMAT10` (diskon 10%, maks Rp 50.000, min. belanja Rp 100.000), `DISKON25K` (potongan Rp 25.000, min. belanja Rp 150.000), dan `KADALUARSA` (contoh kupon yang sudah tidak berlaku).

### ✅ Checkpoint: Uji relasi dengan Tinker

```bash
php artisan tinker
```

```php
$user = App\Models\User::where('email', 'customer@larashop.test')->first();
$user->role->name;                 // "Customer"             (belongsTo)
$user->profile->gender;            // "male" / "female"     (hasOne)
$user->addresses->count();         // 1                      (hasMany)

$product = App\Models\Product::with('category', 'tags')->first();
$product->category->name;          // "Elektronik"           (belongsTo)
$product->tags->pluck('name');     // contoh: ["Promo"]    (belongsToMany)

$order = App\Models\Order::first();
$order->status->label();           // contoh: "Selesai"     (Enum casting)
$order->payment->status;           // contoh: "verified"    (hasOne)
$order->items->sum('subtotal');    //                        (hasMany)
```

Ketik `exit` untuk keluar dari Tinker.

## Langkah 9: Middleware

Middleware adalah "penjaga pintu" yang dijalankan **sebelum** request sampai ke controller. Kita membuat 2 middleware sendiri:

| Middleware | Alias | Fungsi |
|---|---|---|
| `EnsureUserHasRole` | `role` | Hanya role tertentu yang boleh lewat, contoh `role:admin,staff` |
| `EnsureUserIsActive` | `active` | Menolak user yang dinonaktifkan / belum disetujui admin |

```bash
php artisan make:middleware EnsureUserHasRole
php artisan make:middleware EnsureUserIsActive
```

📄 **`app/Http/Middleware/EnsureUserHasRole.php`**

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Contoh pemakaian di route: ->middleware('role:admin,staff')
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user()?->hasRole(...$roles)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
```

> 📘 Parameter setelah titik dua (`role:admin,staff`) diterima sebagai argumen `...$roles`.

📄 **`app/Http/Middleware/EnsureUserIsActive.php`**

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Tolak user yang dinonaktifkan / belum disetujui admin.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            // Request dari API (React) -> balas JSON
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Akun Anda tidak aktif. Silakan hubungi administrator.',
                ], 403);
            }

            // Request dari browser (Blade) -> logout paksa
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda belum aktif / dinonaktifkan. Hubungi administrator.',
            ]);
        }

        return $next($request);
    }
}
```

Sejak Laravel 11, middleware **didaftarkan di `bootstrap/app.php`** (tidak ada lagi `Kernel.php`). Ganti seluruh isinya:

📄 **`bootstrap/app.php`**

```php
<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Daftarkan alias middleware buatan sendiri
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'active' => EnsureUserIsActive::class,
        ]);

        // Tamu yang akses halaman "auth" diarahkan ke login,
        // user yang sudah login & akses halaman "guest" diarahkan ke dashboard
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
```

> 📘 `shouldRenderJsonWhen(...)` (sudah ada di skeleton Laravel 13) membuat semua error di URL `api/*` dikembalikan dalam format JSON, misalnya `{"message": "Unauthenticated."}` dengan status 401.

## Langkah 10: Gate & Policy

| | **Gate** | **Policy** |
|---|---|---|
| Bentuk | Closure di `AppServiceProvider` | Class di `app/Policies` |
| Cocok untuk | Aturan umum yang tidak terkait model tertentu | Aturan untuk satu model (CRUD) |
| Contoh di proyek | `access-admin`, `manage-marketing` | `ProductPolicy@delete`, `OrderPolicy@pay` |
| Cara cek | `Gate::allows('manage-marketing')`, `@can('manage-marketing')`, middleware `can:manage-marketing` | `Gate::authorize('delete', $product)`, `@can('delete', $product)`, `$user->can('pay', $order)` |

### 10.1 Gate (+ kustomisasi email autentikasi)

Ganti isi **`app/Providers/AppServiceProvider.php`**:

📄 **`app/Providers/AppServiceProvider.php`**

```php
<?php

namespace App\Providers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->defineGates();
        $this->customizeAuthEmails();
    }

    /**
     * Gate = otorisasi sederhana berbasis closure (tidak terikat ke model tertentu).
     * Policy (folder app/Policies) = otorisasi yang terikat ke sebuah model.
     */
    protected function defineGates(): void
    {
        // Boleh membuka panel admin: admin & staff
        Gate::define('access-admin', fn (User $user) => $user->hasRole(Role::ADMIN, Role::STAFF));

        // Kupon & Banner hanya untuk admin
        Gate::define('manage-marketing', fn (User $user) => $user->isAdmin());
    }

    /**
     * Ubah isi email verifikasi & reset password ke Bahasa Indonesia.
     */
    protected function customizeAuthEmails(): void
    {
        VerifyEmail::toMailUsing(fn (User $user, string $url) => (new MailMessage)
            ->subject('Verifikasi Alamat Email')
            ->greeting("Halo, {$user->name}!")
            ->line('Klik tombol di bawah untuk memverifikasi alamat email Anda.')
            ->action('Verifikasi Email', $url)
            ->line('Abaikan email ini jika Anda tidak merasa mendaftar.'));

        ResetPassword::toMailUsing(function (User $user, string $token) {
            // Customer reset password di aplikasi React, admin/staff di halaman Blade
            $url = $user->isCustomer()
                ? config('shop.frontend_url')."/reset-password?token={$token}&email=".urlencode($user->email)
                : route('password.reset', ['token' => $token, 'email' => $user->email]);

            return (new MailMessage)
                ->subject('Reset Password')
                ->greeting("Halo, {$user->name}!")
                ->line('Kami menerima permintaan reset password untuk akun Anda.')
                ->action('Reset Password', $url)
                ->line('Link ini berlaku selama 60 menit. Abaikan jika Anda tidak meminta reset password.');
        });
    }
}
```

> 💡 `ResetPassword::toMailUsing()` membuat link reset password berbeda per role: customer diarahkan ke aplikasi **React**, sedangkan admin/staff ke halaman **Blade**.

### 10.2 Policy

```bash
php artisan make:policy ProductPolicy --model=Product
php artisan make:policy OrderPolicy --model=Order
php artisan make:policy UserPolicy --model=User
php artisan make:policy ReviewPolicy --model=Review
php artisan make:policy AddressPolicy --model=Address
```

Laravel otomatis menghubungkan `ProductPolicy` dengan model `Product` berdasarkan **konvensi nama** (*policy auto-discovery*), jadi tidak perlu didaftarkan manual. Ganti isi setiap file:

📄 **`app/Policies/ProductPolicy.php`**

```php
<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\Role;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF);
    }

    public function update(User $user, Product $product): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF);
    }

    // Hanya admin yang boleh menghapus produk
    public function delete(User $user, Product $product): bool
    {
        return $user->isAdmin();
    }
}
```

📄 **`app/Policies/OrderPolicy.php`**

```php
<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;

class OrderPolicy
{
    // Melihat daftar semua pesanan (panel admin)
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF);
    }

    // Admin/staff boleh melihat semua, customer hanya pesanan miliknya
    public function view(User $user, Order $order): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF) || $order->user_id === $user->id;
    }

    // Mengubah status & verifikasi pembayaran (panel admin)
    public function update(User $user, Order $order): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF);
    }

    // Customer upload bukti bayar
    public function pay(User $user, Order $order): bool
    {
        return $order->user_id === $user->id
            && $order->isPending()
            && $order->payment?->status !== 'verified';
    }

    // Customer membatalkan pesanan (hanya saat belum dibayar)
    public function cancel(User $user, Order $order): bool
    {
        return $order->user_id === $user->id && $order->isPending();
    }

    // Customer konfirmasi pesanan diterima
    public function complete(User $user, Order $order): bool
    {
        return $order->user_id === $user->id && $order->status === OrderStatus::Shipped;
    }
}
```

📄 **`app/Policies/UserPolicy.php`**

```php
<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    // Admin tidak boleh menghapus akunnya sendiri
    public function delete(User $user, User $model): bool
    {
        return $user->isAdmin() && $user->id !== $model->id;
    }
}
```

📄 **`app/Policies/ReviewPolicy.php`**

```php
<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Product;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ReviewPolicy
{
    /**
     * Customer hanya boleh mengulas produk yang SUDAH dibeli (pesanan selesai)
     * dan belum pernah diulas sebelumnya.
     */
    public function create(User $user, Product $product): Response
    {
        $hasPurchased = $user->orders()
            ->where('status', OrderStatus::Completed)
            ->whereHas('items', fn ($query) => $query->where('product_id', $product->id))
            ->exists();

        if (! $hasPurchased) {
            return Response::deny('Anda hanya bisa mengulas produk dari pesanan yang sudah selesai.');
        }

        if ($user->reviews()->where('product_id', $product->id)->exists()) {
            return Response::deny('Anda sudah memberikan ulasan untuk produk ini.');
        }

        return Response::allow();
    }

    // Moderasi ulasan di panel admin
    public function update(User $user, Review $review): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF);
    }

    public function delete(User $user, Review $review): bool
    {
        return $user->hasRole(Role::ADMIN, Role::STAFF);
    }
}
```

> 📘 `Response::deny('pesan')` mengembalikan pesan khusus. Di API, pesan ini akan muncul sebagai `{"message": "..."}` dengan status **403**.

📄 **`app/Policies/AddressPolicy.php`**

```php
<?php

namespace App\Policies;

use App\Models\Address;
use App\Models\User;

class AddressPolicy
{
    public function view(User $user, Address $address): bool
    {
        return $address->user_id === $user->id;
    }

    public function update(User $user, Address $address): bool
    {
        return $address->user_id === $user->id;
    }

    public function delete(User $user, Address $address): bool
    {
        return $address->user_id === $user->id;
    }
}
```

## Langkah 11: Service Layer (Logika Pesanan)

Logika checkout cukup panjang (cek stok, kupon, buat pesanan, kurangi stok, kosongkan keranjang). Agar controller tetap ringkas dan logika bisa dipakai ulang oleh **Controller Admin, Controller API, dan Queue Job**, kita taruh di sebuah *Service class*.

```bash
php artisan make:class Services/OrderService
```

📄 **`app/Services/OrderService.php`**

```php
<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Jobs\CancelUnpaidOrder;
use App\Jobs\SendOrderInvoice;
use App\Jobs\SendOrderStatusUpdate;
use App\Models\Coupon;
use App\Models\Courier;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Semua logika bisnis pesanan dikumpulkan di sini supaya bisa dipakai ulang
 * oleh Controller Admin (Blade), Controller API (React), dan Queue Job.
 */
class OrderService
{
    /**
     * Ubah isi keranjang menjadi pesanan.
     *
     * @param  array{address_id:int, courier_id:int, coupon_code?:string|null, notes?:string|null}  $data
     */
    public function checkout(User $user, array $data): Order
    {
        $cart = $user->cart()->with('items.product')->first();

        if (! $cart || $cart->items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Keranjang belanja masih kosong.']);
        }

        $address = $user->addresses()->findOrFail($data['address_id']);
        $courier = Courier::active()->findOrFail($data['courier_id']);

        // DB::transaction: jika ada 1 query gagal, semua perubahan dibatalkan (rollback)
        $order = DB::transaction(function () use ($user, $cart, $address, $courier, $data) {
            $subtotal = 0;

            foreach ($cart->items as $item) {
                // lockForUpdate: kunci baris produk agar stok tidak "rebutan" saat checkout bersamaan
                $product = Product::lockForUpdate()->find($item->product_id);

                if (! $product?->is_active || $product->stock < $item->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => "Stok produk {$item->product->name} tidak mencukupi.",
                    ]);
                }

                $subtotal += $product->price * $item->quantity;
            }

            [$coupon, $discount] = $this->resolveCoupon($user, $data['coupon_code'] ?? null, $subtotal);

            $order = $user->orders()->create([
                'invoice_number' => Order::generateInvoiceNumber(),
                'courier_id' => $courier->id,
                'coupon_id' => $coupon?->id,
                'recipient_name' => $address->recipient_name,
                'phone' => $address->phone,
                'shipping_address' => $address->full_text,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping_cost' => $courier->cost,
                'total' => $subtotal - $discount + $courier->cost,
                'status' => OrderStatus::Pending,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($cart->items as $item) {
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'product_name' => $item->product->name,
                    'price' => $item->product->price,
                    'quantity' => $item->quantity,
                    'subtotal' => $item->product->price * $item->quantity,
                ]);

                $item->product->decrement('stock', $item->quantity);
            }

            $order->payment()->create(['amount' => $order->total]);
            $order->shipment()->create();
            $order->histories()->create([
                'status' => OrderStatus::Pending,
                'user_id' => $user->id,
                'note' => 'Pesanan dibuat',
            ]);

            // Catat pemakaian kupon di tabel pivot coupon_user
            $coupon?->users()->attach($user->id, ['order_id' => $order->id]);

            $cart->items()->delete();

            return $order;
        });

        // ===== QUEUE JOB =====
        // 1) Kirim email invoice di background (user tidak perlu menunggu email terkirim)
        SendOrderInvoice::dispatch($order);

        // 2) Jadwalkan pembatalan otomatis jika tidak dibayar sampai batas waktu
        CancelUnpaidOrder::dispatch($order)
            ->delay(now()->addMinutes(config('shop.payment_deadline_minutes')));

        return $order;
    }

    /**
     * Validasi kode kupon. Return [Coupon|null, int $discount].
     */
    public function resolveCoupon(User $user, ?string $code, int $subtotal): array
    {
        if (blank($code)) {
            return [null, 0];
        }

        $coupon = Coupon::where('code', strtoupper($code))->first();
        $error = $coupon ? $coupon->validateFor($user, $subtotal) : 'Kode kupon tidak ditemukan.';

        if ($error) {
            throw ValidationException::withMessages(['coupon_code' => $error]);
        }

        return [$coupon, $coupon->calculateDiscount($subtotal)];
    }

    /**
     * Ubah status pesanan + catat riwayat + kirim notifikasi email (via queue).
     */
    public function changeStatus(Order $order, OrderStatus $status, ?User $by = null, ?string $note = null, ?string $trackingNumber = null): Order
    {
        DB::transaction(function () use ($order, $status, $by, $note, $trackingNumber) {
            $order->update(['status' => $status]);

            match ($status) {
                OrderStatus::Cancelled => $this->restoreStockAndCoupon($order),
                OrderStatus::Shipped => $order->shipment()->update([
                    'tracking_number' => $trackingNumber,
                    'shipped_at' => now(),
                ]),
                OrderStatus::Completed => $order->shipment()->update(['delivered_at' => now()]),
                default => null,
            };

            $order->histories()->create([
                'status' => $status,
                'user_id' => $by?->id,
                'note' => $note ?: 'Status diubah menjadi '.$status->label(),
            ]);
        });

        SendOrderStatusUpdate::dispatch($order);

        return $order;
    }

    public function verifyPayment(Order $order, User $by): void
    {
        $order->payment->update([
            'status' => 'verified',
            'verified_by' => $by->id,
            'verified_at' => now(),
        ]);

        $order->update(['paid_at' => now()]);

        $this->changeStatus($order, OrderStatus::Paid, $by, 'Pembayaran diverifikasi');
    }

    public function rejectPayment(Order $order, User $by, string $reason): void
    {
        $order->payment->update([
            'status' => 'rejected',
            'verified_by' => $by->id,
            'verified_at' => now(),
        ]);

        $order->histories()->create([
            'status' => $order->status,
            'user_id' => $by->id,
            'note' => "Bukti pembayaran ditolak: {$reason}",
        ]);

        SendOrderStatusUpdate::dispatch($order);
    }

    protected function restoreStockAndCoupon(Order $order): void
    {
        foreach ($order->items()->with('product')->get() as $item) {
            $item->product?->increment('stock', $item->quantity);
        }

        // Hapus catatan pemakaian kupon agar kupon bisa dipakai lagi
        $order->user->usedCoupons()->wherePivot('order_id', $order->id)->detach();
    }
}
```

> 📘 **Konsep penting di file ini:**
> - `DB::transaction()`: semua query berhasil, atau semuanya dibatalkan (*rollback*).
> - `lockForUpdate()`: mencegah 2 pembeli membeli stok terakhir di waktu yang sama.
> - `ValidationException::withMessages()`: melempar error validasi (status 422) dari luar Form Request.
> - `SendOrderInvoice::dispatch()`: memasukkan pekerjaan ke antrean (**Queue**).

## Langkah 12: Queue Job & Email

Queue membuat pekerjaan berat/lambat (mengirim email, memproses file) dijalankan **di background** oleh *worker*, sehingga user tidak perlu menunggu.

| Job | Kapan di-dispatch | Tugas |
|---|---|---|
| `SendOrderInvoice` | Setelah checkout | Kirim email invoice ke customer |
| `SendOrderStatusUpdate` | Setiap status pesanan berubah | Kirim email notifikasi status |
| `CancelUnpaidOrder` | Setelah checkout, **ditunda** (`delay`) sesuai batas waktu bayar | Batalkan pesanan yang belum dibayar, kembalikan stok |

> 📬 Email dikirim lewat **SMTP Mailtrap Sandbox** yang sudah dikonfigurasi di Langkah 3, jadi semua email (invoice, update status, verifikasi, reset password) bisa dilihat di inbox Mailtrap, lengkap dengan tampilan HTML & versi teksnya.

### 12.1 Mailable (template email)

```bash
php artisan make:mail OrderInvoiceMail --markdown=mail.orders.invoice
php artisan make:mail OrderStatusUpdatedMail --markdown=mail.orders.status-updated
```

📄 **`app/Mail/OrderInvoiceMail.php`**

```php
<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
        //
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Invoice Pesanan {$this->order->invoice_number}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.orders.invoice',
        );
    }
}
```

📄 **`app/Mail/OrderStatusUpdatedMail.php`**

```php
<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
        //
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Update Pesanan {$this->order->invoice_number}: {$this->order->status->label()}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.orders.status-updated',
        );
    }
}
```

📄 **`resources/views/mail/orders/invoice.blade.php`**

```blade
<x-mail::message>
# Terima kasih, {{ $order->user->name }}!

Pesanan **{{ $order->invoice_number }}** berhasil dibuat. Berikut ringkasannya:

<x-mail::table>
| Produk | Qty | Subtotal |
|:-------|:---:|---------:|
@foreach ($order->items as $item)
| {{ $item->product_name }} | {{ $item->quantity }} | {{ rupiah($item->subtotal) }} |
@endforeach
| **Subtotal** | | {{ rupiah($order->subtotal) }} |
| **Diskon** | | -{{ rupiah($order->discount) }} |
| **Ongkir ({{ $order->courier?->name }})** | | {{ rupiah($order->shipping_cost) }} |
| **Total** | | **{{ rupiah($order->total) }}** |
</x-mail::table>

Silakan lakukan pembayaran dalam **{{ config('shop.payment_deadline_minutes') }} menit**, lalu unggah bukti transfer di halaman pesanan.

<x-mail::button :url="config('shop.frontend_url').'/orders/'.$order->id">
Lihat Pesanan
</x-mail::button>

Salam,<br>
{{ config('app.name') }}
</x-mail::message>
```

📄 **`resources/views/mail/orders/status-updated.blade.php`**

```blade
<x-mail::message>
# Halo, {{ $order->user->name }}

Status pesanan **{{ $order->invoice_number }}** saat ini: **{{ $order->status->label() }}**.

@if ($order->histories->first()?->note)
> {{ $order->histories->first()->note }}
@endif

@if ($order->shipment?->tracking_number)
Nomor resi: **{{ $order->shipment->tracking_number }}**
@endif

<x-mail::button :url="config('shop.frontend_url').'/orders/'.$order->id">
Lihat Detail Pesanan
</x-mail::button>

Salam,<br>
{{ config('app.name') }}
</x-mail::message>
```

### 12.2 Job

```bash
php artisan make:job SendOrderInvoice
php artisan make:job SendOrderStatusUpdate
php artisan make:job CancelUnpaidOrder
```

Laravel 13 mendukung konfigurasi job dengan **PHP Attribute** seperti `#[Tries]`, `#[Backoff]`, dan `#[DeleteWhenMissingModels]`.

📄 **`app/Jobs/SendOrderInvoice.php`**

```php
<?php

namespace App\Jobs;

use App\Mail\OrderInvoiceMail;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Mail;

#[Tries(3)]      // dicoba maksimal 3x jika gagal
#[Backoff(10)]   // jeda 10 detik antar percobaan
class SendOrderInvoice implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order)
    {
        //
    }

    public function handle(): void
    {
        $this->order->load(['user', 'items', 'courier']);

        Mail::to($this->order->user)->send(new OrderInvoiceMail($this->order));
    }
}
```

📄 **`app/Jobs/SendOrderStatusUpdate.php`**

```php
<?php

namespace App\Jobs;

use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Mail;

#[Tries(3)]
#[Backoff(10)] // jeda 10 detik, misalnya saat terkena batas kirim Mailtrap
class SendOrderStatusUpdate implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order)
    {
        //
    }

    public function handle(): void
    {
        $this->order->load(['user', 'payment', 'shipment', 'histories']);

        Mail::to($this->order->user)->send(new OrderStatusUpdatedMail($this->order));
    }
}
```

📄 **`app/Jobs/CancelUnpaidOrder.php`**

```php
<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Support\Facades\Log;

#[DeleteWhenMissingModels] // jika pesanan sudah dihapus, job dibuang saja
class CancelUnpaidOrder implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order)
    {
        //
    }

    /**
     * Dependency (OrderService) otomatis di-inject oleh Laravel.
     */
    public function handle(OrderService $orderService): void
    {
        $order = $this->order->fresh('payment');

        // Hanya batalkan jika masih pending DAN customer belum upload bukti bayar
        if (! $order->isPending() || filled($order->payment?->proof)) {
            return;
        }

        // Pengaman: jangan batalkan sebelum batas waktu (misal jika QUEUE_CONNECTION=sync)
        $deadline = $order->created_at->copy()->addMinutes(config('shop.payment_deadline_minutes'));
        if (now()->lt($deadline)) {
            return;
        }

        $orderService->changeStatus($order, OrderStatus::Cancelled, null, 'Dibatalkan otomatis: melewati batas waktu pembayaran');

        Log::info("Pesanan {$order->invoice_number} dibatalkan otomatis.");
    }
}
```

> 📘 Model yang dikirim ke constructor job (`public Order $order`) **tidak disimpan utuh** di tabel `jobs`, melainkan hanya ID-nya (berkat trait `SerializesModels` di dalam `Queueable`). Saat job dijalankan, model diambil ulang dari database.

## Langkah 13: Membuat Controller & Route Web

### 13.1 Generate semua controller web

```bash
# Autentikasi
php artisan make:controller Auth/RegisterController
php artisan make:controller Auth/LoginController
php artisan make:controller Auth/ForgotPasswordController
php artisan make:controller Auth/ResetPasswordController
php artisan make:controller Auth/EmailVerificationController

# Panel Admin
php artisan make:controller Admin/DashboardController --invokable
php artisan make:controller Admin/ProfileController
php artisan make:controller Admin/ProductController --resource
php artisan make:controller Admin/CategoryController --resource
php artisan make:controller Admin/BrandController --resource
php artisan make:controller Admin/TagController --resource
php artisan make:controller Admin/CourierController --resource
php artisan make:controller Admin/CouponController --resource
php artisan make:controller Admin/BannerController --resource
php artisan make:controller Admin/OrderController
php artisan make:controller Admin/ReviewController
php artisan make:controller Admin/UserController --resource
```

Isi controller-controller tersebut akan kita tulis di langkah 15–20.

### 13.2 Route web

Ganti seluruh isi **`routes/web.php`**:

📄 **`routes/web.php`**

```php
<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

/*
|--------------------------------------------------------------------------
| Autentikasi (tanpa starter kit)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store']);

    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:5,1'); // maks 5x/menit

    Route::get('forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:5,1')->name('password.email');

    Route::get('reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [ResetPasswordController::class, 'store'])->name('password.store');
});

// Link verifikasi dari email. Dilindungi "signed URL" sehingga tidak wajib login
// (dipakai juga oleh customer yang mendaftar lewat aplikasi React).
Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

/*
|--------------------------------------------------------------------------
| Panel Admin
| auth     -> wajib login
| verified -> email wajib terverifikasi
| active   -> akun wajib aktif (middleware buatan sendiri)
| role     -> hanya admin & staff (middleware buatan sendiri)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'active', 'role:admin,staff'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('dashboard', Admin\DashboardController::class)->name('dashboard');

        Route::get('profile', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [Admin\ProfileController::class, 'password'])->name('profile.password');

        // Katalog (admin & staff)
        Route::resource('products', Admin\ProductController::class)->except('show');
        Route::resource('categories', Admin\CategoryController::class)->except('show');
        Route::resource('brands', Admin\BrandController::class)->except('show');
        Route::resource('tags', Admin\TagController::class)->except('show');
        Route::resource('couriers', Admin\CourierController::class)->except('show');

        // Pesanan
        Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('orders/{order}/payment/verify', [Admin\OrderController::class, 'verifyPayment'])->name('orders.payment.verify');
        Route::post('orders/{order}/payment/reject', [Admin\OrderController::class, 'rejectPayment'])->name('orders.payment.reject');

        // Ulasan
        Route::get('reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');
        Route::patch('reviews/{review}/toggle', [Admin\ReviewController::class, 'toggle'])->name('reviews.toggle');
        Route::delete('reviews/{review}', [Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');

        // Marketing: hanya admin (Gate "manage-marketing" lewat middleware "can")
        Route::middleware('can:manage-marketing')->group(function () {
            Route::resource('coupons', Admin\CouponController::class)->except('show');
            Route::resource('banners', Admin\BannerController::class)->except('show');
        });

        // Pengguna: diproteksi UserPolicy di dalam controller
        Route::resource('users', Admin\UserController::class)->except('show');
    });
```

> 📘 **Penjelasan:**
> - `use App\Http\Controllers\Admin;` memungkinkan kita menulis `Admin\ProductController::class` (lebih ringkas).
> - `Route::resource('products', ...)->except('show')` otomatis membuat 6 route: `index`, `create`, `store`, `edit`, `update`, `destroy`.
> - `->name('admin.')` + `->prefix('admin')` menghasilkan nama route seperti `admin.products.index` dengan URL `/admin/products`.
> - Middleware `can:manage-marketing` mengecek **Gate**. Jika gagal, Laravel mengembalikan **403**.

Lihat semua route yang terdaftar:

```bash
php artisan route:list --except-vendor
```

## Langkah 14: Tampilan Dasar Admin (Tailwind + Blade Component)

Laravel 13 sudah membawa **TailwindCSS 4** melalui plugin Vite `@tailwindcss/vite`. Kita cukup menyesuaikan konfigurasi dan menambahkan beberapa class komponen.

### 14.1 Vite, CSS & JavaScript

Ganti **`vite.config.js`** (mengganti font bawaan menjadi *Inter* dan memindahkan port Vite ke **5184**, karena port 5183 akan dipakai aplikasi React di Bagian B):

📄 **`vite.config.js`**

```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Inter', {
                    weights: [400, 500, 600, 700],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        // Port 5184 agar tidak bentrok dengan aplikasi React (port 5183)
        port: 5184,
        strictPort: true,
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
```

Ganti **`resources/css/app.css`**:

📄 **`resources/css/app.css`**

```css
@import 'tailwindcss';

@source '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php';
@source '../../storage/framework/views/*.php';

@theme {
    --font-sans: 'Inter', ui-sans-serif, system-ui, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji',
        'Segoe UI Symbol', 'Noto Color Emoji';
}

/* Class komponen agar markup Blade lebih ringkas */
@layer components {
    .card {
        @apply rounded-2xl border border-slate-200/80 bg-white shadow-xs;
    }

    .btn {
        @apply inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition
            focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-60;
    }
    .btn-primary {
        @apply bg-indigo-600 text-white shadow-xs hover:bg-indigo-500 focus-visible:outline-indigo-600;
    }
    .btn-secondary {
        @apply bg-white text-slate-700 shadow-xs ring-1 ring-slate-300 ring-inset hover:bg-slate-50;
    }
    .btn-danger {
        @apply bg-rose-600 text-white shadow-xs hover:bg-rose-500 focus-visible:outline-rose-600;
    }
    .btn-sm {
        @apply px-3 py-1.5 text-xs;
    }

    .form-label {
        @apply mb-1.5 block text-sm font-medium text-slate-700;
    }
    .form-input {
        @apply block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs ring-1 ring-slate-300
            ring-inset placeholder:text-slate-400 focus:ring-2 focus:ring-indigo-600 focus:outline-none;
    }
    .form-error {
        @apply mt-1.5 text-xs text-rose-600;
    }

    .table-base {
        @apply min-w-full divide-y divide-slate-200 text-sm;
    }
    .table-base thead th {
        @apply bg-slate-50 px-4 py-3 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase;
    }
    .table-base tbody td {
        @apply px-4 py-3 align-middle text-slate-700;
    }
    .table-base tbody tr {
        @apply hover:bg-slate-50/60;
    }
}
```

> 📘 Di Tailwind 4 tidak ada lagi `tailwind.config.js`. Konfigurasi tema ditulis langsung di CSS memakai `@theme`, dan sumber file yang dipindai ditambah dengan `@source`.

Ganti **`resources/js/app.js`**:

📄 **`resources/js/app.js`**

```js
import { createIcons, icons } from 'lucide';

// Render semua <i data-lucide="nama-icon"></i> menjadi SVG
createIcons({ icons });

// Toggle sidebar di layar kecil (mobile)
document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        document.getElementById('sidebar')?.classList.toggle('-translate-x-full');
        document.getElementById('sidebar-backdrop')?.classList.toggle('hidden');
    });
});

// Konfirmasi sebelum submit form, contoh: <form data-confirm="Yakin hapus?">
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

// Preview gambar sebelum diupload, contoh: <input type="file" data-preview="#preview-id">
document.querySelectorAll('input[type=file][data-preview]').forEach((input) => {
    input.addEventListener('change', () => {
        const preview = document.querySelector(input.dataset.preview);
        const file = input.files?.[0];

        if (preview && file) {
            preview.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
        }
    });
});
```

### 14.2 Blade Component

Kita memakai **anonymous component**: cukup buat file Blade di `resources/views/components/`. File `components/form/input.blade.php` dipanggil dengan `<x-form.input />`, dan `components/layouts/admin.blade.php` dengan `<x-layouts.admin>`.

> 💡 Buat folder & file secara manual di VS Code, atau gunakan perintah seperti `php artisan make:component form.input --view`.

**Layout utama panel admin** (sidebar + topbar):

📄 **`resources/views/components/layouts/admin.blade.php`**

```blade
@props(['title' => 'Dashboard'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }} Admin</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-50 font-sans text-slate-900 antialiased">
    {{-- Backdrop untuk sidebar mobile --}}
    <div id="sidebar-backdrop" data-sidebar-toggle class="fixed inset-0 z-30 hidden bg-slate-900/40 lg:hidden"></div>

    {{-- ================= SIDEBAR ================= --}}
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-slate-200 bg-white transition-transform lg:translate-x-0">
        <div class="flex h-16 items-center gap-2 border-b border-slate-100 px-6">
            <span class="grid size-8 place-items-center rounded-lg bg-indigo-600 text-white"><i data-lucide="shopping-bag" class="size-4"></i></span>
            <span class="font-semibold">{{ config('app.name') }}</span>
            <span class="ml-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500 uppercase">Admin</span>
        </div>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-6 text-sm">
            <div class="space-y-1">
                <x-sidebar-link :href="route('admin.dashboard')" icon="layout-dashboard" :active="request()->routeIs('admin.dashboard')">Dashboard</x-sidebar-link>
            </div>

            <div class="space-y-1">
                <p class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Katalog</p>
                <x-sidebar-link :href="route('admin.products.index')" icon="package" :active="request()->routeIs('admin.products.*')">Produk</x-sidebar-link>
                <x-sidebar-link :href="route('admin.categories.index')" icon="layers" :active="request()->routeIs('admin.categories.*')">Kategori</x-sidebar-link>
                <x-sidebar-link :href="route('admin.brands.index')" icon="award" :active="request()->routeIs('admin.brands.*')">Brand</x-sidebar-link>
                <x-sidebar-link :href="route('admin.tags.index')" icon="tags" :active="request()->routeIs('admin.tags.*')">Tag</x-sidebar-link>
            </div>

            <div class="space-y-1">
                <p class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Penjualan</p>
                <x-sidebar-link :href="route('admin.orders.index')" icon="receipt" :active="request()->routeIs('admin.orders.*')">Pesanan</x-sidebar-link>
                <x-sidebar-link :href="route('admin.reviews.index')" icon="star" :active="request()->routeIs('admin.reviews.*')">Ulasan</x-sidebar-link>
                <x-sidebar-link :href="route('admin.couriers.index')" icon="truck" :active="request()->routeIs('admin.couriers.*')">Kurir</x-sidebar-link>
            </div>

            {{-- Menu ini hanya terlihat oleh admin (Gate "manage-marketing") --}}
            @can('manage-marketing')
                <div class="space-y-1">
                    <p class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Marketing</p>
                    <x-sidebar-link :href="route('admin.coupons.index')" icon="ticket-percent" :active="request()->routeIs('admin.coupons.*')">Kupon</x-sidebar-link>
                    <x-sidebar-link :href="route('admin.banners.index')" icon="image" :active="request()->routeIs('admin.banners.*')">Banner</x-sidebar-link>
                </div>
            @endcan

            {{-- Menu ini hanya terlihat jika lolos UserPolicy@viewAny --}}
            @can('viewAny', App\Models\User::class)
                <div class="space-y-1">
                    <p class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Pengaturan</p>
                    <x-sidebar-link :href="route('admin.users.index')" icon="users" :active="request()->routeIs('admin.users.*')">Pengguna</x-sidebar-link>
                </div>
            @endcan
        </nav>

        <div class="border-t border-slate-100 p-4">
            <a href="{{ config('shop.frontend_url') }}" target="_blank" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-slate-50 hover:text-slate-700">
                <i data-lucide="external-link" class="size-4"></i> Buka Toko (React)
            </a>
        </div>
    </aside>

    {{-- ================= KONTEN ================= --}}
    <div class="lg:pl-64">
        <header class="sticky top-0 z-20 flex h-16 items-center gap-4 border-b border-slate-200 bg-white/80 px-4 backdrop-blur sm:px-6">
            <button type="button" data-sidebar-toggle class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden">
                <i data-lucide="menu" class="size-5"></i>
            </button>
            <h1 class="text-base font-semibold">{{ $title }}</h1>

            <details class="relative ml-auto">
                <summary class="flex cursor-pointer list-none items-center gap-3 rounded-lg p-1.5 hover:bg-slate-100">
                    <img src="{{ auth()->user()->avatar_url }}" alt="" class="size-8 rounded-full object-cover">
                    <div class="hidden text-left sm:block">
                        <p class="text-sm leading-tight font-medium">{{ auth()->user()->name }}</p>
                        <p class="text-xs leading-tight text-slate-500">{{ auth()->user()->role?->name }}</p>
                    </div>
                    <i data-lucide="chevron-down" class="size-4 text-slate-400"></i>
                </summary>
                <div class="absolute right-0 mt-2 w-48 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 text-sm shadow-lg">
                    <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-2 px-4 py-2 hover:bg-slate-50">
                        <i data-lucide="user" class="size-4 text-slate-400"></i> Profil Saya
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="flex w-full items-center gap-2 px-4 py-2 text-rose-600 hover:bg-rose-50">
                            <i data-lucide="log-out" class="size-4"></i> Keluar
                        </button>
                    </form>
                </div>
            </details>
        </header>

        <main class="mx-auto max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</body>
</html>
```

> 📘 `@can('manage-marketing')` menyembunyikan menu Kupon & Banner dari staff, dan `@can('viewAny', App\Models\User::class)` memanggil `UserPolicy@viewAny`. Menyembunyikan menu **bukan** pengamanan utama; pengamanannya tetap ada di route/controller.

**Layout halaman login/register:**

📄 **`resources/views/components/layouts/auth.blade.php`**

```blade
@props(['title' => 'Masuk'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-50 font-sans text-slate-900 antialiased">
    <div class="flex min-h-full">
        {{-- Panel kiri (dekorasi) --}}
        <div class="relative hidden w-1/2 overflow-hidden bg-indigo-600 lg:block">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_left,_rgba(255,255,255,0.18),_transparent_55%)]"></div>
            <div class="relative flex h-full flex-col justify-between p-12 text-white">
                <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-semibold">
                    <span class="grid size-9 place-items-center rounded-xl bg-white/15"><i data-lucide="shopping-bag" class="size-5"></i></span>
                    {{ config('app.name') }}
                </a>
                <div>
                    <h2 class="text-3xl font-semibold leading-tight">Kelola toko online Anda<br>dengan mudah.</h2>
                    <p class="mt-3 max-w-md text-indigo-100">Panel admin untuk mengatur produk, pesanan, pembayaran, dan pelanggan dalam satu tempat.</p>
                </div>
                <p class="text-sm text-indigo-200">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
            </div>
        </div>

        {{-- Panel kanan (form) --}}
        <div class="flex flex-1 items-center justify-center px-6 py-12">
            <div class="w-full max-w-sm">
                <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
                @isset($subtitle)
                    <p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>
                @endisset

                @if (session('status'))
                    <div class="mt-6 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-600/20">
                        {{ session('status') }}
                    </div>
                @endif

                <div class="mt-8">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</body>
</html>
```

**Komponen kecil:**

📄 **`resources/views/components/sidebar-link.blade.php`**

```blade
@props(['href', 'icon', 'active' => false])

<a href="{{ $href }}" @class([
    'flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition',
    'bg-indigo-50 text-indigo-700' => $active,
    'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => ! $active,
])>
    <i data-lucide="{{ $icon }}" @class(['size-4', 'text-indigo-600' => $active, 'text-slate-400' => ! $active])></i>
    {{ $slot }}
</a>
```

📄 **`resources/views/components/flash.blade.php`**

```blade
@if (session('success'))
    <div class="flex items-center gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-600/20">
        <i data-lucide="circle-check" class="size-5 text-emerald-600"></i>
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div class="flex items-center gap-3 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800 ring-1 ring-rose-600/20">
        <i data-lucide="circle-alert" class="size-5 text-rose-600"></i>
        {{ session('error') }}
    </div>
@endif
```

📄 **`resources/views/components/page-header.blade.php`**

```blade
@props(['title', 'description' => null])

<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h2 class="text-xl font-semibold tracking-tight">{{ $title }}</h2>
        @if ($description)
            <p class="mt-1 text-sm text-slate-500">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
```

📄 **`resources/views/components/badge.blade.php`**

```blade
@props(['color' => 'slate'])

@php
    $colors = [
        'slate' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        'green' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'red' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        'yellow' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'blue' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
        'indigo' => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset', $colors[$color] ?? $color]) }}>
    {{ $slot }}
</span>
```

📄 **`resources/views/components/stat-card.blade.php`**

```blade
@props(['label', 'value', 'icon', 'hint' => null, 'color' => 'indigo'])

@php
    $iconColors = [
        'indigo' => 'bg-indigo-50 text-indigo-600',
        'green' => 'bg-emerald-50 text-emerald-600',
        'yellow' => 'bg-amber-50 text-amber-600',
        'blue' => 'bg-sky-50 text-sky-600',
    ];
@endphp

<div class="card p-5">
    <div class="flex items-start justify-between">
        <div>
            <p class="text-sm text-slate-500">{{ $label }}</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight">{{ $value }}</p>
        </div>
        <span class="grid size-10 place-items-center rounded-xl {{ $iconColors[$color] }}">
            <i data-lucide="{{ $icon }}" class="size-5"></i>
        </span>
    </div>
    @if ($hint)
        <p class="mt-3 text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>
```

📄 **`resources/views/components/edit-button.blade.php`**

```blade
@props(['href'])

<a href="{{ $href }}" class="inline-flex rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600" title="Edit">
    <i data-lucide="pencil" class="size-4"></i>
</a>
```

📄 **`resources/views/components/delete-button.blade.php`**

```blade
@props(['action', 'message' => 'Yakin ingin menghapus data ini?'])

<form method="POST" action="{{ $action }}" data-confirm="{{ $message }}" class="inline">
    @csrf
    @method('DELETE')
    <button type="submit" class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title="Hapus">
        <i data-lucide="trash-2" class="size-4"></i>
    </button>
</form>
```

**Komponen form** (otomatis menampilkan nilai `old()` dan pesan error validasi):

📄 **`resources/views/components/form/input.blade.php`**

```blade
@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null])

<div>
    @if ($label)
        <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    @endif

    <input type="{{ $type }}" id="{{ $name }}" name="{{ $name }}"
        value="{{ $type === 'password' ? '' : old($name, $value) }}"
        {{ $attributes->class(['form-input', 'ring-rose-500' => $errors->has($name)]) }}>

    @if ($hint)
        <p class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>
```

📄 **`resources/views/components/form/textarea.blade.php`**

```blade
@props(['name', 'label' => null, 'value' => null, 'rows' => 4])

<div>
    @if ($label)
        <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    @endif

    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}"
        {{ $attributes->class(['form-input', 'ring-rose-500' => $errors->has($name)]) }}>{{ old($name, $value) }}</textarea>

    @error($name)
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>
```

📄 **`resources/views/components/form/select.blade.php`**

```blade
@props(['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null])

{{-- $options = ['value' => 'Label', ...] --}}
<div>
    @if ($label)
        <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    @endif

    <select id="{{ $name }}" name="{{ $name }}" {{ $attributes->class(['form-input', 'ring-rose-500' => $errors->has($name)]) }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) old($name, $value) === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>

    @error($name)
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>
```

📄 **`resources/views/components/form/checkbox.blade.php`**

```blade
@props(['name', 'label', 'checked' => false, 'description' => null])

<label class="flex cursor-pointer items-start gap-3">
    {{-- hidden input agar nilai "0" tetap terkirim saat checkbox tidak dicentang --}}
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked))
        class="mt-0.5 size-4 rounded border-slate-300 text-indigo-600 accent-indigo-600">
    <span>
        <span class="block text-sm font-medium text-slate-700">{{ $label }}</span>
        @if ($description)
            <span class="block text-xs text-slate-500">{{ $description }}</span>
        @endif
    </span>
</label>
```

📄 **`resources/views/components/form/file.blade.php`**

```blade
@props(['name', 'label' => null, 'current' => null, 'hint' => 'Format JPG, PNG, atau WEBP. Maks 2 MB.'])

<div>
    @if ($label)
        <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    @endif

    <div class="flex items-center gap-4">
        <img id="preview-{{ $name }}" src="{{ $current }}" alt=""
            @class(['size-20 rounded-xl border border-slate-200 object-cover', 'hidden' => ! $current])>

        <input type="file" id="{{ $name }}" name="{{ $name }}" accept="image/*" data-preview="#preview-{{ $name }}"
            {{ $attributes->class(['block w-full text-sm text-slate-500 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100']) }}>
    </div>

    <p class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @error($name)
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>
```

### 14.3 Halaman depan & halaman error 403

📄 **`resources/views/welcome.blade.php`**

```blade
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex h-full items-center justify-center bg-slate-50 font-sans text-slate-900 antialiased">
    <div class="max-w-lg px-6 text-center">
        <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-indigo-600 text-white shadow-lg shadow-indigo-600/30">
            <i data-lucide="shopping-bag" class="size-7"></i>
        </span>
        <h1 class="mt-6 text-3xl font-semibold tracking-tight">{{ config('app.name') }}</h1>
        <p class="mt-3 text-slate-500">Backend Laravel 13 untuk toko online: Panel Admin (Blade + Tailwind) dan RESTful API untuk aplikasi React.</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('admin.dashboard') }}" class="btn btn-primary"><i data-lucide="layout-dashboard" class="size-4"></i> Panel Admin</a>
            <a href="{{ config('shop.frontend_url') }}" class="btn btn-secondary"><i data-lucide="store" class="size-4"></i> Buka Toko</a>
        </div>
    </div>
</body>
</html>
```

Buat **`resources/views/errors/403.blade.php`**. Laravel otomatis memakai view ini setiap kali terjadi `abort(403)` / gagal otorisasi.

📄 **`resources/views/errors/403.blade.php`**

```blade
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 · Akses Ditolak</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex h-full items-center justify-center bg-slate-50 font-sans text-slate-900">
    <div class="px-6 text-center">
        <p class="text-sm font-semibold text-indigo-600">403</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight">Akses Ditolak</h1>
        <p class="mt-3 text-slate-500">{{ $exception->getMessage() ?: 'Anda tidak memiliki izin untuk membuka halaman ini.' }}</p>
        <a href="{{ url()->previous() }}" class="btn btn-secondary mt-8">Kembali</a>
    </div>
</body>
</html>
```

## Langkah 15: Autentikasi Tanpa Starter Kit

Kita membangun sendiri seluruh fitur autentikasi menggunakan *facade* bawaan Laravel (`Auth`, `Password`, `Hash`) tanpa Breeze/Jetstream/starter kit.

| Fitur | Controller | Konsep yang dipelajari |
|---|---|---|
| Register | `RegisterController` | Validasi, `Password::defaults()`, event `Registered`, `Auth::login()` |
| Login & Logout | `LoginController` | `Auth::attempt()`, *remember me*, `session()->regenerate()`, middleware `throttle` |
| Verifikasi Email | `EmailVerificationController` | *Signed URL*, `markEmailAsVerified()`, middleware `verified` |
| Lupa Password | `ForgotPasswordController` | `Password::sendResetLink()`, tabel `password_reset_tokens` |
| Reset Password | `ResetPasswordController` | `Password::reset()`, event `PasswordReset` |

### 15.1 Controller

📄 **`app/Http/Controllers/Auth/RegisterController.php`**

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        // Pendaftar dari panel admin = staff yang BELUM aktif (menunggu persetujuan admin)
        $user = User::create([
            ...$data,
            'role_id' => Role::where('slug', Role::STAFF)->value('id'),
            'is_active' => false,
        ]);

        $user->profile()->create(); // One-to-One: siapkan profil kosong

        // Event Registered otomatis mengirim email verifikasi (karena User implements MustVerifyEmail)
        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('verification.notice');
    }
}
```

📄 **`app/Http/Controllers/Auth/LoginController.php`**

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password salah.',
            ]);
        }

        // Customer tidak boleh masuk ke panel admin
        if ($request->user()->isCustomer()) {
            $this->logout($request);

            throw ValidationException::withMessages([
                'email' => 'Akun customer silakan login melalui aplikasi toko.',
            ]);
        }

        // Cegah session fixation
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request)
    {
        $this->logout($request);

        return redirect()->route('login')->with('status', 'Anda berhasil keluar.');
    }

    protected function logout(Request $request): void
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
```

📄 **`app/Http/Controllers/Auth/ForgotPasswordController.php`**

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    public function create()
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        // Membuat token di tabel password_reset_tokens & mengirim email berisi link reset
        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}
```

📄 **`app/Http/Controllers/Auth/ResetPasswordController.php`**

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class ResetPasswordController extends Controller
{
    public function create(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password, // otomatis di-hash oleh cast "hashed"
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}
```

📄 **`app/Http/Controllers/Auth/EmailVerificationController.php`**

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    // Halaman "silakan cek email Anda"
    public function notice(Request $request)
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->route('admin.dashboard')
            : view('auth.verify-email');
    }

    // Diakses dari link di email
    public function verify(string $id, string $hash)
    {
        $user = User::findOrFail($id);

        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403, 'Link verifikasi tidak valid.');

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        // Customer diarahkan kembali ke aplikasi React
        if ($user->isCustomer()) {
            return redirect()->away(config('shop.frontend_url').'/login?verified=1');
        }

        return redirect()->route('admin.dashboard')->with('success', 'Email berhasil diverifikasi.');
    }

    // Kirim ulang email verifikasi
    public function send(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('admin.dashboard');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'Link verifikasi baru sudah dikirim ke email Anda.');
    }
}
```

> 📘 Route `verification.verify` sengaja **tidak memakai middleware `auth`**, karena link verifikasi juga diklik oleh customer yang mendaftar lewat aplikasi React (tidak punya session web). Keamanannya dijamin middleware **`signed`**: URL yang diubah sedikit saja (misal ID-nya) akan ditolak.

### 15.2 View

📄 **`resources/views/auth/login.blade.php`**

```blade
<x-layouts.auth title="Masuk ke Panel Admin">
    <x-slot:subtitle>Gunakan akun admin atau staff Anda.</x-slot:subtitle>

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <x-form.input name="email" type="email" label="Email" placeholder="admin@larashop.test" required autofocus />

        <div>
            <div class="mb-1.5 flex items-center justify-between">
                <label for="password" class="text-sm font-medium text-slate-700">Password</label>
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Lupa password?</a>
            </div>
            <x-form.input name="password" type="password" required />
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="size-4 rounded accent-indigo-600"> Ingat saya
        </label>

        <button type="submit" class="btn btn-primary w-full">Masuk</button>
    </form>

    <p class="mt-8 text-center text-sm text-slate-500">
        Belum punya akun staff? <a href="{{ route('register') }}" class="font-medium text-indigo-600 hover:text-indigo-500">Daftar di sini</a>
    </p>
</x-layouts.auth>
```

📄 **`resources/views/auth/register.blade.php`**

```blade
<x-layouts.auth title="Daftar Akun Staff">
    <x-slot:subtitle>Akun baru perlu verifikasi email & persetujuan admin.</x-slot:subtitle>

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf
        <x-form.input name="name" label="Nama Lengkap" required autofocus />
        <x-form.input name="email" type="email" label="Email" required />
        <x-form.input name="phone" label="No. HP" placeholder="08xxxxxxxxxx" />
        <x-form.input name="password" type="password" label="Password" hint="Minimal 8 karakter." required />
        <x-form.input name="password_confirmation" type="password" label="Konfirmasi Password" required />

        <button type="submit" class="btn btn-primary w-full">Daftar</button>
    </form>

    <p class="mt-8 text-center text-sm text-slate-500">
        Sudah punya akun? <a href="{{ route('login') }}" class="font-medium text-indigo-600 hover:text-indigo-500">Masuk</a>
    </p>
</x-layouts.auth>
```

📄 **`resources/views/auth/forgot-password.blade.php`**

```blade
<x-layouts.auth title="Lupa Password">
    <x-slot:subtitle>Masukkan email Anda, kami akan mengirim link untuk reset password.</x-slot:subtitle>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <x-form.input name="email" type="email" label="Email" required autofocus />
        <button type="submit" class="btn btn-primary w-full">Kirim Link Reset</button>
    </form>

    <p class="mt-8 text-center text-sm text-slate-500">
        <a href="{{ route('login') }}" class="font-medium text-indigo-600 hover:text-indigo-500">&larr; Kembali ke halaman masuk</a>
    </p>
</x-layouts.auth>
```

📄 **`resources/views/auth/reset-password.blade.php`**

```blade
<x-layouts.auth title="Reset Password">
    <x-slot:subtitle>Buat password baru untuk akun Anda.</x-slot:subtitle>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-form.input name="email" type="email" label="Email" :value="$email" required />
        <x-form.input name="password" type="password" label="Password Baru" required autofocus />
        <x-form.input name="password_confirmation" type="password" label="Konfirmasi Password Baru" required />
        <button type="submit" class="btn btn-primary w-full">Simpan Password Baru</button>
    </form>
</x-layouts.auth>
```

📄 **`resources/views/auth/verify-email.blade.php`**

```blade
<x-layouts.auth title="Verifikasi Email">
    <x-slot:subtitle>Terima kasih telah mendaftar!</x-slot:subtitle>

    <div class="space-y-6">
        <p class="text-sm text-slate-600">
            Kami sudah mengirim link verifikasi ke <strong>{{ auth()->user()->email }}</strong>.
            Klik link tersebut untuk mengaktifkan akun Anda. Belum menerima email?
        </p>

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary w-full">Kirim Ulang Link Verifikasi</button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-secondary w-full">Keluar</button>
        </form>
    </div>
</x-layouts.auth>
```

### ✅ Checkpoint: Uji Autentikasi

> ℹ️ Email verifikasi & reset password dikirim **langsung** (tidak lewat queue), sehingga proses daftar/lupa password butuh ±1–3 detik untuk terhubung ke SMTP Mailtrap. Jika kredensial Mailtrap salah, halaman akan error; perbaiki dulu di Langkah 3.

Jalankan 2 terminal:

```bash
# Terminal 1
php artisan serve

# Terminal 2
npm run dev
```

1. Buka `http://127.0.0.1:8100/register`, daftar akun baru → diarahkan ke halaman **Verifikasi Email**.
2. Buka inbox **Mailtrap** → buka email **Verifikasi Alamat Email** → klik tombol **Verifikasi Email** (buka di browser yang sama dengan tempat Anda mendaftar).
3. Karena akun staff baru **belum aktif**, Anda otomatis di-*logout* dengan pesan *"Akun Anda belum aktif..."* (middleware `active` bekerja ✅).
4. Coba **Lupa password?** dengan email `staff@larashop.test` → buka email **Reset Password** di Mailtrap → klik tombol **Reset Password** → buat password baru.
5. Coba login dengan `customer@larashop.test` → ditolak: *"Akun customer silakan login melalui aplikasi toko."*
6. Coba login salah lebih dari 5x dalam 1 menit → muncul error **429 Too Many Requests** (middleware `throttle`).

> ℹ️ Login sebagai admin akan diarahkan ke `/admin/dashboard` yang masih kosong. Kita isi di langkah berikutnya.

## Langkah 16: Dashboard & Profil Admin

### 16.1 Dashboard

📄 **`app/Http/Controllers/Admin/DashboardController.php`**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $paidStatuses = [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed];

        $stats = [
            'revenue' => Order::whereIn('status', $paidStatuses)->sum('total'),
            'orders' => Order::count(),
            'pending_orders' => Order::where('status', OrderStatus::Pending)->count(),
            'products' => Product::count(),
            'low_stock' => Product::lowStock()->count(),
            'customers' => User::whereRelation('role', 'slug', Role::CUSTOMER)->count(),
        ];

        // Grafik penjualan 7 hari terakhir
        $sales = Order::whereIn('status', $paidStatuses)
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('DATE(created_at) as date, SUM(total) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        $chart = collect(range(6, 0))->map(function (int $daysAgo) use ($sales) {
            $date = now()->subDays($daysAgo);

            return [
                'label' => $date->translatedFormat('D'),
                'total' => (int) ($sales[$date->toDateString()] ?? 0),
            ];
        });

        $recentOrders = Order::with('user')->latest()->take(6)->get();
        $lowStockProducts = Product::lowStock()->orderBy('stock')->take(5)->get();
        $topProducts = OrderItem::selectRaw('product_name, SUM(quantity) as sold')
            ->groupBy('product_name')
            ->orderByDesc('sold')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'chart', 'recentOrders', 'lowStockProducts', 'topProducts'));
    }
}
```

> 📘 Controller *invokable* hanya memiliki method `__invoke()`, sehingga di route cukup ditulis `Admin\DashboardController::class` tanpa nama method.

Buat **`resources/views/admin/dashboard.blade.php`**:

📄 **`resources/views/admin/dashboard.blade.php`**

```blade
<x-layouts.admin title="Dashboard">
    <x-page-header title="Selamat datang, {{ auth()->user()->name }} 👋" description="Ringkasan performa toko Anda hari ini." />

    {{-- Kartu statistik --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Total Pendapatan" :value="rupiah($stats['revenue'])" icon="wallet" color="green" hint="Dari pesanan yang sudah dibayar" />
        <x-stat-card label="Total Pesanan" :value="$stats['orders']" icon="receipt" hint="{{ $stats['pending_orders'] }} menunggu pembayaran" />
        <x-stat-card label="Produk" :value="$stats['products']" icon="package" color="yellow" hint="{{ $stats['low_stock'] }} produk stok menipis" />
        <x-stat-card label="Pelanggan" :value="$stats['customers']" icon="users" color="blue" hint="Customer terdaftar" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Grafik batang sederhana (tanpa library) --}}
        <div class="card p-6 lg:col-span-2">
            <h3 class="font-semibold">Penjualan 7 Hari Terakhir</h3>
            <p class="text-sm text-slate-500">Total {{ rupiah($chart->sum('total')) }}</p>

            @php $max = max($chart->max('total'), 1); @endphp
            <div class="mt-6 flex h-56 items-end gap-3">
                @foreach ($chart as $day)
                    <div class="group flex flex-1 flex-col items-center gap-2">
                        <span class="text-[10px] text-slate-400 opacity-0 transition group-hover:opacity-100">{{ rupiah($day['total']) }}</span>
                        <div class="w-full rounded-t-lg bg-indigo-500/90 transition group-hover:bg-indigo-600"
                            style="height: {{ max(($day['total'] / $max) * 180, 4) }}px"></div>
                        <span class="text-xs text-slate-500">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Produk terlaris --}}
        <div class="card p-6">
            <h3 class="font-semibold">Produk Terlaris</h3>
            <ul class="mt-4 space-y-4">
                @forelse ($topProducts as $index => $item)
                    <li class="flex items-center gap-3">
                        <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-slate-100 text-xs font-semibold text-slate-600">#{{ $index + 1 }}</span>
                        <p class="flex-1 truncate text-sm font-medium">{{ $item->product_name }}</p>
                        <span class="text-sm text-slate-500">{{ $item->sold }} terjual</span>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Belum ada penjualan.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Pesanan terbaru --}}
        <div class="card overflow-hidden lg:col-span-2">
            <div class="flex items-center justify-between px-6 py-4">
                <h3 class="font-semibold">Pesanan Terbaru</h3>
                <a href="{{ route('admin.orders.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Lihat semua</a>
            </div>
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr><th>Invoice</th><th>Customer</th><th>Total</th><th>Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($recentOrders as $order)
                            <tr>
                                <td><a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-indigo-600 hover:underline">{{ $order->invoice_number }}</a></td>
                                <td>{{ $order->user->name }}</td>
                                <td>{{ rupiah($order->total) }}</td>
                                <td><x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Stok menipis --}}
        <div class="card p-6">
            <h3 class="font-semibold">Stok Menipis</h3>
            <ul class="mt-4 divide-y divide-slate-100">
                @forelse ($lowStockProducts as $product)
                    <li class="flex items-center gap-3 py-3">
                        <img src="{{ $product->thumbnail_url }}" alt="" class="size-10 rounded-lg object-cover">
                        <a href="{{ route('admin.products.edit', $product) }}" class="flex-1 truncate text-sm font-medium hover:text-indigo-600">{{ $product->name }}</a>
                        <x-badge :color="$product->stock === 0 ? 'red' : 'yellow'">{{ $product->stock }} pcs</x-badge>
                    </li>
                @empty
                    <li class="py-3 text-sm text-slate-500">Semua stok aman 🎉</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-layouts.admin>
```

### 16.2 Profil & ubah password

📄 **`app/Http/Controllers/Admin/ProfileController.php`**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    use HandlesUploads;

    public function edit(Request $request)
    {
        return view('admin.profile.edit', ['user' => $request->user()->load('profile')]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:20'],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'gender' => ['nullable', 'in:male,female'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'bio' => ['nullable', 'string', 'max:500'],
        ]);

        $user->fill(Arr::only($data, ['name', 'email', 'phone']));
        $user->avatar = $this->uploadFile($request, 'avatar', 'avatars', $user->avatar);

        $emailChanged = $user->isDirty('email');
        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        // One-to-One: update profil jika ada, buat baru jika belum ada
        $user->profile()->updateOrCreate([], Arr::only($data, ['gender', 'birth_date', 'bio']));

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();

            return redirect()->route('verification.notice');
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('success', 'Password berhasil diubah.');
    }
}
```

> 📘 `updateOrCreate([], [...])` pada relasi One-to-One: jika profil sudah ada, di-*update*; jika belum, dibuat baru. Rule `current_password` memastikan password lama yang dimasukkan benar.

Buat **`resources/views/admin/profile/edit.blade.php`**:

📄 **`resources/views/admin/profile/edit.blade.php`**

```blade
<x-layouts.admin title="Profil Saya">
    <x-page-header title="Profil Saya" description="Perbarui informasi akun dan password Anda." />

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" class="card space-y-5 p-6 lg:col-span-2">
            @csrf
            @method('PUT')
            <h3 class="font-semibold">Informasi Akun</h3>

            <x-form.file name="avatar" label="Foto Profil" :current="$user->avatar_url" />

            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.input name="name" label="Nama" :value="$user->name" required />
                <x-form.input name="email" type="email" label="Email" :value="$user->email" required />
                <x-form.input name="phone" label="No. HP" :value="$user->phone" />
                <x-form.select name="gender" label="Jenis Kelamin" placeholder="- Pilih -"
                    :options="['male' => 'Laki-laki', 'female' => 'Perempuan']" :value="$user->profile?->gender" />
                <x-form.input name="birth_date" type="date" label="Tanggal Lahir" :value="$user->profile?->birth_date?->format('Y-m-d')" />
            </div>

            <x-form.textarea name="bio" label="Bio" :value="$user->profile?->bio" rows="3" />

            <div class="flex justify-end">
                <button class="btn btn-primary">Simpan Profil</button>
            </div>
        </form>

        <form method="POST" action="{{ route('admin.profile.password') }}" class="card h-fit space-y-5 p-6">
            @csrf
            @method('PUT')
            <h3 class="font-semibold">Ubah Password</h3>

            <x-form.input name="current_password" type="password" label="Password Saat Ini" required />
            <x-form.input name="password" type="password" label="Password Baru" required />
            <x-form.input name="password_confirmation" type="password" label="Konfirmasi Password Baru" required />

            <button class="btn btn-primary w-full">Ubah Password</button>
        </form>
    </div>
</x-layouts.admin>
```

### ✅ Checkpoint: Dashboard & Hak Akses Menu

1. Login sebagai **admin** (`admin@larashop.test` / `password`) → dashboard menampilkan statistik, grafik 7 hari, produk terlaris, dan stok menipis.
2. Logout, lalu login sebagai **staff** (`staff@larashop.test`) → menu **Kupon, Banner, Pengguna tidak muncul**.
3. Sebagai staff, buka paksa `http://127.0.0.1:8100/admin/coupons` → muncul halaman **403 Akses Ditolak** (Gate bekerja ✅).
4. Buka menu **Profil Saya**, ganti foto & bio, lalu coba ubah password.

## Langkah 17: CRUD Master Data (dengan Upload File)

Semua modul CRUD di panel admin memakai pola yang sama:

```
index (daftar + cari + pagination)  →  create/edit (1 view "form" untuk keduanya)  →  store/update (Form Request)  →  destroy
```

### 17.1 Trait upload file

Agar kode upload tidak ditulis berulang di setiap controller, kita buat trait:

```bash
php artisan make:trait Http/Controllers/Concerns/HandlesUploads
```

📄 **`app/Http/Controllers/Concerns/HandlesUploads.php`**

```php
<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Helper upload file ke disk "public" (storage/app/public).
 */
trait HandlesUploads
{
    /**
     * Simpan file baru (jika ada) dan hapus file lama.
     * Return path file yang harus disimpan ke database.
     */
    protected function uploadFile(Request $request, string $field, string $folder, ?string $oldPath = null): ?string
    {
        if (! $request->hasFile($field)) {
            return $oldPath;
        }

        $this->deleteFile($oldPath);

        return $request->file($field)->store($folder, 'public');
    }

    protected function deleteFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
```

> 📘 `$request->file('image')->store('categories', 'public')` menyimpan file ke `storage/app/public/categories/namaacak.jpg` dan mengembalikan path `categories/namaacak.jpg` untuk disimpan di database. Berkat `php artisan storage:link`, file bisa dibuka di `http://127.0.0.1:8100/storage/categories/namaacak.jpg`.

### 17.2 Form Request (validasi)

Satu Form Request dipakai untuk **store** dan **update** sekaligus.

```bash
php artisan make:request Admin/CategoryRequest
php artisan make:request Admin/BrandRequest
php artisan make:request Admin/TagRequest
php artisan make:request Admin/CourierRequest
php artisan make:request Admin/CouponRequest
php artisan make:request Admin/BannerRequest
php artisan make:request Admin/ProductRequest
php artisan make:request Admin/UserRequest
```

📄 **`app/Http/Requests/Admin/CategoryRequest.php`**

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses sudah dijaga middleware role:admin,staff
    }

    public function rules(): array
    {
        return [
            // ignore(): saat update, nama milik kategori ini sendiri tidak dianggap duplikat
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->ignore($this->route('category'))],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_active' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama kategori', 'image' => 'gambar'];
    }
}
```

> 📘 `$this->route('category')` mengambil model Category dari URL (`/admin/categories/{category}`). Saat **store**, nilainya `null`, sehingga `ignore(null)` tidak mengabaikan apa pun.

📄 **`app/Http/Requests/Admin/BrandRequest.php`**

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('brands')->ignore($this->route('brand'))],
            'description' => ['nullable', 'string', 'max:1000'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ];
    }
}
```

📄 **`app/Http/Requests/Admin/TagRequest.php`**

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('tags')->ignore($this->route('tag'))],
        ];
    }
}
```

📄 **`app/Http/Requests/Admin/CourierRequest.php`**

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'alpha_dash', 'max:50', Rule::unique('couriers')->ignore($this->route('courier'))],
            'service' => ['required', 'string', 'max:50'],
            'cost' => ['required', 'integer', 'min:0'],
            'estimate' => ['required', 'string', 'max:50'],
            'is_active' => ['boolean'],
        ];
    }
}
```

📄 **`app/Http/Requests/Admin/CouponRequest.php`**

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Ubah kode kupon menjadi huruf besar sebelum divalidasi
    protected function prepareForValidation(): void
    {
        $this->merge(['code' => strtoupper((string) $this->code)]);
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'alpha_dash', 'max:30', Rule::unique('coupons')->ignore($this->route('coupon'))],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in(['fixed', 'percent'])],
            'value' => ['required', 'integer', 'min:1', Rule::when($this->type === 'percent', ['max:100'])],
            'min_purchase' => ['required', 'integer', 'min:0'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['boolean'],
        ];
    }
}
```

📄 **`app/Http/Requests/Admin/BannerRequest.php`**

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class BannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            // Gambar wajib saat membuat banner baru, opsional saat edit
            'image' => [$this->isMethod('post') ? 'required' : 'nullable', 'image', 'max:4096'],
            'link' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ];
    }
}
```

### 17.3 CRUD Kategori (contoh lengkap)

📄 **`app/Http/Controllers/Admin/CategoryController.php`**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    use HandlesUploads;

    public function index(Request $request)
    {
        $categories = Category::withCount('products')
            ->when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => new Category(['is_active' => true])]);
    }

    public function store(CategoryRequest $request)
    {
        $data = $request->validated();
        $data['image'] = $this->uploadFile($request, 'image', 'categories');

        Category::create($data);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $data = $request->validated();
        $data['image'] = $this->uploadFile($request, 'image', 'categories', $category->image);

        $category->update($data);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category)
    {
        // Foreign key products.category_id memakai restrictOnDelete
        if ($category->products()->exists()) {
            return back()->with('error', 'Kategori tidak bisa dihapus karena masih memiliki produk.');
        }

        $this->deleteFile($category->image);
        $category->delete();

        return back()->with('success', 'Kategori berhasil dihapus.');
    }
}
```

> 📘 **Alur upload pada `update()`:** jika admin memilih gambar baru → file lama dihapus → file baru disimpan. Jika tidak memilih gambar → path lama tetap dipakai.

📄 **`resources/views/admin/categories/index.blade.php`**

```blade
<x-layouts.admin title="Kategori">
    <x-page-header title="Kategori" description="Kelompokkan produk berdasarkan kategori.">
        <x-slot:actions>
            <a href="{{ route('admin.categories.create') }}" class="btn btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Kategori</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <form class="flex gap-3 border-b border-slate-100 p-4">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari kategori..." class="form-input max-w-xs">
            <button class="btn btn-secondary">Cari</button>
        </form>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Kategori</th><th>Jumlah Produk</th><th>Status</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($categories as $category)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $category->image_url }}" alt="" class="size-10 rounded-lg object-cover">
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $category->name }}</p>
                                        <p class="text-xs text-slate-500">/{{ $category->slug }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $category->products_count }} produk</td>
                            <td>
                                <x-badge :color="$category->is_active ? 'green' : 'slate'">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <x-edit-button :href="route('admin.categories.edit', $category)" />
                                <x-delete-button :action="route('admin.categories.destroy', $category)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-10 text-center text-slate-500">Belum ada kategori.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $categories->links() }}</div>
    </div>
</x-layouts.admin>
```

📄 **`resources/views/admin/categories/form.blade.php`**

```blade
{{-- Satu view untuk Tambah & Edit: dibedakan dengan $category->exists --}}
<x-layouts.admin :title="$category->exists ? 'Edit Kategori' : 'Tambah Kategori'">
    <x-page-header :title="$category->exists ? 'Edit Kategori' : 'Tambah Kategori'" />

    <form method="POST" enctype="multipart/form-data"
        action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
        class="card max-w-2xl space-y-5 p-6">
        @csrf
        @if ($category->exists)
            @method('PUT')
        @endif

        <x-form.input name="name" label="Nama Kategori" :value="$category->name" required />
        <x-form.textarea name="description" label="Deskripsi" :value="$category->description" />
        <x-form.file name="image" label="Gambar" :current="$category->image ? $category->image_url : null" />
        <x-form.checkbox name="is_active" label="Aktif" description="Kategori tampil di aplikasi toko" :checked="$category->is_active" />

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.admin>
```

> ⚠️ Form yang mengirim file **wajib** memakai `enctype="multipart/form-data"`. Tanpa itu, `$request->file()` selalu `null`.
>
> 📘 HTML hanya mendukung method `GET` & `POST`. Untuk `PUT`/`PATCH`/`DELETE`, Blade memakai `@method('PUT')` (*method spoofing*).

### 17.4 CRUD Brand

📄 **`app/Http/Controllers/Admin/BrandController.php`**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Models\Brand;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    use HandlesUploads;

    public function index(Request $request)
    {
        $brands = Brand::withCount('products')
            ->when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.brands.index', compact('brands'));
    }

    public function create()
    {
        return view('admin.brands.form', ['brand' => new Brand]);
    }

    public function store(BrandRequest $request)
    {
        $data = $request->validated();
        $data['logo'] = $this->uploadFile($request, 'logo', 'brands');

        Brand::create($data);

        return redirect()->route('admin.brands.index')->with('success', 'Brand berhasil ditambahkan.');
    }

    public function edit(Brand $brand)
    {
        return view('admin.brands.form', compact('brand'));
    }

    public function update(BrandRequest $request, Brand $brand)
    {
        $data = $request->validated();
        $data['logo'] = $this->uploadFile($request, 'logo', 'brands', $brand->logo);

        $brand->update($data);

        return redirect()->route('admin.brands.index')->with('success', 'Brand berhasil diperbarui.');
    }

    public function destroy(Brand $brand)
    {
        // products.brand_id memakai nullOnDelete -> produk tetap ada, brand-nya menjadi null
        $this->deleteFile($brand->logo);
        $brand->delete();

        return back()->with('success', 'Brand berhasil dihapus.');
    }
}
```

📄 **`resources/views/admin/brands/index.blade.php`**

```blade
<x-layouts.admin title="Brand">
    <x-page-header title="Brand" description="Daftar merek produk.">
        <x-slot:actions>
            <a href="{{ route('admin.brands.create') }}" class="btn btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Brand</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <form class="flex gap-3 border-b border-slate-100 p-4">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari brand..." class="form-input max-w-xs">
            <button class="btn btn-secondary">Cari</button>
        </form>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Brand</th><th>Deskripsi</th><th>Jumlah Produk</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($brands as $brand)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $brand->logo_url }}" alt="" class="size-10 rounded-lg object-cover">
                                    <p class="font-medium text-slate-900">{{ $brand->name }}</p>
                                </div>
                            </td>
                            <td class="max-w-xs truncate text-slate-500">{{ $brand->description ?? '-' }}</td>
                            <td>{{ $brand->products_count }} produk</td>
                            <td class="text-right whitespace-nowrap">
                                <x-edit-button :href="route('admin.brands.edit', $brand)" />
                                <x-delete-button :action="route('admin.brands.destroy', $brand)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-10 text-center text-slate-500">Belum ada brand.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $brands->links() }}</div>
    </div>
</x-layouts.admin>
```

📄 **`resources/views/admin/brands/form.blade.php`**

```blade
<x-layouts.admin :title="$brand->exists ? 'Edit Brand' : 'Tambah Brand'">
    <x-page-header :title="$brand->exists ? 'Edit Brand' : 'Tambah Brand'" />

    <form method="POST" enctype="multipart/form-data"
        action="{{ $brand->exists ? route('admin.brands.update', $brand) : route('admin.brands.store') }}"
        class="card max-w-2xl space-y-5 p-6">
        @csrf
        @if ($brand->exists)
            @method('PUT')
        @endif

        <x-form.input name="name" label="Nama Brand" :value="$brand->name" required />
        <x-form.textarea name="description" label="Deskripsi" :value="$brand->description" />
        <x-form.file name="logo" label="Logo" :current="$brand->logo ? $brand->logo_url : null" />

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.brands.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.admin>
```

### 17.5 CRUD Tag

📄 **`app/Http/Controllers/Admin/TagController.php`**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TagRequest;
use App\Models\Tag;
use Illuminate\Http\Request;

class TagController extends Controller
{
    public function index(Request $request)
    {
        $tags = Tag::withCount('products')
            ->when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.tags.index', compact('tags'));
    }

    public function create()
    {
        return view('admin.tags.form', ['tag' => new Tag]);
    }

    public function store(TagRequest $request)
    {
        Tag::create($request->validated());

        return redirect()->route('admin.tags.index')->with('success', 'Tag berhasil ditambahkan.');
    }

    public function edit(Tag $tag)
    {
        return view('admin.tags.form', compact('tag'));
    }

    public function update(TagRequest $request, Tag $tag)
    {
        $tag->update($request->validated());

        return redirect()->route('admin.tags.index')->with('success', 'Tag berhasil diperbarui.');
    }

    public function destroy(Tag $tag)
    {
        $tag->delete(); // baris di pivot product_tag ikut terhapus (cascadeOnDelete)

        return back()->with('success', 'Tag berhasil dihapus.');
    }
}
```

📄 **`resources/views/admin/tags/index.blade.php`**

```blade
<x-layouts.admin title="Tag">
    <x-page-header title="Tag" description="Label untuk memudahkan pencarian produk.">
        <x-slot:actions>
            <a href="{{ route('admin.tags.create') }}" class="btn btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Tag</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <form class="flex gap-3 border-b border-slate-100 p-4">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari tag..." class="form-input max-w-xs">
            <button class="btn btn-secondary">Cari</button>
        </form>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Nama Tag</th><th>Slug</th><th>Dipakai di</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tags as $tag)
                        <tr>
                            <td><x-badge color="indigo"># {{ $tag->name }}</x-badge></td>
                            <td class="text-slate-500">{{ $tag->slug }}</td>
                            <td>{{ $tag->products_count }} produk</td>
                            <td class="text-right whitespace-nowrap">
                                <x-edit-button :href="route('admin.tags.edit', $tag)" />
                                <x-delete-button :action="route('admin.tags.destroy', $tag)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-10 text-center text-slate-500">Belum ada tag.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $tags->links() }}</div>
    </div>
</x-layouts.admin>
```

📄 **`resources/views/admin/tags/form.blade.php`**

```blade
<x-layouts.admin :title="$tag->exists ? 'Edit Tag' : 'Tambah Tag'">
    <x-page-header :title="$tag->exists ? 'Edit Tag' : 'Tambah Tag'" />

    <form method="POST" action="{{ $tag->exists ? route('admin.tags.update', $tag) : route('admin.tags.store') }}" class="card max-w-xl space-y-5 p-6">
        @csrf
        @if ($tag->exists)
            @method('PUT')
        @endif

        <x-form.input name="name" label="Nama Tag" :value="$tag->name" required />

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.tags.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.admin>
```

### 17.6 CRUD Kurir

📄 **`app/Http/Controllers/Admin/CourierController.php`**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CourierRequest;
use App\Models\Courier;

class CourierController extends Controller
{
    public function index()
    {
        $couriers = Courier::withCount('orders')->orderBy('name')->paginate(10);

        return view('admin.couriers.index', compact('couriers'));
    }

    public function create()
    {
        return view('admin.couriers.form', ['courier' => new Courier(['is_active' => true])]);
    }

    public function store(CourierRequest $request)
    {
        Courier::create($request->validated());

        return redirect()->route('admin.couriers.index')->with('success', 'Kurir berhasil ditambahkan.');
    }

    public function edit(Courier $courier)
    {
        return view('admin.couriers.form', compact('courier'));
    }

    public function update(CourierRequest $request, Courier $courier)
    {
        $courier->update($request->validated());

        return redirect()->route('admin.couriers.index')->with('success', 'Kurir berhasil diperbarui.');
    }

    public function destroy(Courier $courier)
    {
        $courier->delete(); // orders.courier_id menjadi null (nullOnDelete)

        return back()->with('success', 'Kurir berhasil dihapus.');
    }
}
```

📄 **`resources/views/admin/couriers/index.blade.php`**

```blade
<x-layouts.admin title="Kurir">
    <x-page-header title="Kurir" description="Jasa pengiriman & ongkos kirim (flat).">
        <x-slot:actions>
            <a href="{{ route('admin.couriers.create') }}" class="btn btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Kurir</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Kurir</th><th>Kode</th><th>Ongkir</th><th>Estimasi</th><th>Dipakai</th><th>Status</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($couriers as $courier)
                        <tr>
                            <td class="font-medium text-slate-900">{{ $courier->name }} <span class="text-slate-500">{{ $courier->service }}</span></td>
                            <td class="text-slate-500">{{ $courier->code }}</td>
                            <td>{{ rupiah($courier->cost) }}</td>
                            <td>{{ $courier->estimate }}</td>
                            <td>{{ $courier->orders_count }} pesanan</td>
                            <td><x-badge :color="$courier->is_active ? 'green' : 'slate'">{{ $courier->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                            <td class="text-right whitespace-nowrap">
                                <x-edit-button :href="route('admin.couriers.edit', $courier)" />
                                <x-delete-button :action="route('admin.couriers.destroy', $courier)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-500">Belum ada kurir.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $couriers->links() }}</div>
    </div>
</x-layouts.admin>
```

📄 **`resources/views/admin/couriers/form.blade.php`**

```blade
<x-layouts.admin :title="$courier->exists ? 'Edit Kurir' : 'Tambah Kurir'">
    <x-page-header :title="$courier->exists ? 'Edit Kurir' : 'Tambah Kurir'" />

    <form method="POST" action="{{ $courier->exists ? route('admin.couriers.update', $courier) : route('admin.couriers.store') }}" class="card max-w-2xl space-y-5 p-6">
        @csrf
        @if ($courier->exists)
            @method('PUT')
        @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.input name="name" label="Nama Kurir" :value="$courier->name" placeholder="JNE" required />
            <x-form.input name="service" label="Layanan" :value="$courier->service" placeholder="REG" required />
            <x-form.input name="code" label="Kode Unik" :value="$courier->code" placeholder="jne-reg" required />
            <x-form.input name="cost" type="number" label="Ongkir (Rp)" :value="$courier->cost" min="0" required />
            <x-form.input name="estimate" label="Estimasi" :value="$courier->estimate" placeholder="2-3 hari" required />
        </div>
        <x-form.checkbox name="is_active" label="Aktif" description="Bisa dipilih saat checkout" :checked="$courier->is_active" />

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.couriers.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.admin>
```

### 17.7 CRUD Kupon (khusus admin)

Route kupon & banner berada di dalam group `->middleware('can:manage-marketing')`, sehingga controller tidak perlu mengecek hak akses lagi.

📄 **`app/Http/Controllers/Admin/CouponController.php`**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponRequest;
use App\Models\Coupon;

class CouponController extends Controller
{
    public function index()
    {
        // withCount('users') = berapa kali kupon sudah dipakai (dari tabel pivot coupon_user)
        $coupons = Coupon::withCount('users')->latest()->paginate(10);

        return view('admin.coupons.index', compact('coupons'));
    }

    public function create()
    {
        return view('admin.coupons.form', ['coupon' => new Coupon(['type' => 'fixed', 'min_purchase' => 0, 'is_active' => true])]);
    }

    public function store(CouponRequest $request)
    {
        Coupon::create($request->validated());

        return redirect()->route('admin.coupons.index')->with('success', 'Kupon berhasil ditambahkan.');
    }

    public function edit(Coupon $coupon)
    {
        return view('admin.coupons.form', compact('coupon'));
    }

    public function update(CouponRequest $request, Coupon $coupon)
    {
        $coupon->update($request->validated());

        return redirect()->route('admin.coupons.index')->with('success', 'Kupon berhasil diperbarui.');
    }

    public function destroy(Coupon $coupon)
    {
        $coupon->delete();

        return back()->with('success', 'Kupon berhasil dihapus.');
    }
}
```

📄 **`resources/views/admin/coupons/index.blade.php`**

```blade
<x-layouts.admin title="Kupon">
    <x-page-header title="Kupon Diskon" description="Kode promo yang bisa dipakai customer saat checkout.">
        <x-slot:actions>
            <a href="{{ route('admin.coupons.create') }}" class="btn btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Kupon</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Kode</th><th>Potongan</th><th>Min. Belanja</th><th>Pemakaian</th><th>Berlaku Sampai</th><th>Status</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($coupons as $coupon)
                        <tr>
                            <td>
                                <p class="font-mono font-semibold text-slate-900">{{ $coupon->code }}</p>
                                <p class="max-w-xs truncate text-xs text-slate-500">{{ $coupon->description }}</p>
                            </td>
                            <td>{{ $coupon->type === 'percent' ? $coupon->value.'%' : rupiah($coupon->value) }}</td>
                            <td>{{ rupiah($coupon->min_purchase) }}</td>
                            <td>{{ $coupon->users_count }} / {{ $coupon->usage_limit ?? '∞' }}</td>
                            <td>{{ $coupon->expires_at?->translatedFormat('d M Y H:i') ?? '-' }}</td>
                            <td>
                                @if ($coupon->expires_at?->isPast())
                                    <x-badge color="red">Kedaluwarsa</x-badge>
                                @else
                                    <x-badge :color="$coupon->is_active ? 'green' : 'slate'">{{ $coupon->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <x-edit-button :href="route('admin.coupons.edit', $coupon)" />
                                <x-delete-button :action="route('admin.coupons.destroy', $coupon)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-500">Belum ada kupon.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $coupons->links() }}</div>
    </div>
</x-layouts.admin>
```

📄 **`resources/views/admin/coupons/form.blade.php`**

```blade
<x-layouts.admin :title="$coupon->exists ? 'Edit Kupon' : 'Tambah Kupon'">
    <x-page-header :title="$coupon->exists ? 'Edit Kupon' : 'Tambah Kupon'" />

    <form method="POST" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="card max-w-3xl space-y-5 p-6">
        @csrf
        @if ($coupon->exists)
            @method('PUT')
        @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.input name="code" label="Kode Kupon" :value="$coupon->code" placeholder="HEMAT10" class="uppercase" required />
            <x-form.select name="type" label="Tipe Potongan" :options="['fixed' => 'Nominal (Rp)', 'percent' => 'Persentase (%)']" :value="$coupon->type" />
            <x-form.input name="value" type="number" label="Nilai Potongan" :value="$coupon->value" hint="Isi nominal Rupiah atau angka persen" required />
            <x-form.input name="max_discount" type="number" label="Maks. Potongan (Rp)" :value="$coupon->max_discount" hint="Khusus tipe persen, kosongkan jika tanpa batas" />
            <x-form.input name="min_purchase" type="number" label="Minimal Belanja (Rp)" :value="$coupon->min_purchase" required />
            <x-form.input name="usage_limit" type="number" label="Kuota Pemakaian" :value="$coupon->usage_limit" hint="Kosongkan jika tanpa batas" />
            <x-form.input name="starts_at" type="datetime-local" label="Mulai Berlaku" :value="$coupon->starts_at?->format('Y-m-d\TH:i')" />
            <x-form.input name="expires_at" type="datetime-local" label="Berakhir" :value="$coupon->expires_at?->format('Y-m-d\TH:i')" />
        </div>
        <x-form.input name="description" label="Deskripsi" :value="$coupon->description" />
        <x-form.checkbox name="is_active" label="Aktif" :checked="$coupon->is_active" />

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.coupons.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.admin>
```

### 17.8 CRUD Banner (khusus admin)

📄 **`app/Http/Controllers/Admin/BannerController.php`**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BannerRequest;
use App\Models\Banner;

class BannerController extends Controller
{
    use HandlesUploads;

    public function index()
    {
        $banners = Banner::orderBy('sort_order')->paginate(10);

        return view('admin.banners.index', compact('banners'));
    }

    public function create()
    {
        return view('admin.banners.form', ['banner' => new Banner(['sort_order' => 0, 'is_active' => true])]);
    }

    public function store(BannerRequest $request)
    {
        $data = $request->validated();
        $data['image'] = $this->uploadFile($request, 'image', 'banners');

        Banner::create($data);

        return redirect()->route('admin.banners.index')->with('success', 'Banner berhasil ditambahkan.');
    }

    public function edit(Banner $banner)
    {
        return view('admin.banners.form', compact('banner'));
    }

    public function update(BannerRequest $request, Banner $banner)
    {
        $data = $request->validated();
        $data['image'] = $this->uploadFile($request, 'image', 'banners', $banner->image);

        $banner->update($data);

        return redirect()->route('admin.banners.index')->with('success', 'Banner berhasil diperbarui.');
    }

    public function destroy(Banner $banner)
    {
        $this->deleteFile($banner->image);
        $banner->delete();

        return back()->with('success', 'Banner berhasil dihapus.');
    }
}
```

📄 **`resources/views/admin/banners/index.blade.php`**

```blade
<x-layouts.admin title="Banner">
    <x-page-header title="Banner" description="Slide promosi di halaman beranda aplikasi toko.">
        <x-slot:actions>
            <a href="{{ route('admin.banners.create') }}" class="btn btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Banner</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($banners as $banner)
            <div class="card overflow-hidden">
                <img src="{{ $banner->image_url }}" alt="" class="aspect-[16/7] w-full object-cover">
                <div class="space-y-3 p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold">{{ $banner->title }}</p>
                            <p class="text-sm text-slate-500">{{ $banner->subtitle }}</p>
                        </div>
                        <x-badge :color="$banner->is_active ? 'green' : 'slate'">{{ $banner->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-100 pt-3 text-sm text-slate-500">
                        <span>Urutan #{{ $banner->sort_order }}</span>
                        <div>
                            <x-edit-button :href="route('admin.banners.edit', $banner)" />
                            <x-delete-button :action="route('admin.banners.destroy', $banner)" />
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="card p-10 text-center text-slate-500 sm:col-span-2 xl:col-span-3">Belum ada banner.</div>
        @endforelse
    </div>

    {{ $banners->links() }}
</x-layouts.admin>
```

📄 **`resources/views/admin/banners/form.blade.php`**

```blade
<x-layouts.admin :title="$banner->exists ? 'Edit Banner' : 'Tambah Banner'">
    <x-page-header :title="$banner->exists ? 'Edit Banner' : 'Tambah Banner'" />

    <form method="POST" enctype="multipart/form-data"
        action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}"
        class="card max-w-2xl space-y-5 p-6">
        @csrf
        @if ($banner->exists)
            @method('PUT')
        @endif

        <x-form.input name="title" label="Judul" :value="$banner->title" required />
        <x-form.input name="subtitle" label="Sub Judul" :value="$banner->subtitle" />
        <x-form.file name="image" label="Gambar Banner" :current="$banner->exists ? $banner->image_url : null" hint="Rasio 16:6 disarankan. Maks 4 MB." />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.input name="link" label="Link Tujuan" :value="$banner->link" placeholder="/products?category=elektronik" />
            <x-form.input name="sort_order" type="number" label="Urutan" :value="$banner->sort_order" min="0" required />
        </div>
        <x-form.checkbox name="is_active" label="Aktif" :checked="$banner->is_active" />

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.banners.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.admin>
```

### ✅ Checkpoint: CRUD Master Data

1. Tambah kategori **"Mainan Anak"** + upload gambar → slug otomatis `mainan-anak`, gambar tampil di tabel.
2. Edit kategori, ganti gambar → cek folder `storage/app/public/categories`: file lama **terhapus**.
3. Tambah kategori dengan nama yang sudah ada → muncul error **"Nama kategori sudah ada sebelumnya."**
4. Hapus kategori **Buku** (masih punya produk) → ditolak dengan pesan error.
5. Tambah kupon dengan tipe persen dan nilai 150 → error validasi (maks 100).

## Langkah 18: CRUD Produk (Multiple Upload + Many-to-Many)

Modul produk memakai semua konsep sekaligus: **Policy**, **upload thumbnail**, **multiple upload galeri** (One-to-Many `product_images`), dan **Many-to-Many** dengan tag.

📄 **`app/Http/Requests/Admin/ProductRequest.php`**

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi detail dilakukan ProductPolicy di controller
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:50', Rule::unique('products')->ignore($this->route('product'))],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'integer', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'weight' => ['required', 'integer', 'min:0'],
            'thumbnail' => ['nullable', 'image', 'max:2048'],
            'images' => ['nullable', 'array', 'max:5'],      // upload banyak file sekaligus
            'images.*' => ['image', 'max:2048'],
            'delete_images' => ['nullable', 'array'],
            'delete_images.*' => ['integer'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['exists:tags,id'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id' => 'kategori',
            'brand_id' => 'brand',
            'name' => 'nama produk',
            'price' => 'harga',
            'stock' => 'stok',
            'weight' => 'berat',
            'images.*' => 'foto galeri',
        ];
    }
}
```

📄 **`app/Http/Controllers/Admin/ProductController.php`**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    use HandlesUploads;

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Product::class);

        $products = Product::with(['category', 'brand'])
            ->applyFilters($request->only('search', 'category'))
            ->when($request->stock === 'low', fn ($query) => $query->lowStock())
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = Category::orderBy('name')->pluck('name', 'slug');

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        Gate::authorize('create', Product::class);

        return view('admin.products.form', [
            'product' => new Product(['is_active' => true]),
            ...$this->formOptions(),
        ]);
    }

    public function store(ProductRequest $request)
    {
        Gate::authorize('create', Product::class);

        $data = $request->safe()->except(['thumbnail', 'images', 'delete_images', 'tags']);
        $data['thumbnail'] = $this->uploadFile($request, 'thumbnail', 'products');

        $product = Product::create($data);

        // Many-to-Many: sync() menyamakan isi tabel pivot dengan array id yang dikirim
        $product->tags()->sync($request->validated('tags', []));
        $this->syncGallery($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product)
    {
        Gate::authorize('update', $product);

        $product->load(['tags', 'images']);

        return view('admin.products.form', [
            'product' => $product,
            ...$this->formOptions(),
        ]);
    }

    public function update(ProductRequest $request, Product $product)
    {
        Gate::authorize('update', $product);

        $data = $request->safe()->except(['thumbnail', 'images', 'delete_images', 'tags']);
        $data['thumbnail'] = $this->uploadFile($request, 'thumbnail', 'products', $product->thumbnail);

        $product->update($data);
        $product->tags()->sync($request->validated('tags', []));
        $this->syncGallery($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        Gate::authorize('delete', $product); // staff akan mendapat 403

        $this->deleteFile($product->thumbnail);
        $product->images->each(fn (ProductImage $image) => $this->deleteFile($image->path));

        $product->delete(); // product_images & product_tag ikut terhapus (cascade)

        return back()->with('success', 'Produk berhasil dihapus.');
    }

    protected function formOptions(): array
    {
        return [
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'brands' => Brand::orderBy('name')->pluck('name', 'id'),
            'tags' => Tag::orderBy('name')->get(),
        ];
    }

    /**
     * Hapus foto galeri yang dicentang & simpan foto galeri baru (multiple upload).
     */
    protected function syncGallery(Request $request, Product $product): void
    {
        $product->images()
            ->whereIn('id', $request->input('delete_images', []))
            ->get()
            ->each(function (ProductImage $image) {
                $this->deleteFile($image->path);
                $image->delete();
            });

        $nextOrder = (int) $product->images()->max('sort_order');

        foreach ($request->file('images', []) as $file) {
            $product->images()->create([
                'path' => $file->store('products/gallery', 'public'),
                'sort_order' => ++$nextOrder,
            ]);
        }
    }
}
```

> 📘 **Poin penting:**
> - `Gate::authorize('delete', $product)` memanggil `ProductPolicy@delete`. Jika `false` → **403**.
> - `$request->safe()->except([...])` mengambil data tervalidasi **kecuali** field file & tag (diproses terpisah).
> - `$product->tags()->sync([1, 3])` menyamakan isi tabel pivot: tag yang tidak dikirim akan dilepas, tag baru akan dipasang.
> - Input multiple upload ditulis `name="images[]" multiple`, lalu diakses dengan `$request->file('images', [])`.

📄 **`resources/views/admin/products/index.blade.php`**

```blade
<x-layouts.admin title="Produk">
    <x-page-header title="Produk" description="Kelola katalog produk toko.">
        <x-slot:actions>
            @can('create', App\Models\Product::class)
                <a href="{{ route('admin.products.create') }}" class="btn btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Produk</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <form class="flex flex-wrap gap-3 border-b border-slate-100 p-4">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama / SKU..." class="form-input max-w-xs">
            <select name="category" class="form-input w-auto">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $slug => $name)
                    <option value="{{ $slug }}" @selected(request('category') === $slug)>{{ $name }}</option>
                @endforeach
            </select>
            <select name="stock" class="form-input w-auto">
                <option value="">Semua Stok</option>
                <option value="low" @selected(request('stock') === 'low')>Stok Menipis</option>
            </select>
            <button class="btn btn-secondary">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $product->thumbnail_url }}" alt="" class="size-12 rounded-lg object-cover">
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $product->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $product->sku }} · {{ $product->brand?->name ?? 'Tanpa brand' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $product->category->name }}</td>
                            <td class="font-medium">{{ rupiah($product->price) }}</td>
                            <td>
                                <x-badge :color="$product->stock <= config('shop.low_stock_threshold') ? 'red' : 'slate'">{{ $product->stock }}</x-badge>
                            </td>
                            <td class="space-x-1">
                                <x-badge :color="$product->is_active ? 'green' : 'slate'">{{ $product->is_active ? 'Aktif' : 'Draft' }}</x-badge>
                                @if ($product->is_featured)
                                    <x-badge color="yellow">Unggulan</x-badge>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @can('update', $product)
                                    <x-edit-button :href="route('admin.products.edit', $product)" />
                                @endcan
                                {{-- Tombol hapus hanya muncul untuk admin (ProductPolicy@delete) --}}
                                @can('delete', $product)
                                    <x-delete-button :action="route('admin.products.destroy', $product)" message="Hapus produk {{ $product->name }}?" />
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-slate-500">Produk tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $products->links() }}</div>
    </div>
</x-layouts.admin>
```

📄 **`resources/views/admin/products/form.blade.php`**

```blade
<x-layouts.admin :title="$product->exists ? 'Edit Produk' : 'Tambah Produk'">
    <x-page-header :title="$product->exists ? 'Edit Produk' : 'Tambah Produk'" />

    <form method="POST" enctype="multipart/form-data"
        action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
        class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if ($product->exists)
            @method('PUT')
        @endif

        {{-- Kolom kiri --}}
        <div class="space-y-6 lg:col-span-2">
            <div class="card space-y-5 p-6">
                <h3 class="font-semibold">Informasi Produk</h3>
                <x-form.input name="name" label="Nama Produk" :value="$product->name" required />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form.input name="sku" label="SKU" :value="$product->sku" placeholder="SKU-0001" required />
                    <x-form.select name="category_id" label="Kategori" :options="$categories" :value="$product->category_id" placeholder="- Pilih Kategori -" required />
                    <x-form.select name="brand_id" label="Brand" :options="$brands" :value="$product->brand_id" placeholder="- Tanpa Brand -" />
                    <x-form.input name="weight" type="number" label="Berat (gram)" :value="$product->weight ?? 0" min="0" required />
                </div>
                <x-form.textarea name="description" label="Deskripsi" :value="$product->description" rows="6" />
            </div>

            <div class="card space-y-5 p-6">
                <h3 class="font-semibold">Galeri Foto <span class="text-sm font-normal text-slate-500">(maks. 5 foto sekaligus)</span></h3>

                @if ($product->exists && $product->images->isNotEmpty())
                    <div class="grid grid-cols-3 gap-3 sm:grid-cols-5">
                        @foreach ($product->images as $image)
                            <label class="group relative block cursor-pointer">
                                <img src="{{ $image->url }}" alt="" class="aspect-square w-full rounded-lg object-cover ring-1 ring-slate-200">
                                <span class="absolute inset-x-1 bottom-1 flex items-center gap-1 rounded bg-white/90 px-1.5 py-0.5 text-[11px] text-rose-600">
                                    <input type="checkbox" name="delete_images[]" value="{{ $image->id }}" class="accent-rose-600"> Hapus
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif

                <input type="file" name="images[]" multiple accept="image/*"
                    class="block w-full text-sm text-slate-500 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100">
                @error('images')
                    <p class="form-error">{{ $message }}</p>
                @enderror
                @error('images.*')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Kolom kanan --}}
        <div class="space-y-6">
            <div class="card space-y-5 p-6">
                <h3 class="font-semibold">Harga & Stok</h3>
                <x-form.input name="price" type="number" label="Harga (Rp)" :value="$product->price" min="0" required />
                <x-form.input name="stock" type="number" label="Stok" :value="$product->stock ?? 0" min="0" required />
            </div>

            <div class="card space-y-5 p-6">
                <h3 class="font-semibold">Thumbnail</h3>
                <x-form.file name="thumbnail" :current="$product->exists ? $product->thumbnail_url : null" />
            </div>

            <div class="card space-y-3 p-6">
                <h3 class="font-semibold">Tag</h3>
                {{-- Many-to-Many: pilih banyak tag --}}
                @php $selectedTags = old('tags', $product->exists ? $product->tags->pluck('id')->all() : []); @endphp
                <div class="flex flex-wrap gap-2">
                    @foreach ($tags as $tag)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="tags[]" value="{{ $tag->id }}" class="peer sr-only" @checked(in_array($tag->id, $selectedTags))>
                            <span class="inline-block rounded-full px-3 py-1 text-xs font-medium text-slate-600 ring-1 ring-slate-300 peer-checked:bg-indigo-600 peer-checked:text-white peer-checked:ring-indigo-600">
                                {{ $tag->name }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="card space-y-4 p-6">
                <x-form.checkbox name="is_active" label="Aktif" description="Tampilkan produk di toko" :checked="$product->is_active" />
                <x-form.checkbox name="is_featured" label="Produk Unggulan" description="Tampil di halaman beranda" :checked="$product->is_featured" />
            </div>

            <div class="flex gap-3">
                <a href="{{ route('admin.products.index') }}" class="btn btn-secondary flex-1">Batal</a>
                <button class="btn btn-primary flex-1">Simpan</button>
            </div>
        </div>
    </form>
</x-layouts.admin>
```

### ✅ Checkpoint: Produk & Policy

1. Sebagai **admin**: tambah produk dengan thumbnail, 3 foto galeri, dan 2 tag.
2. Edit produk tersebut: centang "Hapus" di 1 foto galeri, upload 1 foto baru, lepas semua tag → simpan.
3. Login sebagai **staff** → tombol 🗑️ (hapus) **tidak muncul** di daftar produk, tetapi tombol edit tetap ada.
4. Uji filter: cari "laravel", pilih kategori, pilih "Stok Menipis".

## Langkah 19: Manajemen Pesanan & Ulasan

### 19.1 Pesanan

📄 **`app/Http/Controllers/Admin/OrderController.php`**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    // Dependency Injection: Laravel otomatis membuat instance OrderService
    public function __construct(protected OrderService $orderService)
    {
        //
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Order::class);

        $orders = Order::with(['user', 'payment'])
            ->withCount('items')
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->when($request->search, function ($query, $search) {
                $query->where(fn ($q) => $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereRelation('user', 'name', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $statusCounts = Order::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.orders.index', compact('orders', 'statusCounts'));
    }

    public function show(Order $order)
    {
        Gate::authorize('view', $order);

        // Eager loading banyak relasi sekaligus (hindari N+1 query)
        $order->load(['user', 'items.product', 'courier', 'coupon', 'payment.verifier', 'shipment', 'histories.user']);

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        Gate::authorize('update', $order);

        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'tracking_number' => ['nullable', 'required_if:status,shipped', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $status = OrderStatus::from($data['status']);

        if (! $order->status->canTransitionTo($status)) {
            return back()->with('error', "Status tidak bisa diubah dari {$order->status->label()} ke {$status->label()}.");
        }

        $this->orderService->changeStatus($order, $status, $request->user(), $data['note'] ?? null, $data['tracking_number'] ?? null);

        return back()->with('success', 'Status pesanan berhasil diperbarui.');
    }

    public function verifyPayment(Request $request, Order $order)
    {
        Gate::authorize('update', $order);

        if (! $order->isPending() || blank($order->payment?->proof)) {
            return back()->with('error', 'Pembayaran ini tidak dapat diverifikasi.');
        }

        $this->orderService->verifyPayment($order, $request->user());

        return back()->with('success', 'Pembayaran berhasil diverifikasi.');
    }

    public function rejectPayment(Request $request, Order $order)
    {
        Gate::authorize('update', $order);

        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $this->orderService->rejectPayment($order, $request->user(), $data['reason']);

        return back()->with('success', 'Bukti pembayaran ditolak. Customer dapat mengunggah ulang.');
    }
}
```

> 📘 `Rule::enum(OrderStatus::class)` memastikan nilai `status` adalah salah satu *case* enum. `required_if:status,shipped` membuat no. resi wajib diisi hanya saat status diubah menjadi **Dikirim**.

📄 **`resources/views/admin/orders/index.blade.php`**

```blade
<x-layouts.admin title="Pesanan">
    <x-page-header title="Pesanan" description="Pantau dan proses pesanan pelanggan." />

    {{-- Tab filter status --}}
    <div class="flex gap-2 overflow-x-auto pb-1">
        <a href="{{ route('admin.orders.index') }}" @class(['btn btn-sm whitespace-nowrap', 'btn-primary' => ! request('status'), 'btn-secondary' => request('status')])>
            Semua <span class="opacity-70">{{ $statusCounts->sum() }}</span>
        </a>
        @foreach (App\Enums\OrderStatus::cases() as $status)
            <a href="{{ route('admin.orders.index', ['status' => $status->value]) }}"
                @class(['btn btn-sm whitespace-nowrap', 'btn-primary' => request('status') === $status->value, 'btn-secondary' => request('status') !== $status->value])>
                {{ $status->label() }} <span class="opacity-70">{{ $statusCounts[$status->value] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <div class="card overflow-hidden">
        <form class="flex gap-3 border-b border-slate-100 p-4">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari invoice / nama customer..." class="form-input max-w-sm">
            <button class="btn btn-secondary">Cari</button>
        </form>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Invoice</th><th>Customer</th><th>Item</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Tanggal</th><th></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($orders as $order)
                        <tr>
                            <td class="font-medium text-slate-900">{{ $order->invoice_number }}</td>
                            <td>{{ $order->user->name }}</td>
                            <td>{{ $order->items_count }} item</td>
                            <td class="font-medium">{{ rupiah($order->total) }}</td>
                            <td>
                                @php $payment = $order->payment; @endphp
                                @if ($payment?->status === 'verified')
                                    <x-badge color="green">Terverifikasi</x-badge>
                                @elseif ($payment?->status === 'rejected')
                                    <x-badge color="red">Ditolak</x-badge>
                                @elseif ($payment?->proof)
                                    <x-badge color="blue">Perlu dicek</x-badge>
                                @else
                                    <x-badge>Belum bayar</x-badge>
                                @endif
                            </td>
                            <td><x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge></td>
                            <td class="whitespace-nowrap text-slate-500">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</td>
                            <td class="text-right">
                                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-secondary btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-slate-500">Tidak ada pesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $orders->links() }}</div>
    </div>
</x-layouts.admin>
```

📄 **`resources/views/admin/orders/show.blade.php`**

```blade
<x-layouts.admin title="Detail Pesanan">
    <x-page-header :title="$order->invoice_number" description="Dibuat {{ $order->created_at->translatedFormat('l, d F Y H:i') }}">
        <x-slot:actions>
            <x-badge :color="$order->status->color()" class="px-3 py-1 text-sm">{{ $order->status->label() }}</x-badge>
            <a href="{{ route('admin.orders.index') }}" class="btn btn-secondary">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Item pesanan --}}
            <div class="card overflow-hidden">
                <h3 class="px-6 pt-5 font-semibold">Item Pesanan</h3>
                <div class="overflow-x-auto">
                    <table class="table-base mt-3">
                        <thead><tr><th>Produk</th><th>Harga</th><th>Qty</th><th class="text-right">Subtotal</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>
                                        <div class="flex items-center gap-3">
                                            @if ($item->product)
                                                <img src="{{ $item->product->thumbnail_url }}" alt="" class="size-10 rounded-lg object-cover">
                                            @endif
                                            <span class="font-medium text-slate-900">{{ $item->product_name }}</span>
                                        </div>
                                    </td>
                                    <td>{{ rupiah($item->price) }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td class="text-right">{{ rupiah($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <dl class="space-y-2 border-t border-slate-100 px-6 py-4 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd>{{ rupiah($order->subtotal) }}</dd></div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Diskon @if ($order->coupon) <x-badge color="indigo">{{ $order->coupon->code }}</x-badge> @endif</dt>
                        <dd class="text-rose-600">-{{ rupiah($order->discount) }}</dd>
                    </div>
                    <div class="flex justify-between"><dt class="text-slate-500">Ongkir ({{ $order->courier?->name }} {{ $order->courier?->service }})</dt><dd>{{ rupiah($order->shipping_cost) }}</dd></div>
                    <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-semibold"><dt>Total</dt><dd>{{ rupiah($order->total) }}</dd></div>
                </dl>
            </div>

            {{-- Pembayaran (One-to-One) --}}
            <div class="card p-6">
                <h3 class="font-semibold">Pembayaran</h3>
                @php $payment = $order->payment; @endphp
                <div class="mt-4 grid gap-6 sm:grid-cols-2">
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between"><dt class="text-slate-500">Metode</dt><dd>Transfer Bank</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Bank Pengirim</dt><dd>{{ $payment->bank_name ?? '-' }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Atas Nama</dt><dd>{{ $payment->account_name ?? '-' }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Status</dt>
                            <dd>
                                <x-badge :color="match ($payment->status) { 'verified' => 'green', 'rejected' => 'red', default => 'yellow' }">
                                    {{ match ($payment->status) { 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak', default => 'Menunggu' } }}
                                </x-badge>
                            </dd>
                        </div>
                        @if ($payment->verifier)
                            <div class="flex justify-between"><dt class="text-slate-500">Diproses oleh</dt><dd>{{ $payment->verifier->name }}</dd></div>
                        @endif
                    </dl>

                    <div>
                        @if ($payment->proof_url)
                            <a href="{{ $payment->proof_url }}" target="_blank">
                                <img src="{{ $payment->proof_url }}" alt="Bukti transfer" class="max-h-56 rounded-xl ring-1 ring-slate-200">
                            </a>
                        @else
                            <div class="grid h-40 place-items-center rounded-xl border-2 border-dashed border-slate-200 text-sm text-slate-400">Belum ada bukti transfer</div>
                        @endif
                    </div>
                </div>

                @if ($order->isPending() && $payment->proof && $payment->status === 'pending')
                    <div class="mt-6 flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row">
                        <form method="POST" action="{{ route('admin.orders.payment.verify', $order) }}" data-confirm="Verifikasi pembayaran ini?">
                            @csrf
                            <button class="btn btn-primary"><i data-lucide="badge-check" class="size-4"></i> Verifikasi Pembayaran</button>
                        </form>
                        <form method="POST" action="{{ route('admin.orders.payment.reject', $order) }}" class="flex flex-1 gap-2">
                            @csrf
                            <input name="reason" placeholder="Alasan penolakan..." class="form-input" required>
                            <button class="btn btn-danger">Tolak</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>

        <div class="space-y-6">
            {{-- Ubah status --}}
            @if ($order->status->nextStatuses())
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="card space-y-4 p-6">
                    @csrf
                    @method('PATCH')
                    <h3 class="font-semibold">Ubah Status</h3>
                    <x-form.select name="status" :options="collect($order->status->nextStatuses())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" />
                    <x-form.input name="tracking_number" label="No. Resi" hint="Wajib diisi jika status Dikirim" :value="$order->shipment?->tracking_number" />
                    <x-form.input name="note" label="Catatan (opsional)" />
                    <button class="btn btn-primary w-full">Simpan Status</button>
                </form>
            @endif

            {{-- Customer & pengiriman --}}
            <div class="card space-y-4 p-6 text-sm">
                <h3 class="font-semibold">Customer</h3>
                <div class="flex items-center gap-3">
                    <img src="{{ $order->user->avatar_url }}" alt="" class="size-10 rounded-full">
                    <div>
                        <p class="font-medium">{{ $order->user->name }}</p>
                        <p class="text-slate-500">{{ $order->user->email }}</p>
                    </div>
                </div>
                <div class="border-t border-slate-100 pt-4">
                    <p class="font-medium">{{ $order->recipient_name }} · {{ $order->phone }}</p>
                    <p class="mt-1 text-slate-500">{{ $order->shipping_address }}</p>
                    @if ($order->notes)
                        <p class="mt-3 rounded-lg bg-amber-50 p-3 text-amber-800">Catatan: {{ $order->notes }}</p>
                    @endif
                </div>
                @if ($order->shipment?->tracking_number)
                    <div class="border-t border-slate-100 pt-4">
                        <p class="text-slate-500">No. Resi</p>
                        <p class="font-mono font-semibold">{{ $order->shipment->tracking_number }}</p>
                    </div>
                @endif
            </div>

            {{-- Riwayat status (One-to-Many) --}}
            <div class="card p-6">
                <h3 class="font-semibold">Riwayat</h3>
                <ol class="mt-4 space-y-5 border-l border-slate-200 pl-5">
                    @foreach ($order->histories as $history)
                        <li class="relative">
                            <span class="absolute top-1 -left-[25px] size-2.5 rounded-full bg-indigo-500 ring-4 ring-white"></span>
                            <p class="text-sm font-medium">{{ $history->status->label() }}</p>
                            <p class="text-sm text-slate-500">{{ $history->note }}</p>
                            <p class="mt-0.5 text-xs text-slate-400">{{ $history->created_at->translatedFormat('d M Y H:i') }} · {{ $history->user?->name ?? 'Sistem' }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
</x-layouts.admin>
```

### 19.2 Ulasan

📄 **`app/Http/Controllers/Admin/ReviewController.php`**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $reviews = Review::with(['user', 'product'])
            ->when($request->rating, fn ($query, $rating) => $query->where('rating', $rating))
            ->when($request->filled('approved'), fn ($query) => $query->where('is_approved', $request->boolean('approved')))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.reviews.index', compact('reviews'));
    }

    public function toggle(Review $review)
    {
        Gate::authorize('update', $review);

        $review->update(['is_approved' => ! $review->is_approved]);

        return back()->with('success', $review->is_approved ? 'Ulasan ditampilkan.' : 'Ulasan disembunyikan.');
    }

    public function destroy(Review $review)
    {
        Gate::authorize('delete', $review);

        $review->delete();

        return back()->with('success', 'Ulasan berhasil dihapus.');
    }
}
```

📄 **`resources/views/admin/reviews/index.blade.php`**

```blade
<x-layouts.admin title="Ulasan">
    <x-page-header title="Ulasan Produk" description="Moderasi ulasan dari customer." />

    <div class="card overflow-hidden">
        <form class="flex flex-wrap gap-3 border-b border-slate-100 p-4">
            <select name="rating" class="form-input w-auto">
                <option value="">Semua Rating</option>
                @foreach (range(5, 1) as $star)
                    <option value="{{ $star }}" @selected(request('rating') == $star)>{{ $star }} Bintang</option>
                @endforeach
            </select>
            <select name="approved" class="form-input w-auto">
                <option value="">Semua Status</option>
                <option value="1" @selected(request('approved') === '1')>Ditampilkan</option>
                <option value="0" @selected(request('approved') === '0')>Disembunyikan</option>
            </select>
            <button class="btn btn-secondary">Filter</button>
        </form>

        <ul class="divide-y divide-slate-100">
            @forelse ($reviews as $review)
                <li class="flex flex-col gap-4 p-5 sm:flex-row sm:items-start">
                    <img src="{{ $review->user->avatar_url }}" alt="" class="size-10 rounded-full">
                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-medium">{{ $review->user->name }}</p>
                            <span class="text-amber-500">{{ str_repeat('★', $review->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $review->rating) }}</span></span>
                            @unless ($review->is_approved)
                                <x-badge>Disembunyikan</x-badge>
                            @endunless
                        </div>
                        <p class="text-xs text-slate-500">{{ $review->product->name }} · {{ $review->created_at->diffForHumans() }}</p>
                        <p class="mt-2 text-sm text-slate-700">{{ $review->comment }}</p>
                    </div>
                    <div class="flex items-center gap-1">
                        <form method="POST" action="{{ route('admin.reviews.toggle', $review) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-secondary btn-sm">{{ $review->is_approved ? 'Sembunyikan' : 'Tampilkan' }}</button>
                        </form>
                        <x-delete-button :action="route('admin.reviews.destroy', $review)" />
                    </div>
                </li>
            @empty
                <li class="p-10 text-center text-slate-500">Belum ada ulasan.</li>
            @endforelse
        </ul>
        <div class="border-t border-slate-100 p-4">{{ $reviews->links() }}</div>
    </div>
</x-layouts.admin>
```

## Langkah 20: Manajemen Pengguna (Policy)

📄 **`app/Http/Requests/Admin/UserRequest.php`**

```php
<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dicek oleh UserPolicy di controller
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($this->route('user'))],
            'phone' => ['nullable', 'string', 'max:20'],
            'role_id' => ['required', 'exists:roles,id'],
            // Password wajib saat tambah user, opsional saat edit
            'password' => [$this->isMethod('post') ? 'required' : 'nullable', 'confirmed', Password::defaults()],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'is_active' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['role_id' => 'role'];
    }
}
```

📄 **`app/Http/Controllers/Admin/UserController.php`**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    use HandlesUploads;

    public function index(Request $request)
    {
        Gate::authorize('viewAny', User::class);

        $users = User::with('role')
            ->withCount('orders')
            ->when($request->role, fn ($query, $role) => $query->whereRelation('role', 'slug', $role))
            ->when($request->search, function ($query, $search) {
                $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $roles = Role::pluck('name', 'slug');

        return view('admin.users.index', compact('users', 'roles'));
    }

    public function create()
    {
        Gate::authorize('create', User::class);

        return view('admin.users.form', [
            'user' => new User(['is_active' => true]),
            'roles' => Role::pluck('name', 'id'),
        ]);
    }

    public function store(UserRequest $request)
    {
        Gate::authorize('create', User::class);

        $data = $request->safe()->except('avatar');
        $data['avatar'] = $this->uploadFile($request, 'avatar', 'avatars');

        $user = User::create($data);
        $user->markEmailAsVerified(); // dibuat oleh admin -> dianggap terverifikasi
        $user->profile()->create();

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        Gate::authorize('update', $user);

        return view('admin.users.form', [
            'user' => $user,
            'roles' => Role::pluck('name', 'id'),
        ]);
    }

    public function update(UserRequest $request, User $user)
    {
        Gate::authorize('update', $user);

        $data = $request->safe()->except(['avatar', 'password']);
        $data['avatar'] = $this->uploadFile($request, 'avatar', 'avatars', $user->avatar);

        // Password hanya diganti jika diisi
        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        Gate::authorize('delete', $user); // admin tidak bisa menghapus dirinya sendiri

        $this->deleteFile($user->avatar);
        $user->delete();

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }
}
```

📄 **`resources/views/admin/users/index.blade.php`**

```blade
<x-layouts.admin title="Pengguna">
    <x-page-header title="Pengguna" description="Kelola akun admin, staff, dan customer.">
        <x-slot:actions>
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><i data-lucide="user-plus" class="size-4"></i> Tambah Pengguna</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <form class="flex flex-wrap gap-3 border-b border-slate-100 p-4">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama / email..." class="form-input max-w-xs">
            <select name="role" class="form-input w-auto">
                <option value="">Semua Role</option>
                @foreach ($roles as $slug => $name)
                    <option value="{{ $slug }}" @selected(request('role') === $slug)>{{ $name }}</option>
                @endforeach
            </select>
            <button class="btn btn-secondary">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Pengguna</th><th>Role</th><th>Pesanan</th><th>Status</th><th>Terdaftar</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $user->avatar_url }}" alt="" class="size-10 rounded-full object-cover">
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $user->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <x-badge :color="match ($user->role?->slug) { 'admin' => 'indigo', 'staff' => 'blue', default => 'slate' }">{{ $user->role?->name ?? '-' }}</x-badge>
                            </td>
                            <td>{{ $user->orders_count }}</td>
                            <td class="space-x-1">
                                <x-badge :color="$user->is_active ? 'green' : 'red'">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                                @unless ($user->hasVerifiedEmail())
                                    <x-badge color="yellow">Belum verifikasi</x-badge>
                                @endunless
                            </td>
                            <td class="text-slate-500">{{ $user->created_at->translatedFormat('d M Y') }}</td>
                            <td class="text-right whitespace-nowrap">
                                <x-edit-button :href="route('admin.users.edit', $user)" />
                                @can('delete', $user)
                                    <x-delete-button :action="route('admin.users.destroy', $user)" message="Hapus pengguna {{ $user->name }}?" />
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-slate-500">Pengguna tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $users->links() }}</div>
    </div>
</x-layouts.admin>
```

📄 **`resources/views/admin/users/form.blade.php`**

```blade
<x-layouts.admin :title="$user->exists ? 'Edit Pengguna' : 'Tambah Pengguna'">
    <x-page-header :title="$user->exists ? 'Edit Pengguna' : 'Tambah Pengguna'" />

    <form method="POST" enctype="multipart/form-data"
        action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}"
        class="card max-w-3xl space-y-5 p-6">
        @csrf
        @if ($user->exists)
            @method('PUT')
        @endif

        <x-form.file name="avatar" label="Foto Profil" :current="$user->exists ? $user->avatar_url : null" />

        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.input name="name" label="Nama" :value="$user->name" required />
            <x-form.input name="email" type="email" label="Email" :value="$user->email" required />
            <x-form.input name="phone" label="No. HP" :value="$user->phone" />
            <x-form.select name="role_id" label="Role" :options="$roles" :value="$user->role_id" placeholder="- Pilih Role -" required />
            <x-form.input name="password" type="password" label="Password" :hint="$user->exists ? 'Kosongkan jika tidak ingin mengganti password' : 'Minimal 8 karakter'" />
            <x-form.input name="password_confirmation" type="password" label="Konfirmasi Password" />
        </div>

        <x-form.checkbox name="is_active" label="Akun Aktif" description="Nonaktifkan untuk memblokir login pengguna ini" :checked="$user->is_active" />

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.admin>
```

### ✅ Checkpoint: Pesanan & Pengguna

1. Buka **Pengguna**, cari akun staff yang Anda daftarkan di Langkah 15, centang **Akun Aktif** → simpan. Sekarang akun tersebut bisa login ke panel admin.
2. Coba hapus akun admin sendiri → tombol hapus tidak muncul (`UserPolicy@delete`).
3. Buka **Pesanan**, pilih pesanan berstatus **Sudah Dibayar** → ubah ke **Diproses** → **Dikirim** (isi no. resi). Lihat riwayat status bertambah.
4. Coba ubah status menjadi **Dikirim** tanpa no. resi → error validasi.
5. Buka **Ulasan**, sembunyikan salah satu ulasan.

> 🎉 **Panel Admin selesai!** Verifikasi pembayaran akan kita uji setelah aplikasi React bisa melakukan checkout.

## Langkah 21: RESTful API

API dipakai oleh aplikasi React. Semua URL diawali **`/api/v1`** (*API versioning*), memakai format **JSON**, dan autentikasi dengan **Bearer Token** dari Sanctum.

### 21.1 API Resource (format output JSON)

API Resource mengatur data apa saja yang dikirim ke client, sehingga kolom sensitif (password, dsb.) tidak ikut terkirim dan format JSON konsisten.

```bash
php artisan make:resource UserResource
php artisan make:resource CategoryResource
php artisan make:resource BrandResource
php artisan make:resource TagResource
php artisan make:resource ProductResource
php artisan make:resource ReviewResource
php artisan make:resource AddressResource
php artisan make:resource CartResource
php artisan make:resource OrderResource
```

📄 **`app/Http/Resources/UserResource.php`**

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar_url' => $this->avatar_url,
            'role' => $this->role?->slug,
            'email_verified' => $this->hasVerifiedEmail(),
            // whenLoaded: hanya ditampilkan jika relasi sudah di-load (eager loading)
            'profile' => $this->whenLoaded('profile', fn () => [
                'gender' => $this->profile?->gender,
                'birth_date' => $this->profile?->birth_date?->toDateString(),
                'bio' => $this->profile?->bio,
            ]),
            'created_at' => $this->created_at,
        ];
    }
}
```

📄 **`app/Http/Resources/CategoryResource.php`**

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'image_url' => $this->image_url,
            'products_count' => $this->whenCounted('products'),
        ];
    }
}
```

📄 **`app/Http/Resources/BrandResource.php`**

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BrandResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'logo_url' => $this->logo_url,
        ];
    }
}
```

📄 **`app/Http/Resources/TagResource.php`**

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TagResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
        ];
    }
}
```

📄 **`app/Http/Resources/ProductResource.php`**

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'description' => $this->description,
            'price' => $this->price,
            'stock' => $this->stock,
            'weight' => $this->weight,
            'is_featured' => $this->is_featured,
            'thumbnail_url' => $this->thumbnail_url,
            'rating' => round((float) $this->rating_avg, 1),       // dari withAvg()
            'reviews_count' => $this->whenCounted('reviews'),       // dari withCount()
            'is_wishlisted' => (bool) ($this->is_wishlisted ?? false), // dari withExists()
            'category' => new CategoryResource($this->whenLoaded('category')),
            'brand' => new BrandResource($this->whenLoaded('brand')),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($image) => [
                'id' => $image->id,
                'url' => $image->url,
            ])),
        ];
    }
}
```

> 📘 `whenLoaded('category')` hanya menyertakan relasi jika sudah di-*eager load* dengan `with()`. `whenCounted('reviews')` hanya muncul jika query memakai `withCount('reviews')`. Ini mencegah *N+1 query*.

📄 **`app/Http/Resources/ReviewResource.php`**

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'comment' => $this->comment,
            'created_at' => $this->created_at,
            'user' => [
                'name' => $this->user->name,
                'avatar_url' => $this->user->avatar_url,
            ],
        ];
    }
}
```

📄 **`app/Http/Resources/AddressResource.php`**

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'recipient_name' => $this->recipient_name,
            'phone' => $this->phone,
            'province' => $this->province,
            'city' => $this->city,
            'district' => $this->district,
            'postal_code' => $this->postal_code,
            'full_address' => $this->full_address,
            'full_text' => $this->full_text,
            'is_default' => $this->is_default,
        ];
    }
}
```

📄 **`app/Http/Resources/CartResource.php`**

```php
<?php

namespace App\Http\Resources;

use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'items' => $this->items->map(fn (CartItem $item) => [
                'id' => $item->id,
                'quantity' => $item->quantity,
                'subtotal' => $item->product->price * $item->quantity,
                'product' => new ProductResource($item->product),
            ]),
            'total_quantity' => $this->items->sum('quantity'),
            'subtotal' => $this->subtotal(),
        ];
    }
}
```

📄 **`app/Http/Resources/OrderResource.php`**

```php
<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'shipping_cost' => $this->shipping_cost,
            'total' => $this->total,
            'recipient_name' => $this->recipient_name,
            'phone' => $this->phone,
            'shipping_address' => $this->shipping_address,
            'notes' => $this->notes,
            'items_count' => $this->whenCounted('items'),
            'created_at' => $this->created_at,
            'paid_at' => $this->paid_at,
            'payment_deadline' => $this->when(
                $this->status === OrderStatus::Pending,
                fn () => $this->created_at->copy()->addMinutes(config('shop.payment_deadline_minutes'))
            ),
            'bank_accounts' => $this->when($this->status === OrderStatus::Pending, config('shop.bank_accounts')),
            'courier' => $this->whenLoaded('courier', fn () => $this->courier?->only(['name', 'service', 'estimate'])),
            'coupon_code' => $this->whenLoaded('coupon', fn () => $this->coupon?->code),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'product_name' => $item->product_name,
                'product_slug' => $item->product?->slug,
                'thumbnail_url' => $item->product?->thumbnail_url,
                'price' => $item->price,
                'quantity' => $item->quantity,
                'subtotal' => $item->subtotal,
            ])),
            'payment' => $this->whenLoaded('payment', fn () => [
                'status' => $this->payment->status,
                'bank_name' => $this->payment->bank_name,
                'account_name' => $this->payment->account_name,
                'proof_url' => $this->payment->proof_url,
            ]),
            'shipment' => $this->whenLoaded('shipment', fn () => $this->shipment?->only(['tracking_number', 'shipped_at', 'delivered_at'])),
            'histories' => $this->whenLoaded('histories', fn () => $this->histories->map(fn ($history) => [
                'status' => $history->status->value,
                'status_label' => $history->status->label(),
                'note' => $history->note,
                'created_at' => $history->created_at,
            ])),
            // Hasil cek Policy dikirim ke frontend agar React tahu tombol mana yang boleh tampil
            'can' => $this->when($user !== null, fn () => [
                'pay' => $user->can('pay', $this->resource),
                'cancel' => $user->can('cancel', $this->resource),
                'complete' => $user->can('complete', $this->resource),
            ]),
        ];
    }
}
```

> 💡 Bagian `'can' => [...]` mengirim hasil pengecekan **Policy** ke frontend, sehingga React tahu kapan tombol *Bayar*, *Batalkan*, atau *Pesanan Diterima* boleh ditampilkan. Keputusan akhir tetap di backend.

### 21.2 Controller API

```bash
php artisan make:controller Api/V1/AuthController
php artisan make:controller Api/V1/ProfileController
php artisan make:controller Api/V1/CatalogController
php artisan make:controller Api/V1/ProductController
php artisan make:controller Api/V1/ReviewController
php artisan make:controller Api/V1/AddressController --api
php artisan make:controller Api/V1/CartController
php artisan make:controller Api/V1/WishlistController
php artisan make:controller Api/V1/CheckoutController
php artisan make:controller Api/V1/OrderController
```

**Autentikasi API (token Sanctum):**

📄 **`app/Http/Controllers/Api/V1/AuthController.php`**

```php
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $user = User::create([
            ...$data,
            'role_id' => Role::where('slug', Role::CUSTOMER)->value('id'),
        ]);
        $user->profile()->create();

        event(new Registered($user)); // kirim email verifikasi

        return response()->json([
            'message' => 'Registrasi berhasil. Silakan cek email untuk verifikasi.',
            'token' => $user->createToken('react-app')->plainTextToken,
            'user' => new UserResource($user->load(['role', 'profile'])),
        ], 201);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages(['email' => 'Akun Anda dinonaktifkan.']);
        }

        return response()->json([
            'message' => 'Login berhasil.',
            'token' => $user->createToken('react-app')->plainTextToken,
            'user' => new UserResource($user->load(['role', 'profile'])),
        ]);
    }

    public function logout(Request $request)
    {
        // Hapus token yang sedang dipakai saja (device lain tetap login)
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil.']);
    }

    public function resendVerification(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email Anda sudah terverifikasi.']);
        }

        $request->user()->sendEmailVerificationNotification();

        return response()->json(['message' => 'Link verifikasi sudah dikirim ulang.']);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return response()->json(['message' => __($status)]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                $user->tokens()->delete(); // logout dari semua device
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return response()->json(['message' => __($status)]);
    }
}
```

> 📘 `createToken('react-app')->plainTextToken` menghasilkan token seperti `1|AbCdEf...`. Token disimpan (dalam bentuk *hash*) di tabel `personal_access_tokens`. Client mengirimnya di header `Authorization: Bearer 1|AbCdEf...`.

📄 **`app/Http/Controllers/Api/V1/ProfileController.php`**

```php
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    use HandlesUploads;

    public function show(Request $request)
    {
        return new UserResource($request->user()->load(['role', 'profile']));
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'gender' => ['nullable', 'in:male,female'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'bio' => ['nullable', 'string', 'max:500'],
        ]);

        $user->update([
            ...Arr::only($data, ['name', 'phone']),
            'avatar' => $this->uploadFile($request, 'avatar', 'avatars', $user->avatar),
        ]);

        $user->profile()->updateOrCreate([], Arr::only($data, ['gender', 'birth_date', 'bio']));

        return (new UserResource($user->load(['role', 'profile'])))
            ->additional(['message' => 'Profil berhasil diperbarui.']);
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update(['password' => $data['password']]);

        return response()->json(['message' => 'Password berhasil diubah.']);
    }
}
```

> ⚠️ Endpoint update profil memakai **POST** (bukan PUT) karena mengirim file. PHP tidak membaca `multipart/form-data` pada request PUT/PATCH.

**Katalog (publik):**

📄 **`app/Http/Controllers/Api/V1/CatalogController.php`**

```php
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrandResource;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\TagResource;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Courier;
use App\Models\Tag;

class CatalogController extends Controller
{
    public function banners()
    {
        $banners = Banner::active()->orderBy('sort_order')->get()->map(fn (Banner $banner) => [
            'id' => $banner->id,
            'title' => $banner->title,
            'subtitle' => $banner->subtitle,
            'image_url' => $banner->image_url,
            'link' => $banner->link,
        ]);

        return response()->json(['data' => $banners]);
    }

    public function categories()
    {
        $categories = Category::active()
            ->withCount(['products' => fn ($query) => $query->active()])
            ->orderBy('name')
            ->get();

        return CategoryResource::collection($categories);
    }

    public function brands()
    {
        return BrandResource::collection(Brand::orderBy('name')->get());
    }

    public function tags()
    {
        return TagResource::collection(Tag::orderBy('name')->get());
    }

    public function couriers()
    {
        $couriers = Courier::active()->orderBy('cost')->get(['id', 'name', 'service', 'cost', 'estimate']);

        return response()->json(['data' => $couriers]);
    }
}
```

📄 **`app/Http/Controllers/Api/V1/ProductController.php`**

```php
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    /**
     * GET /api/v1/products?search=&category=&brand=&tag=&min_price=&max_price=&featured=1&sort=&page=
     */
    public function index(Request $request)
    {
        $query = Product::query()
            ->active()
            ->with(['category', 'brand'])
            ->withAvg(['reviews as rating_avg' => fn ($q) => $q->approved()], 'rating')
            ->withCount(['reviews' => fn ($q) => $q->approved()])
            ->applyFilters($request->only(['search', 'category', 'brand', 'tag', 'min_price', 'max_price']))
            ->when($request->boolean('featured'), fn ($q) => $q->where('is_featured', true));

        match ($request->input('sort')) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'popular' => $query->orderByDesc('reviews_count'),
            default => $query->latest(),
        };

        $perPage = min($request->integer('per_page', 12), 48);

        return ProductResource::collection($query->paginate($perPage)->withQueryString());
    }

    /**
     * GET /api/v1/products/{slug}
     */
    public function show(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);

        // Route publik: user dibaca manual dari guard sanctum (null jika belum login)
        $user = auth('sanctum')->user();

        $product->load(['category', 'brand', 'tags', 'images'])
            ->loadAvg(['reviews as rating_avg' => fn ($q) => $q->approved()], 'rating')
            ->loadCount(['reviews' => fn ($q) => $q->approved()]);

        $product->is_wishlisted = $user && $product->wishlistedBy()->whereKey($user->id)->exists();

        $related = Product::active()
            ->with('category')
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->withAvg(['reviews as rating_avg' => fn ($q) => $q->approved()], 'rating')
            ->inRandomOrder()
            ->take(4)
            ->get();

        return (new ProductResource($product))->additional([
            'related' => ProductResource::collection($related),
            // Cek ReviewPolicy@create -> React tahu apakah form ulasan boleh ditampilkan
            'can_review' => $user !== null && Gate::forUser($user)->allows('create', [Review::class, $product]),
        ]);
    }
}
```

> 📘 Route detail produk memakai `{product:slug}`, sehingga Laravel mencari produk berdasarkan kolom `slug` (bukan `id`). Karena route ini publik (tanpa `auth:sanctum`), user yang sedang login dibaca manual dengan `auth('sanctum')->user()`.

📄 **`app/Http/Controllers/Api/V1/ReviewController.php`**

```php
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    public function index(Product $product)
    {
        $reviews = $product->reviews()->approved()->with('user')->latest()->paginate(5);

        return ReviewResource::collection($reviews);
    }

    public function store(Request $request, Product $product)
    {
        // ReviewPolicy@create menerima parameter tambahan $product
        Gate::authorize('create', [Review::class, $product]);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $review = $product->reviews()->create([
            ...$data,
            'user_id' => $request->user()->id,
        ]);

        return (new ReviewResource($review->load('user')))
            ->additional(['message' => 'Terima kasih atas ulasan Anda!'])
            ->response()
            ->setStatusCode(201);
    }
}
```

**Fitur customer (wajib login):**

📄 **`app/Http/Controllers/Api/V1/AddressController.php`**

```php
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        $addresses = $request->user()->addresses()->orderByDesc('is_default')->latest()->get();

        return AddressResource::collection($addresses);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $this->validated($request);

        // Alamat pertama otomatis menjadi alamat utama
        $data['is_default'] = ($data['is_default'] ?? false) || $user->addresses()->doesntExist();

        if ($data['is_default']) {
            $user->addresses()->update(['is_default' => false]);
        }

        $address = $user->addresses()->create($data);

        return (new AddressResource($address))->response()->setStatusCode(201);
    }

    public function show(Address $address)
    {
        Gate::authorize('view', $address);

        return new AddressResource($address);
    }

    public function update(Request $request, Address $address)
    {
        Gate::authorize('update', $address);

        $data = $this->validated($request);

        if ($data['is_default'] ?? false) {
            $request->user()->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
        }

        $address->update($data);

        return new AddressResource($address);
    }

    public function destroy(Address $address)
    {
        Gate::authorize('delete', $address);

        $address->delete();

        return response()->json(['message' => 'Alamat berhasil dihapus.']);
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:10'],
            'full_address' => ['required', 'string', 'max:500'],
            'is_default' => ['boolean'],
        ]);
    }
}
```

📄 **`app/Http/Controllers/Api/V1/CartController.php`**

```php
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CartResource;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index(Request $request)
    {
        return new CartResource($this->cart($request));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $product = Product::active()->findOrFail($data['product_id']);
        $cart = $request->user()->cart()->firstOrCreate();

        // Jika produk sudah ada di keranjang -> tambahkan quantity
        $item = $cart->items()->firstOrNew(['product_id' => $product->id]);
        $quantity = $item->quantity + $data['quantity'];

        $this->ensureStock($product, $quantity);

        $item->quantity = $quantity;
        $item->save();

        return (new CartResource($this->cart($request)))
            ->additional(['message' => "{$product->name} ditambahkan ke keranjang."]);
    }

    public function update(Request $request, CartItem $item)
    {
        $this->authorizeItem($request, $item);

        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1']]);

        $this->ensureStock($item->product, $data['quantity']);
        $item->update($data);

        return new CartResource($this->cart($request));
    }

    public function destroy(Request $request, CartItem $item)
    {
        $this->authorizeItem($request, $item);

        $item->delete();

        return new CartResource($this->cart($request));
    }

    protected function cart(Request $request): Cart
    {
        return $request->user()->cart()->firstOrCreate()->load('items.product');
    }

    protected function authorizeItem(Request $request, CartItem $item): void
    {
        abort_unless($item->cart->user_id === $request->user()->id, 403, 'Item ini bukan milik Anda.');
    }

    protected function ensureStock(Product $product, int $quantity): void
    {
        if ($quantity > $product->stock) {
            throw ValidationException::withMessages([
                'quantity' => "Stok {$product->name} hanya tersisa {$product->stock}.",
            ]);
        }
    }
}
```

📄 **`app/Http/Controllers/Api/V1/WishlistController.php`**

```php
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $products = $request->user()->wishlist()
            ->with(['category', 'brand'])
            ->withAvg(['reviews as rating_avg' => fn ($q) => $q->approved()], 'rating')
            ->latest('wishlists.created_at')
            ->get()
            ->each(fn (Product $product) => $product->is_wishlisted = true);

        return ProductResource::collection($products);
    }

    public function toggle(Request $request, Product $product)
    {
        // toggle(): attach jika belum ada, detach jika sudah ada (Many-to-Many)
        $result = $request->user()->wishlist()->toggle($product->id);
        $added = count($result['attached']) > 0;

        return response()->json([
            'message' => $added ? 'Ditambahkan ke wishlist.' : 'Dihapus dari wishlist.',
            'is_wishlisted' => $added,
        ]);
    }
}
```

📄 **`app/Http/Controllers/Api/V1/CheckoutController.php`**

```php
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(protected OrderService $orderService)
    {
        //
    }

    public function checkCoupon(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string']]);

        $cart = $request->user()->cart()->firstOrCreate()->load('items.product');
        [$coupon, $discount] = $this->orderService->resolveCoupon($request->user(), $data['code'], $cart->subtotal());

        return response()->json([
            'message' => 'Kupon berhasil dipakai.',
            'data' => [
                'code' => $coupon->code,
                'description' => $coupon->description,
                'discount' => $discount,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'address_id' => ['required', 'integer'],
            'courier_id' => ['required', 'integer'],
            'coupon_code' => ['nullable', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $order = $this->orderService->checkout($request->user(), $data);

        return (new OrderResource($order->load(['items.product', 'courier', 'coupon', 'payment', 'shipment', 'histories'])))
            ->additional(['message' => 'Pesanan berhasil dibuat. Silakan lakukan pembayaran.'])
            ->response()
            ->setStatusCode(201);
    }
}
```

📄 **`app/Http/Controllers/Api/V1/OrderController.php`**

```php
<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    use HandlesUploads;

    public function __construct(protected OrderService $orderService)
    {
        //
    }

    public function index(Request $request)
    {
        $request->validate(['status' => ['nullable', Rule::enum(OrderStatus::class)]]);

        $orders = $request->user()->orders()
            ->with(['items.product'])
            ->withCount('items')
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    public function show(Order $order)
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load(['items.product', 'courier', 'coupon', 'payment', 'shipment', 'histories']));
    }

    // Upload bukti transfer
    public function pay(Request $request, Order $order)
    {
        Gate::authorize('pay', $order);

        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:50'],
            'account_name' => ['required', 'string', 'max:100'],
            'proof' => ['required', 'image', 'max:2048'],
        ]);

        $order->payment->update([
            'bank_name' => $data['bank_name'],
            'account_name' => $data['account_name'],
            'proof' => $this->uploadFile($request, 'proof', 'payments', $order->payment->proof),
            'status' => 'pending', // reset status jika sebelumnya ditolak
        ]);

        $order->histories()->create([
            'status' => $order->status,
            'user_id' => $request->user()->id,
            'note' => 'Bukti pembayaran diunggah, menunggu verifikasi admin',
        ]);

        return $this->show($order)->additional(['message' => 'Bukti pembayaran berhasil diunggah.']);
    }

    public function cancel(Request $request, Order $order)
    {
        Gate::authorize('cancel', $order);

        $this->orderService->changeStatus($order, OrderStatus::Cancelled, $request->user(), 'Dibatalkan oleh pembeli');

        return $this->show($order)->additional(['message' => 'Pesanan berhasil dibatalkan.']);
    }

    public function complete(Request $request, Order $order)
    {
        Gate::authorize('complete', $order);

        $this->orderService->changeStatus($order, OrderStatus::Completed, $request->user(), 'Pesanan diterima oleh pembeli');

        return $this->show($order)->additional(['message' => 'Terima kasih! Pesanan telah selesai.']);
    }
}
```

### 21.3 Route API

Ganti seluruh isi **`routes/api.php`**:

📄 **`routes/api.php`**

```php
<?php

use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| RESTful API v1  ->  semua URL diawali /api/v1
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->group(function () {

    // ---------- Autentikasi (publik) ----------
    Route::post('register', [V1\AuthController::class, 'register']);
    Route::post('login', [V1\AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::post('forgot-password', [V1\AuthController::class, 'forgotPassword'])->middleware('throttle:6,1');
    Route::post('reset-password', [V1\AuthController::class, 'resetPassword']);

    // ---------- Katalog (publik) ----------
    Route::get('banners', [V1\CatalogController::class, 'banners']);
    Route::get('categories', [V1\CatalogController::class, 'categories']);
    Route::get('brands', [V1\CatalogController::class, 'brands']);
    Route::get('tags', [V1\CatalogController::class, 'tags']);
    Route::get('couriers', [V1\CatalogController::class, 'couriers']);

    Route::get('products', [V1\ProductController::class, 'index']);
    Route::get('products/{product:slug}', [V1\ProductController::class, 'show']);
    Route::get('products/{product:slug}/reviews', [V1\ReviewController::class, 'index']);

    // ---------- Wajib login (Bearer Token Sanctum) ----------
    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('logout', [V1\AuthController::class, 'logout']);
        Route::post('email/verification-notification', [V1\AuthController::class, 'resendVerification'])
            ->middleware('throttle:6,1');

        // Profil (POST karena mengirim file avatar dengan multipart/form-data)
        Route::get('me', [V1\ProfileController::class, 'show']);
        Route::post('me', [V1\ProfileController::class, 'update']);
        Route::put('me/password', [V1\ProfileController::class, 'password']);

        // CRUD alamat: index, store, show, update, destroy
        Route::apiResource('addresses', V1\AddressController::class);

        // Keranjang
        Route::get('cart', [V1\CartController::class, 'index']);
        Route::post('cart/items', [V1\CartController::class, 'store']);
        Route::patch('cart/items/{item}', [V1\CartController::class, 'update']);
        Route::delete('cart/items/{item}', [V1\CartController::class, 'destroy']);

        // Wishlist
        Route::get('wishlist', [V1\WishlistController::class, 'index']);
        Route::post('wishlist/{product}', [V1\WishlistController::class, 'toggle']);

        // Checkout & pesanan
        Route::post('coupons/check', [V1\CheckoutController::class, 'checkCoupon']);
        Route::post('checkout', [V1\CheckoutController::class, 'store']);

        Route::get('orders', [V1\OrderController::class, 'index']);
        Route::get('orders/{order}', [V1\OrderController::class, 'show']);
        Route::post('orders/{order}/payment', [V1\OrderController::class, 'pay']);
        Route::post('orders/{order}/cancel', [V1\OrderController::class, 'cancel']);
        Route::post('orders/{order}/complete', [V1\OrderController::class, 'complete']);

        // Ulasan
        Route::post('products/{product:slug}/reviews', [V1\ReviewController::class, 'store']);
    });
});
```

### 21.4 Dokumentasi Endpoint

Base URL: `http://127.0.0.1:8100/api/v1` · Header wajib: `Accept: application/json` · 🔒 = wajib header `Authorization: Bearer {token}`

| Method | Endpoint | Keterangan | |
|---|---|---|:---:|
| POST | `/register` | Daftar customer → `token` + `user` (201) | |
| POST | `/login` | Login → `token` + `user` | |
| POST | `/forgot-password` | Kirim link reset password | |
| POST | `/reset-password` | Simpan password baru (`token`, `email`, `password`, `password_confirmation`) | |
| POST | `/logout` | Hapus token yang sedang dipakai | 🔒 |
| POST | `/email/verification-notification` | Kirim ulang email verifikasi | 🔒 |
| GET | `/me` | Data user login | 🔒 |
| POST | `/me` | Update profil + avatar (`multipart/form-data`) | 🔒 |
| PUT | `/me/password` | Ubah password | 🔒 |
| GET | `/banners`, `/categories`, `/brands`, `/tags`, `/couriers` | Data master | |
| GET | `/products` | Daftar produk. Query: `search`, `category`, `brand`, `tag`, `min_price`, `max_price`, `featured=1`, `sort` (`price_asc`, `price_desc`, `popular`), `page`, `per_page` | |
| GET | `/products/{slug}` | Detail produk + `related` + `can_review` | |
| GET | `/products/{slug}/reviews` | Ulasan produk (paginate) | |
| POST | `/products/{slug}/reviews` | Tulis ulasan (`rating`, `comment`) | 🔒 |
| GET, POST | `/addresses` | Daftar / tambah alamat | 🔒 |
| GET, PUT, DELETE | `/addresses/{id}` | Detail / ubah / hapus alamat | 🔒 |
| GET | `/cart` | Isi keranjang | 🔒 |
| POST | `/cart/items` | Tambah item (`product_id`, `quantity`) | 🔒 |
| PATCH, DELETE | `/cart/items/{id}` | Ubah qty / hapus item | 🔒 |
| GET | `/wishlist` | Daftar wishlist | 🔒 |
| POST | `/wishlist/{productId}` | Toggle wishlist | 🔒 |
| POST | `/coupons/check` | Cek kupon (`code`) | 🔒 |
| POST | `/checkout` | Buat pesanan (`address_id`, `courier_id`, `coupon_code`, `notes`) → 201 | 🔒 |
| GET | `/orders` | Riwayat pesanan (`?status=pending`) | 🔒 |
| GET | `/orders/{id}` | Detail pesanan | 🔒 |
| POST | `/orders/{id}/payment` | Upload bukti transfer (`bank_name`, `account_name`, `proof`) | 🔒 |
| POST | `/orders/{id}/cancel` | Batalkan pesanan (saat masih *pending*) | 🔒 |
| POST | `/orders/{id}/complete` | Konfirmasi pesanan diterima (saat *shipped*) | 🔒 |

**Contoh response `GET /products?category=buku&per_page=1`** (dipotong):

```json
{
    "data": [
        {
            "id": 31,
            "name": "Belajar Laravel dari Nol",
            "slug": "belajar-laravel-dari-nol",
            "price": 447000,
            "stock": 76,
            "thumbnail_url": "https://picsum.photos/seed/belajar-laravel-dari-nol/600/600",
            "rating": 0,
            "reviews_count": 0,
            "is_wishlisted": false,
            "category": { "id": 6, "name": "Buku", "slug": "buku" },
            "brand": { "id": 6, "name": "Lumina", "slug": "lumina" }
        }
    ],
    "links": { "first": "...?page=1", "last": "...?page=6", "prev": null, "next": "...?page=2" },
    "meta": { "current_page": 1, "last_page": 6, "per_page": 1, "total": 6 }
}
```

**Contoh response error validasi (422):**

```json
{
    "message": "Email atau password salah.",
    "errors": { "email": ["Email atau password salah."] }
}
```

**Kode status yang dipakai:** `200` OK · `201` Created · `401` belum login / token salah · `403` dilarang (Policy/akun nonaktif) · `404` data tidak ada · `422` validasi gagal · `429` terlalu banyak request.

### ✅ Checkpoint: Uji API dengan Postman / curl

```bash
# 1. Login, salin nilai "token" dari response
curl -X POST http://127.0.0.1:8100/api/v1/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"customer@larashop.test","password":"password"}'

# 2. Pakai token untuk endpoint yang dilindungi
curl http://127.0.0.1:8100/api/v1/me \
  -H "Accept: application/json" -H "Authorization: Bearer TOKEN_ANDA"

# 3. Tambah produk ke keranjang
curl -X POST http://127.0.0.1:8100/api/v1/cart/items \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "Authorization: Bearer TOKEN_ANDA" -d '{"product_id":1,"quantity":2}'
```

> 💡 Di Postman: tab **Authorization** → Type **Bearer Token** → tempel token. Di tab **Headers** tambahkan `Accept: application/json` agar error dikembalikan sebagai JSON (bukan redirect HTML).

## Langkah 22: Menjalankan Queue & Menguji Backend

### 22.1 Menjalankan aplikasi (3 terminal)

```bash
# Terminal 1: web server
php artisan serve

# Terminal 2: Vite (CSS/JS panel admin)
npm run dev

# Terminal 3: queue worker (memproses job di tabel "jobs")
php artisan queue:work
```

> 💡 Alternatif: `composer run dev` menjalankan server, queue, dan Vite sekaligus dalam satu terminal.
>
> ⚠️ `queue:work` memuat kode **satu kali**. Setiap kali Anda mengubah kode Job/Mail/Service, hentikan (Ctrl+C) lalu jalankan ulang. Selama development, Anda juga bisa memakai `php artisan queue:listen` yang otomatis memuat ulang kode.

### 22.2 Menguji Job

1. Lakukan checkout (lewat curl/Postman atau nanti lewat React). Di terminal queue akan muncul:
   ```
   App\Jobs\SendOrderInvoice ............... RUNNING
   App\Jobs\SendOrderInvoice ............... 200.07ms DONE
   ```
2. Buka inbox **Mailtrap** → muncul email **Invoice Pesanan INV-...** berisi tabel item, diskon, ongkir, dan total.
3. **Uji pembatalan otomatis:** ubah `.env` → `ORDER_PAYMENT_DEADLINE_MINUTES=2`, jalankan `php artisan config:clear`, restart `queue:work`, lalu checkout **tanpa** upload bukti bayar. Setelah 2 menit, job `CancelUnpaidOrder` berjalan, status pesanan menjadi **Dibatalkan**, dan stok produk kembali.
4. Perintah queue lain yang berguna:

| Perintah | Fungsi |
|---|---|
| `php artisan queue:failed` | Melihat job yang gagal (tabel `failed_jobs`) |
| `php artisan queue:retry all` | Menjalankan ulang semua job yang gagal |
| `php artisan queue:clear` | Mengosongkan antrean |

> ✅ **Backend selesai.** Biarkan ketiga terminal tetap berjalan, lalu lanjut ke Bagian B.

---

# BAGIAN B: Frontend React.js

Aplikasi toko untuk customer. React **tidak mengakses database**; semua data diambil dari RESTful API yang kita buat di Bagian A.

| Halaman | URL | Endpoint API yang dipakai |
|---|---|---|
| Beranda | `/` | `GET /banners`, `/categories`, `/products?featured=1` |
| Katalog | `/products?category=&brand=&sort=` | `GET /products`, `/categories`, `/brands` |
| Detail produk | `/products/:slug` | `GET /products/{slug}`, `/products/{slug}/reviews`, `POST /cart/items`, `/wishlist/{id}` |
| Login / Daftar | `/login`, `/register` | `POST /login`, `/register` |
| Lupa / Reset password | `/forgot-password`, `/reset-password` | `POST /forgot-password`, `/reset-password` |
| Keranjang 🔒 | `/cart` | `GET /cart`, `PATCH`/`DELETE /cart/items/{id}` |
| Checkout 🔒 | `/checkout` | `GET /addresses`, `/couriers`, `POST /coupons/check`, `/checkout` |
| Pesanan 🔒 | `/orders`, `/orders/:id` | `GET /orders`, `POST /orders/{id}/payment`, `/cancel`, `/complete` |
| Wishlist 🔒 | `/wishlist` | `GET /wishlist` |
| Profil & Alamat 🔒 | `/account`, `/account/addresses` | `POST /me`, `PUT /me/password`, CRUD `/addresses` |

## Langkah 23: Membuat Project React

Buka terminal **baru** di folder kerja (sejajar dengan folder `larashop`, **bukan** di dalamnya):

```bash
npm create vite@latest larashop-web -- --template react
cd larashop-web
npm install
npm install react-router axios lucide-react
npm install -D tailwindcss @tailwindcss/vite
```

> ℹ️ Jika ditanya *"Install with npm and start now?"*, pilih **No**.

| Paket | Fungsi |
|---|---|
| `react-router` | Routing halaman (v7+ cukup paket `react-router`, tidak perlu `react-router-dom`) |
| `axios` | HTTP client untuk memanggil API |
| `lucide-react` | Ikon SVG sebagai komponen React |
| `tailwindcss` + `@tailwindcss/vite` | TailwindCSS 4 |

Hapus file bawaan yang tidak dipakai: **`src/App.css`** dan folder **`src/assets/`**.

## Langkah 24: Konfigurasi Tailwind, Env & HTML

📄 **`vite.config.js`**

```js
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import { defineConfig, loadEnv } from 'vite'

// https://vite.dev/config/
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')

  // Browser cukup mengenal satu alamat. Vite meneruskan /api ke Laravel, jadi tidak ada request CORS tambahan.
  const proxy = {
    '/api': { target: env.LARASHOP_API_TARGET || 'http://127.0.0.1:8100', changeOrigin: true },
  }

  return {
    plugins: [react(), tailwindcss()],
    server: {
      port: 5183, // harus sama dengan FRONTEND_URL di .env Laravel
      strictPort: true,
      proxy,
    },
    preview: { proxy },
  }
})
```

Buat file **`.env`** di root project React. Variabel yang bisa dibaca kode React **harus diawali `VITE_`**.

📄 **`.env`**

```ini
VITE_API_URL=/api/v1

# Alamat Laravel. Vite meneruskan /api ke sini.
LARASHOP_API_TARGET=http://127.0.0.1:8100
```

📄 **`index.html`**

```html
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <title>LaraShop - Belanja Online</title>
  </head>
  <body>
    <div id="root"></div>
    <script type="module" src="/src/main.jsx"></script>
  </body>
</html>
```

Ganti seluruh isi **`src/index.css`**:

📄 **`src/index.css`**

```css
@import 'tailwindcss';

@theme {
  --font-sans: 'Inter', ui-sans-serif, system-ui, sans-serif;
}

/* Class komponen yang sering dipakai */
@layer components {
  .container-page {
    @apply mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8;
  }
  .card {
    @apply rounded-2xl border border-slate-200/70 bg-white;
  }
  .btn {
    @apply inline-flex items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold transition
      disabled:cursor-not-allowed disabled:opacity-60;
  }
  .btn-primary {
    @apply bg-indigo-600 text-white shadow-sm shadow-indigo-600/20 hover:bg-indigo-500;
  }
  .btn-secondary {
    @apply bg-white text-slate-700 ring-1 ring-slate-200 ring-inset hover:bg-slate-50;
  }
  .btn-danger {
    @apply bg-rose-50 text-rose-600 hover:bg-rose-100;
  }
  .label {
    @apply mb-1.5 block text-sm font-medium text-slate-700;
  }
  .input {
    @apply block w-full rounded-xl border-0 bg-white px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 ring-inset
      placeholder:text-slate-400 focus:ring-2 focus:ring-indigo-600 focus:outline-none;
  }
}
```

## Langkah 25: Helper API & Format

Buat folder **`src/lib/`**.

📄 **`src/lib/api.js`**

```js
import axios from 'axios'

// Instance axios dengan baseURL dari file .env
const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  headers: { Accept: 'application/json' },
})

// Sisipkan token Sanctum ke setiap request
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

// Jika token tidak valid / kedaluwarsa (401) -> hapus token & beri tahu AuthContext
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401 && localStorage.getItem('token')) {
      localStorage.removeItem('token')
      window.dispatchEvent(new Event('auth:unauthorized'))
    }
    return Promise.reject(error)
  },
)

export default api
```

> 📘 **Interceptor** adalah fungsi yang dijalankan untuk *setiap* request/response. Dengan begitu kita tidak perlu menulis header `Authorization` berulang-ulang di setiap halaman.

📄 **`src/lib/format.js`**

```js
export const formatRupiah = (value) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value ?? 0)

export const formatDate = (value, withTime = true) =>
  value
    ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', ...(withTime && { timeStyle: 'short' }) }).format(new Date(value))
    : '-'

// Ambil pesan error dari response Laravel
export const errorMessage = (error) => error.response?.data?.message ?? 'Terjadi kesalahan, silakan coba lagi.'

// Ambil error validasi (422) dari Laravel: { field: ['pesan'] }
export const validationErrors = (error) => error.response?.data?.errors ?? {}
```

## Langkah 26: Context (State Global)

Context API menyimpan data yang dibutuhkan banyak komponen (user login, isi keranjang, notifikasi) tanpa harus mengoper *props* berlapis-lapis. Buat folder **`src/context/`**.

📄 **`src/context/ToastContext.jsx`**

```jsx
import { CircleAlert, CircleCheck } from 'lucide-react'
import { createContext, useCallback, useContext, useMemo, useState } from 'react'

const ToastContext = createContext(null)

export function ToastProvider({ children }) {
  const [toasts, setToasts] = useState([])

  const show = useCallback((message, type) => {
    const id = crypto.randomUUID()
    setToasts((list) => [...list, { id, message, type }])
    setTimeout(() => setToasts((list) => list.filter((toast) => toast.id !== id)), 3500)
  }, [])

  const value = useMemo(
    () => ({
      success: (message) => show(message, 'success'),
      error: (message) => show(message, 'error'),
    }),
    [show],
  )

  return (
    // React 19: <Context value={...}> menggantikan <Context.Provider value={...}>
    <ToastContext value={value}>
      {children}
      <div className="fixed right-4 bottom-4 z-[60] flex w-full max-w-sm flex-col gap-2">
        {toasts.map((toast) => (
          <div
            key={toast.id}
            className={`flex items-start gap-3 rounded-xl px-4 py-3 text-sm font-medium text-white shadow-xl ${
              toast.type === 'error' ? 'bg-rose-600' : 'bg-slate-900'
            }`}
          >
            {toast.type === 'error' ? <CircleAlert className="mt-0.5 size-4 shrink-0" /> : <CircleCheck className="mt-0.5 size-4 shrink-0" />}
            {toast.message}
          </div>
        ))}
      </div>
    </ToastContext>
  )
}

export const useToast = () => useContext(ToastContext)
```

📄 **`src/context/AuthContext.jsx`**

```jsx
import { createContext, useCallback, useContext, useEffect, useState } from 'react'
import api from '../lib/api'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  // loading = true selama kita mengecek token yang tersimpan
  const [loading, setLoading] = useState(() => Boolean(localStorage.getItem('token')))

  const fetchUser = useCallback(async () => {
    try {
      const { data } = await api.get('/me')
      setUser(data.data)
    } catch {
      localStorage.removeItem('token')
      setUser(null)
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    if (localStorage.getItem('token')) {
      fetchUser()
    }

    // Dipicu oleh interceptor axios saat API membalas 401
    const handleUnauthorized = () => setUser(null)
    window.addEventListener('auth:unauthorized', handleUnauthorized)

    return () => window.removeEventListener('auth:unauthorized', handleUnauthorized)
  }, [fetchUser])

  const saveSession = (data) => {
    localStorage.setItem('token', data.token)
    setUser(data.user)
  }

  const login = async (credentials) => {
    const { data } = await api.post('/login', credentials)
    saveSession(data)
    return data
  }

  const register = async (payload) => {
    const { data } = await api.post('/register', payload)
    saveSession(data)
    return data
  }

  const logout = async () => {
    try {
      await api.post('/logout')
    } finally {
      localStorage.removeItem('token')
      setUser(null)
    }
  }

  return <AuthContext value={{ user, setUser, loading, login, register, logout, fetchUser }}>{children}</AuthContext>
}

export const useAuth = () => useContext(AuthContext)
```

> 📘 **Alur login:** `login()` → API mengembalikan `token` → disimpan di `localStorage` → setiap request berikutnya otomatis membawa token (interceptor). Saat halaman di-*refresh*, `fetchUser()` memanggil `GET /me` untuk memulihkan data user.

📄 **`src/context/CartContext.jsx`**

```jsx
import { createContext, useCallback, useContext, useEffect, useState } from 'react'
import api from '../lib/api'
import { useAuth } from './AuthContext'
import { useToast } from './ToastContext'

const CartContext = createContext(null)
const emptyCart = { items: [], total_quantity: 0, subtotal: 0 }

export function CartProvider({ children }) {
  const { user } = useAuth()
  const toast = useToast()
  const [cart, setCart] = useState(null) // null = sedang dimuat

  const refreshCart = useCallback(async () => {
    if (!user) {
      setCart(emptyCart)
      return
    }
    const { data } = await api.get('/cart')
    setCart(data.data)
  }, [user])

  // Muat ulang keranjang setiap kali user login / logout
  useEffect(() => {
    refreshCart()
  }, [refreshCart])

  const addToCart = async (productId, quantity = 1) => {
    const { data } = await api.post('/cart/items', { product_id: productId, quantity })
    setCart(data.data)
    toast.success(data.message)
  }

  const updateItem = async (itemId, quantity) => {
    const { data } = await api.patch(`/cart/items/${itemId}`, { quantity })
    setCart(data.data)
  }

  const removeItem = async (itemId) => {
    const { data } = await api.delete(`/cart/items/${itemId}`)
    setCart(data.data)
  }

  return <CartContext value={{ cart, refreshCart, addToCart, updateItem, removeItem }}>{children}</CartContext>
}

export const useCart = () => useContext(CartContext)
```

## Langkah 27: Komponen UI

Buat folder **`src/components/`**.

**Proteksi halaman** (mirip middleware `auth` & `guest` di Laravel):

📄 **`src/components/RouteGuards.jsx`**

```jsx
import { Navigate, Outlet, useLocation } from 'react-router'
import { useAuth } from '../context/AuthContext'
import { PageLoader } from './Spinner'

// Halaman yang wajib login
export function ProtectedRoute() {
  const { user, loading } = useAuth()
  const location = useLocation()

  if (loading) return <PageLoader />

  // Simpan halaman asal agar setelah login bisa kembali ke sini
  return user ? <Outlet /> : <Navigate to="/login" replace state={{ from: location }} />
}

// Halaman khusus tamu (login, register, dst.)
export function GuestRoute() {
  const { user, loading } = useAuth()
  const location = useLocation()

  if (loading) return <PageLoader />

  return user ? <Navigate to={location.state?.from?.pathname ?? '/'} replace /> : <Outlet />
}
```

**Komponen dasar:**

📄 **`src/components/Spinner.jsx`**

```jsx
export function Spinner({ className = 'size-5' }) {
  return <span className={`inline-block animate-spin rounded-full border-2 border-current border-t-transparent ${className}`} />
}

export function PageLoader() {
  return (
    <div className="grid min-h-[50vh] place-items-center text-indigo-600">
      <Spinner className="size-8" />
    </div>
  )
}
```

📄 **`src/components/EmptyState.jsx`**

```jsx
export default function EmptyState({ icon: Icon, title, description, action }) {
  return (
    <div className="card flex flex-col items-center px-6 py-16 text-center">
      {Icon && (
        <span className="grid size-14 place-items-center rounded-2xl bg-indigo-50 text-indigo-600">
          <Icon className="size-7" />
        </span>
      )}
      <h3 className="mt-5 text-lg font-semibold">{title}</h3>
      {description && <p className="mt-1 max-w-sm text-sm text-slate-500">{description}</p>}
      {action && <div className="mt-6">{action}</div>}
    </div>
  )
}
```

📄 **`src/components/Input.jsx`**

```jsx
// Input dengan label & pesan error validasi dari Laravel
export default function Input({ label, error, className = '', as = 'input', children, ...props }) {
  const Tag = as // 'input' | 'textarea' | 'select'
  const message = Array.isArray(error) ? error[0] : error

  return (
    <div className={className}>
      {label && <label className="label">{label}</label>}
      <Tag className={`input ${message ? 'ring-rose-500' : ''}`} {...props}>
        {children}
      </Tag>
      {message && <p className="mt-1.5 text-xs text-rose-600">{message}</p>}
    </div>
  )
}
```

📄 **`src/components/StatusBadge.jsx`**

```jsx
const styles = {
  pending: 'bg-amber-50 text-amber-700 ring-amber-600/20',
  paid: 'bg-sky-50 text-sky-700 ring-sky-600/20',
  processing: 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
  shipped: 'bg-violet-50 text-violet-700 ring-violet-600/20',
  completed: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
  cancelled: 'bg-rose-50 text-rose-700 ring-rose-600/20',
}

export default function StatusBadge({ status, label }) {
  return (
    <span className={`inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset ${styles[status]}`}>
      {label}
    </span>
  )
}
```

📄 **`src/components/Rating.jsx`**

```jsx
import { Star } from 'lucide-react'

export default function Rating({ value = 0, size = 'size-4' }) {
  return (
    <div className="flex items-center gap-0.5">
      {[1, 2, 3, 4, 5].map((star) => (
        <Star key={star} className={`${size} ${star <= Math.round(value) ? 'fill-amber-400 text-amber-400' : 'fill-slate-200 text-slate-200'}`} />
      ))}
    </div>
  )
}
```

📄 **`src/components/Pagination.jsx`**

```jsx
import { ChevronLeft, ChevronRight } from 'lucide-react'

// meta = objek "meta" dari response paginate() Laravel
export default function Pagination({ meta, onChange }) {
  if (!meta || meta.last_page <= 1) return null

  const pages = Array.from({ length: meta.last_page }, (_, index) => index + 1)

  return (
    <nav className="flex items-center justify-center gap-1">
      <button className="btn btn-secondary px-3" disabled={meta.current_page === 1} onClick={() => onChange(meta.current_page - 1)}>
        <ChevronLeft className="size-4" />
      </button>
      {pages.map((page) => (
        <button
          key={page}
          onClick={() => onChange(page)}
          className={`size-10 rounded-xl text-sm font-semibold transition ${
            page === meta.current_page ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-white'
          }`}
        >
          {page}
        </button>
      ))}
      <button className="btn btn-secondary px-3" disabled={meta.current_page === meta.last_page} onClick={() => onChange(meta.current_page + 1)}>
        <ChevronRight className="size-4" />
      </button>
    </nav>
  )
}
```

📄 **`src/components/ProductCard.jsx`**

```jsx
import { Star } from 'lucide-react'
import { Link } from 'react-router'
import { formatRupiah } from '../lib/format'

export default function ProductCard({ product }) {
  return (
    <Link
      to={`/products/${product.slug}`}
      className="group card overflow-hidden transition hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-200/70"
    >
      <div className="relative aspect-square overflow-hidden bg-slate-100">
        <img
          src={product.thumbnail_url}
          alt={product.name}
          loading="lazy"
          className="size-full object-cover transition duration-500 group-hover:scale-105"
        />
        {product.stock === 0 && (
          <span className="absolute top-3 left-3 rounded-full bg-slate-900/80 px-2.5 py-1 text-xs font-medium text-white">Stok habis</span>
        )}
      </div>
      <div className="p-4">
        <p className="text-xs font-medium text-indigo-600">{product.category?.name}</p>
        <h3 className="mt-1 line-clamp-2 min-h-10 text-sm font-semibold text-slate-900">{product.name}</h3>
        <div className="mt-3 flex items-center justify-between">
          <p className="font-bold text-slate-900">{formatRupiah(product.price)}</p>
          <span className="flex items-center gap-1 text-xs text-slate-500">
            <Star className="size-3.5 fill-amber-400 text-amber-400" />
            {product.rating > 0 ? product.rating : 'Baru'}
          </span>
        </div>
      </div>
    </Link>
  )
}
```

📄 **`src/components/AuthCard.jsx`**

```jsx
import { ShoppingBag } from 'lucide-react'
import { Link } from 'react-router'

export default function AuthCard({ title, subtitle, children, footer }) {
  return (
    <div className="container-page grid min-h-[calc(100vh-4rem)] place-items-center py-12">
      <div className="w-full max-w-md">
        <div className="mb-8 text-center">
          <Link to="/" className="inline-grid size-12 place-items-center rounded-2xl bg-indigo-600 text-white shadow-lg shadow-indigo-600/30">
            <ShoppingBag className="size-6" />
          </Link>
          <h1 className="mt-5 text-2xl font-bold tracking-tight">{title}</h1>
          {subtitle && <p className="mt-1 text-sm text-slate-500">{subtitle}</p>}
        </div>
        <div className="card p-6 shadow-xl shadow-slate-200/50 sm:p-8">{children}</div>
        {footer && <p className="mt-6 text-center text-sm text-slate-500">{footer}</p>}
      </div>
    </div>
  )
}
```

**Layout (Navbar + Footer):**

📄 **`src/components/Navbar.jsx`**

```jsx
import { Heart, LogOut, MapPin, Receipt, Search, ShoppingBag, ShoppingCart, User } from 'lucide-react'
import { useState } from 'react'
import { Link, NavLink, useNavigate } from 'react-router'
import { useAuth } from '../context/AuthContext'
import { useCart } from '../context/CartContext'

export default function Navbar() {
  const { user, logout } = useAuth()
  const { cart } = useCart()
  const navigate = useNavigate()
  const [keyword, setKeyword] = useState('')
  const [menuOpen, setMenuOpen] = useState(false)

  const handleSearch = (event) => {
    event.preventDefault()
    navigate(`/products?search=${encodeURIComponent(keyword)}`)
  }

  const handleLogout = async () => {
    setMenuOpen(false)
    await logout()
    navigate('/')
  }

  const navClass = ({ isActive }) =>
    `rounded-lg px-3 py-2 text-sm font-medium transition ${isActive ? 'text-indigo-600' : 'text-slate-600 hover:text-slate-900'}`

  return (
    <header className="sticky top-0 z-40 border-b border-slate-200/70 bg-white/80 backdrop-blur-lg">
      <div className="container-page flex h-16 items-center gap-3">
        <Link to="/" className="flex items-center gap-2 text-lg font-bold tracking-tight">
          <span className="grid size-9 place-items-center rounded-xl bg-indigo-600 text-white">
            <ShoppingBag className="size-5" />
          </span>
          <span className="hidden sm:inline">LaraShop</span>
        </Link>

        <nav className="ml-2 hidden items-center md:flex">
          <NavLink to="/" end className={navClass}>Beranda</NavLink>
          <NavLink to="/products" className={navClass}>Produk</NavLink>
        </nav>

        <form onSubmit={handleSearch} className="relative ml-auto w-full max-w-xs">
          <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
          <input value={keyword} onChange={(e) => setKeyword(e.target.value)} placeholder="Cari produk..." className="input bg-slate-50 pl-9" />
        </form>

        {user ? (
          <div className="flex items-center gap-1">
            <Link to="/wishlist" className="rounded-xl p-2.5 text-slate-600 hover:bg-slate-100" title="Wishlist">
              <Heart className="size-5" />
            </Link>
            <Link to="/cart" className="relative rounded-xl p-2.5 text-slate-600 hover:bg-slate-100" title="Keranjang">
              <ShoppingCart className="size-5" />
              {cart?.total_quantity > 0 && (
                <span className="absolute top-1 right-1 grid min-w-4.5 place-items-center rounded-full bg-indigo-600 px-1 text-[10px] font-bold text-white">
                  {cart.total_quantity}
                </span>
              )}
            </Link>

            <div className="relative ml-1">
              <button onClick={() => setMenuOpen(!menuOpen)} className="flex items-center rounded-full ring-2 ring-transparent hover:ring-indigo-100">
                <img src={user.avatar_url} alt={user.name} className="size-9 rounded-full object-cover" />
              </button>

              {menuOpen && (
                <>
                  {/* Overlay transparan: klik di luar menu untuk menutup */}
                  <div className="fixed inset-0 z-10" onClick={() => setMenuOpen(false)} />
                  <div className="card absolute right-0 z-20 mt-2 w-56 overflow-hidden p-1 shadow-xl" onClick={() => setMenuOpen(false)}>
                    <div className="border-b border-slate-100 px-3 py-2.5">
                      <p className="truncate text-sm font-semibold">{user.name}</p>
                      <p className="truncate text-xs text-slate-500">{user.email}</p>
                    </div>
                    <MenuLink to="/orders" icon={Receipt}>Pesanan Saya</MenuLink>
                    <MenuLink to="/wishlist" icon={Heart}>Wishlist</MenuLink>
                    <MenuLink to="/account" icon={User}>Profil</MenuLink>
                    <MenuLink to="/account/addresses" icon={MapPin}>Alamat</MenuLink>
                    <button onClick={handleLogout} className="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-rose-600 hover:bg-rose-50">
                      <LogOut className="size-4" /> Keluar
                    </button>
                  </div>
                </>
              )}
            </div>
          </div>
        ) : (
          <div className="flex items-center gap-2">
            <Link to="/login" className="btn btn-secondary px-4">Masuk</Link>
            <Link to="/register" className="btn btn-primary hidden px-4 sm:inline-flex">Daftar</Link>
          </div>
        )}
      </div>
    </header>
  )
}

function MenuLink({ to, icon: Icon, children }) {
  return (
    <Link to={to} className="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
      <Icon className="size-4 text-slate-400" /> {children}
    </Link>
  )
}
```

📄 **`src/components/Footer.jsx`**

```jsx
import { ShoppingBag } from 'lucide-react'

export default function Footer() {
  return (
    <footer className="mt-16 border-t border-slate-200 bg-white">
      <div className="container-page flex flex-col items-center justify-between gap-4 py-8 text-sm text-slate-500 sm:flex-row">
        <div className="flex items-center gap-2 font-semibold text-slate-700">
          <ShoppingBag className="size-4 text-indigo-600" /> LaraShop
        </div>
        <p>&copy; {new Date().getFullYear()} LaraShop · Dibuat dengan Laravel 13 & React</p>
      </div>
    </footer>
  )
}
```

📄 **`src/components/Layout.jsx`**

```jsx
import { MailWarning } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Outlet, useLocation } from 'react-router'
import { useAuth } from '../context/AuthContext'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import Footer from './Footer'
import Navbar from './Navbar'

export default function Layout() {
  const { user } = useAuth()
  const { pathname } = useLocation()

  // Scroll ke atas setiap pindah halaman
  useEffect(() => {
    window.scrollTo(0, 0)
  }, [pathname])

  return (
    <div className="flex min-h-screen flex-col bg-slate-50 font-sans text-slate-900 antialiased">
      <Navbar />
      {user && !user.email_verified && <VerifyEmailBanner />}
      <main className="flex-1">
        <Outlet />
      </main>
      <Footer />
    </div>
  )
}

function VerifyEmailBanner() {
  const toast = useToast()
  const [sending, setSending] = useState(false)

  const resend = async () => {
    setSending(true)
    try {
      const { data } = await api.post('/email/verification-notification')
      toast.success(data.message)
    } finally {
      setSending(false)
    }
  }

  return (
    <div className="border-b border-amber-200 bg-amber-50">
      <div className="container-page flex flex-wrap items-center gap-2 py-2.5 text-sm text-amber-800">
        <MailWarning className="size-4" />
        Email Anda belum diverifikasi. Cek inbox email Anda untuk link verifikasi.
        <button onClick={resend} disabled={sending} className="font-semibold underline underline-offset-2">
          {sending ? 'Mengirim...' : 'Kirim ulang link'}
        </button>
      </div>
    </div>
  )
}
```

> 📘 `<Outlet />` adalah tempat halaman anak dirender, mirip `{{ $slot }}` pada Blade layout.

**Komponen fitur:**

📄 **`src/components/AddressForm.jsx`**

```jsx
import { useState } from 'react'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { validationErrors } from '../lib/format'
import Input from './Input'

const emptyAddress = {
  label: 'Rumah',
  recipient_name: '',
  phone: '',
  province: '',
  city: '',
  district: '',
  postal_code: '',
  full_address: '',
  is_default: false,
}

// Dipakai untuk tambah & edit alamat (prop "address" diisi saat edit)
export default function AddressForm({ address, onSaved, onCancel }) {
  const toast = useToast()
  const [form, setForm] = useState(address ?? emptyAddress)
  const [errors, setErrors] = useState({})
  const [saving, setSaving] = useState(false)

  const field = (name) => ({
    value: form[name] ?? '',
    onChange: (e) => setForm({ ...form, [name]: e.target.value }),
    error: errors[name],
  })

  const handleSubmit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setErrors({})
    try {
      const { data } = address ? await api.put(`/addresses/${address.id}`, form) : await api.post('/addresses', form)
      toast.success('Alamat berhasil disimpan.')
      onSaved(data.data)
    } catch (error) {
      setErrors(validationErrors(error))
    } finally {
      setSaving(false)
    }
  }

  return (
    <form onSubmit={handleSubmit} className="grid gap-4 sm:grid-cols-2">
      <Input label="Label Alamat" placeholder="Rumah / Kantor" {...field('label')} />
      <Input label="Nama Penerima" {...field('recipient_name')} />
      <Input label="No. HP" {...field('phone')} />
      <Input label="Provinsi" {...field('province')} />
      <Input label="Kota / Kabupaten" {...field('city')} />
      <Input label="Kecamatan" {...field('district')} />
      <Input label="Kode Pos" {...field('postal_code')} />
      <Input label="Alamat Lengkap" as="textarea" rows={2} className="sm:col-span-2" placeholder="Nama jalan, nomor rumah, RT/RW" {...field('full_address')} />

      <label className="flex items-center gap-2 text-sm text-slate-600 sm:col-span-2">
        <input type="checkbox" checked={form.is_default} onChange={(e) => setForm({ ...form, is_default: e.target.checked })} className="size-4 accent-indigo-600" />
        Jadikan alamat utama
      </label>

      <div className="flex justify-end gap-2 sm:col-span-2">
        {onCancel && <button type="button" onClick={onCancel} className="btn btn-secondary">Batal</button>}
        <button disabled={saving} className="btn btn-primary">{saving ? 'Menyimpan...' : 'Simpan Alamat'}</button>
      </div>
    </form>
  )
}
```

📄 **`src/components/ProductReviews.jsx`**

```jsx
import { MessageSquare } from 'lucide-react'
import { useEffect, useState } from 'react'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { errorMessage, formatDate } from '../lib/format'
import Rating from './Rating'

export default function ProductReviews({ slug, canReview, onReviewed }) {
  const toast = useToast()
  const [reviews, setReviews] = useState([])
  const [meta, setMeta] = useState(null)
  const [form, setForm] = useState({ rating: 5, comment: '' })
  const [submitting, setSubmitting] = useState(false)

  const loadReviews = async (page = 1) => {
    const { data } = await api.get(`/products/${slug}/reviews`, { params: { page } })
    setReviews((current) => (page === 1 ? data.data : [...current, ...data.data]))
    setMeta(data.meta)
  }

  useEffect(() => {
    loadReviews(1)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [slug])

  const handleSubmit = async (event) => {
    event.preventDefault()
    setSubmitting(true)
    try {
      const { data } = await api.post(`/products/${slug}/reviews`, form)
      setReviews((current) => [data.data, ...current])
      toast.success(data.message)
      onReviewed()
    } catch (error) {
      toast.error(errorMessage(error))
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <section id="reviews" className="card p-6">
      <h2 className="text-lg font-semibold">Ulasan Pembeli {meta && <span className="text-slate-400">({meta.total})</span>}</h2>

      {canReview && (
        <form onSubmit={handleSubmit} className="mt-5 space-y-3 rounded-xl bg-indigo-50/60 p-4">
          <p className="text-sm font-medium">Bagaimana pengalaman Anda dengan produk ini?</p>
          <div className="flex gap-1">
            {[1, 2, 3, 4, 5].map((star) => (
              <button type="button" key={star} onClick={() => setForm({ ...form, rating: star })} className="text-2xl leading-none">
                <span className={star <= form.rating ? 'text-amber-400' : 'text-slate-300'}>★</span>
              </button>
            ))}
          </div>
          <textarea value={form.comment} onChange={(e) => setForm({ ...form, comment: e.target.value })} rows={3} placeholder="Tulis ulasan Anda..." className="input" />
          <button disabled={submitting} className="btn btn-primary">{submitting ? 'Mengirim...' : 'Kirim Ulasan'}</button>
        </form>
      )}

      <div className="mt-5 divide-y divide-slate-100">
        {reviews.length === 0 && (
          <p className="flex items-center gap-2 py-6 text-sm text-slate-500">
            <MessageSquare className="size-4" /> Belum ada ulasan untuk produk ini.
          </p>
        )}
        {reviews.map((review) => (
          <div key={review.id} className="flex gap-4 py-5">
            <img src={review.user.avatar_url} alt="" className="size-10 rounded-full" />
            <div>
              <p className="text-sm font-semibold">{review.user.name}</p>
              <div className="mt-1 flex items-center gap-2">
                <Rating value={review.rating} size="size-3.5" />
                <span className="text-xs text-slate-400">{formatDate(review.created_at, false)}</span>
              </div>
              {review.comment && <p className="mt-2 text-sm text-slate-600">{review.comment}</p>}
            </div>
          </div>
        ))}
      </div>

      {meta && meta.current_page < meta.last_page && (
        <button onClick={() => loadReviews(meta.current_page + 1)} className="btn btn-secondary mt-2 w-full">Lihat ulasan lainnya</button>
      )}
    </section>
  )
}
```

## Langkah 28: Halaman (Pages)

Buat folder **`src/pages/`**, **`src/pages/auth/`**, dan **`src/pages/account/`**.

### 28.1 Halaman publik

📄 **`src/pages/Home.jsx`**

```jsx
import { ArrowRight, BadgeCheck, CreditCard, Truck } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link } from 'react-router'
import ProductCard from '../components/ProductCard'
import { PageLoader } from '../components/Spinner'
import api from '../lib/api'

export default function Home() {
  const [data, setData] = useState(null)
  const [activeSlide, setActiveSlide] = useState(0)

  useEffect(() => {
    // Ambil beberapa endpoint sekaligus secara paralel
    Promise.all([
      api.get('/banners'),
      api.get('/categories'),
      api.get('/products', { params: { featured: 1, per_page: 4 } }),
      api.get('/products', { params: { per_page: 8 } }),
    ]).then(([banners, categories, featured, latest]) =>
      setData({
        banners: banners.data.data,
        categories: categories.data.data,
        featured: featured.data.data,
        latest: latest.data.data,
      }),
    )
  }, [])

  // Banner berganti otomatis setiap 5 detik
  const bannerCount = data?.banners.length ?? 0
  useEffect(() => {
    if (bannerCount < 2) return
    const timer = setInterval(() => setActiveSlide((index) => (index + 1) % bannerCount), 5000)
    return () => clearInterval(timer)
  }, [bannerCount])

  if (!data) return <PageLoader />

  return (
    <div className="container-page space-y-14 py-8">
      {/* ========== HERO BANNER ========== */}
      {bannerCount > 0 && (
        <section className="relative overflow-hidden rounded-3xl bg-slate-900">
          {data.banners.map((banner, index) => (
            <div
              key={banner.id}
              className={`transition-opacity duration-700 ${index === activeSlide ? 'relative opacity-100' : 'pointer-events-none absolute inset-0 opacity-0'}`}
            >
              <img src={banner.image_url} alt={banner.title} className="h-72 w-full object-cover opacity-60 sm:h-96" />
              <div className="absolute inset-0 bg-gradient-to-r from-slate-900/90 via-slate-900/40 to-transparent" />
              <div className="absolute inset-0 flex flex-col justify-center gap-4 p-8 sm:p-14">
                <span className="w-fit rounded-full bg-white/15 px-3 py-1 text-xs font-medium text-white backdrop-blur">Promo Spesial</span>
                <h1 className="max-w-lg text-3xl font-extrabold tracking-tight text-white sm:text-5xl">{banner.title}</h1>
                <p className="max-w-md text-slate-200">{banner.subtitle}</p>
                <Link to={banner.link || '/products'} className="btn btn-primary w-fit">
                  Belanja Sekarang <ArrowRight className="size-4" />
                </Link>
              </div>
            </div>
          ))}
          <div className="absolute bottom-5 left-8 flex gap-2 sm:left-14">
            {data.banners.map((banner, index) => (
              <button
                key={banner.id}
                onClick={() => setActiveSlide(index)}
                className={`h-1.5 rounded-full transition-all ${index === activeSlide ? 'w-8 bg-white' : 'w-3 bg-white/40'}`}
              />
            ))}
          </div>
        </section>
      )}

      {/* ========== KEUNGGULAN ========== */}
      <section className="grid gap-4 sm:grid-cols-3">
        {[
          { icon: Truck, title: 'Pengiriman Cepat', text: 'Bekerja sama dengan kurir terpercaya' },
          { icon: CreditCard, title: 'Pembayaran Mudah', text: 'Transfer bank & verifikasi cepat' },
          { icon: BadgeCheck, title: 'Produk Original', text: 'Garansi uang kembali 100%' },
        ].map(({ icon: Icon, title, text }) => (
          <div key={title} className="card flex items-center gap-4 p-5">
            <span className="grid size-12 shrink-0 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
              <Icon className="size-6" />
            </span>
            <div>
              <p className="font-semibold">{title}</p>
              <p className="text-sm text-slate-500">{text}</p>
            </div>
          </div>
        ))}
      </section>

      {/* ========== KATEGORI ========== */}
      <section>
        <SectionTitle title="Belanja per Kategori" link="/products" />
        <div className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
          {data.categories.map((category) => (
            <Link
              key={category.id}
              to={`/products?category=${category.slug}`}
              className="card group flex flex-col items-center gap-3 p-5 text-center transition hover:border-indigo-200 hover:shadow-lg hover:shadow-indigo-100"
            >
              <img src={category.image_url} alt={category.name} className="size-16 rounded-2xl object-cover transition group-hover:scale-110" />
              <div>
                <p className="text-sm font-semibold">{category.name}</p>
                <p className="text-xs text-slate-500">{category.products_count} produk</p>
              </div>
            </Link>
          ))}
        </div>
      </section>

      {/* ========== PRODUK UNGGULAN ========== */}
      {data.featured.length > 0 && (
        <section>
          <SectionTitle title="Produk Unggulan" link="/products?featured=1" />
          <ProductGrid products={data.featured} />
        </section>
      )}

      {/* ========== PRODUK TERBARU ========== */}
      <section>
        <SectionTitle title="Produk Terbaru" link="/products" />
        <ProductGrid products={data.latest} />
      </section>
    </div>
  )
}

function SectionTitle({ title, link }) {
  return (
    <div className="mb-5 flex items-end justify-between">
      <h2 className="text-xl font-bold tracking-tight sm:text-2xl">{title}</h2>
      <Link to={link} className="flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:text-indigo-500">
        Lihat semua <ArrowRight className="size-4" />
      </Link>
    </div>
  )
}

function ProductGrid({ products }) {
  return (
    <div className="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
      {products.map((product) => (
        <ProductCard key={product.id} product={product} />
      ))}
    </div>
  )
}
```

📄 **`src/pages/Products.jsx`**

```jsx
import { PackageSearch, SlidersHorizontal } from 'lucide-react'
import { useEffect, useState } from 'react'
import { useSearchParams } from 'react-router'
import EmptyState from '../components/EmptyState'
import Pagination from '../components/Pagination'
import ProductCard from '../components/ProductCard'
import { PageLoader } from '../components/Spinner'
import api from '../lib/api'

export default function Products() {
  // Semua filter disimpan di URL (?category=buku&sort=price_asc) agar bisa dibagikan / di-refresh
  const [searchParams, setSearchParams] = useSearchParams()
  const [products, setProducts] = useState([])
  const [meta, setMeta] = useState(null)
  const [categories, setCategories] = useState([])
  const [brands, setBrands] = useState([])
  const [loading, setLoading] = useState(true)
  const [price, setPrice] = useState({ min: searchParams.get('min_price') ?? '', max: searchParams.get('max_price') ?? '' })

  useEffect(() => {
    api.get('/categories').then(({ data }) => setCategories(data.data))
    api.get('/brands').then(({ data }) => setBrands(data.data))
  }, [])

  useEffect(() => {
    setLoading(true)
    api
      .get('/products', { params: Object.fromEntries(searchParams) })
      .then(({ data }) => {
        setProducts(data.data)
        setMeta(data.meta)
      })
      .finally(() => setLoading(false))
  }, [searchParams])

  const updateFilters = (changes) => {
    const params = new URLSearchParams(searchParams)
    Object.entries(changes).forEach(([key, value]) => (value ? params.set(key, value) : params.delete(key)))
    if (!('page' in changes)) params.delete('page') // kembali ke halaman 1 saat filter berubah
    setSearchParams(params)
  }

  const activeCategory = searchParams.get('category') ?? ''
  const search = searchParams.get('search')

  return (
    <div className="container-page py-8">
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">{search ? `Hasil pencarian "${search}"` : 'Semua Produk'}</h1>
        {meta && <p className="mt-1 text-sm text-slate-500">{meta.total} produk ditemukan</p>}
      </div>

      <div className="grid gap-8 lg:grid-cols-[240px_1fr]">
        {/* ========== SIDEBAR FILTER ========== */}
        <aside className="space-y-6">
          <div className="card p-5">
            <h3 className="mb-3 flex items-center gap-2 text-sm font-semibold">
              <SlidersHorizontal className="size-4" /> Kategori
            </h3>
            <div className="flex flex-wrap gap-2 lg:flex-col lg:gap-1">
              {[{ slug: '', name: 'Semua Kategori' }, ...categories].map((category) => (
                <button
                  key={category.slug}
                  onClick={() => updateFilters({ category: category.slug })}
                  className={`rounded-lg px-3 py-2 text-left text-sm transition ${
                    activeCategory === category.slug ? 'bg-indigo-50 font-semibold text-indigo-700' : 'text-slate-600 hover:bg-slate-50'
                  }`}
                >
                  {category.name}
                </button>
              ))}
            </div>
          </div>

          <div className="card space-y-4 p-5">
            <div>
              <label className="label">Brand</label>
              <select value={searchParams.get('brand') ?? ''} onChange={(e) => updateFilters({ brand: e.target.value })} className="input">
                <option value="">Semua Brand</option>
                {brands.map((brand) => (
                  <option key={brand.id} value={brand.slug}>{brand.name}</option>
                ))}
              </select>
            </div>

            <form
              onSubmit={(e) => {
                e.preventDefault()
                updateFilters({ min_price: price.min, max_price: price.max })
              }}
            >
              <label className="label">Rentang Harga</label>
              <div className="flex gap-2">
                <input type="number" placeholder="Min" value={price.min} onChange={(e) => setPrice({ ...price, min: e.target.value })} className="input" />
                <input type="number" placeholder="Max" value={price.max} onChange={(e) => setPrice({ ...price, max: e.target.value })} className="input" />
              </div>
              <button className="btn btn-secondary mt-3 w-full">Terapkan</button>
            </form>
          </div>
        </aside>

        {/* ========== DAFTAR PRODUK ========== */}
        <section className="space-y-6">
          <div className="flex justify-end">
            <select value={searchParams.get('sort') ?? ''} onChange={(e) => updateFilters({ sort: e.target.value })} className="input w-auto">
              <option value="">Terbaru</option>
              <option value="popular">Terpopuler</option>
              <option value="price_asc">Harga Terendah</option>
              <option value="price_desc">Harga Tertinggi</option>
            </select>
          </div>

          {loading ? (
            <PageLoader />
          ) : products.length === 0 ? (
            <EmptyState icon={PackageSearch} title="Produk tidak ditemukan" description="Coba ubah kata kunci atau filter pencarian Anda." />
          ) : (
            <div className="grid grid-cols-2 gap-4 sm:gap-6 xl:grid-cols-3">
              {products.map((product) => (
                <ProductCard key={product.id} product={product} />
              ))}
            </div>
          )}

          <Pagination meta={meta} onChange={(page) => updateFilters({ page })} />
        </section>
      </div>
    </div>
  )
}
```

> 📘 Filter disimpan di **query string URL** dengan `useSearchParams()`. Keuntungannya: filter tetap ada saat halaman di-*refresh* dan link bisa dibagikan, contoh `/products?category=buku&sort=price_asc`.

📄 **`src/pages/ProductDetail.jsx`**

```jsx
import { Heart, Minus, Plus, ShoppingCart } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import ProductCard from '../components/ProductCard'
import ProductReviews from '../components/ProductReviews'
import Rating from '../components/Rating'
import { PageLoader } from '../components/Spinner'
import { useAuth } from '../context/AuthContext'
import { useCart } from '../context/CartContext'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { errorMessage, formatRupiah } from '../lib/format'
import NotFound from './NotFound'

export default function ProductDetail() {
  const { slug } = useParams()
  const { user } = useAuth()
  const { addToCart } = useCart()
  const toast = useToast()
  const navigate = useNavigate()

  const [product, setProduct] = useState(null)
  const [related, setRelated] = useState([])
  const [canReview, setCanReview] = useState(false)
  const [activeImage, setActiveImage] = useState(null)
  const [quantity, setQuantity] = useState(1)
  const [adding, setAdding] = useState(false)
  const [notFound, setNotFound] = useState(false)

  useEffect(() => {
    setProduct(null)
    setQuantity(1)
    api
      .get(`/products/${slug}`)
      .then(({ data }) => {
        setProduct(data.data)
        setRelated(data.related)
        setCanReview(data.can_review)
        setActiveImage(data.data.thumbnail_url)
      })
      .catch(() => setNotFound(true))
  }, [slug, user])

  // Arahkan ke login jika belum login, lalu kembali ke halaman ini
  const requireLogin = () => {
    if (user) return false
    navigate('/login', { state: { from: { pathname: `/products/${slug}` } } })
    return true
  }

  const handleAddToCart = async () => {
    if (requireLogin()) return
    setAdding(true)
    try {
      await addToCart(product.id, quantity)
    } catch (error) {
      toast.error(errorMessage(error))
    } finally {
      setAdding(false)
    }
  }

  const toggleWishlist = async () => {
    if (requireLogin()) return
    const { data } = await api.post(`/wishlist/${product.id}`)
    setProduct({ ...product, is_wishlisted: data.is_wishlisted })
    toast.success(data.message)
  }

  if (notFound) return <NotFound />
  if (!product) return <PageLoader />

  const gallery = [product.thumbnail_url, ...product.images.map((image) => image.url)]

  return (
    <div className="container-page space-y-12 py-8">
      <nav className="text-sm text-slate-500">
        <Link to="/products" className="hover:text-indigo-600">Produk</Link> /{' '}
        <Link to={`/products?category=${product.category.slug}`} className="hover:text-indigo-600">{product.category.name}</Link> /{' '}
        <span className="text-slate-700">{product.name}</span>
      </nav>

      <div className="grid gap-10 lg:grid-cols-2">
        {/* ========== GALERI ========== */}
        <div className="space-y-4">
          <div className="card overflow-hidden">
            <img src={activeImage} alt={product.name} className="aspect-square w-full object-cover" />
          </div>
          {gallery.length > 1 && (
            <div className="grid grid-cols-5 gap-3">
              {gallery.map((url) => (
                <button
                  key={url}
                  onClick={() => setActiveImage(url)}
                  className={`overflow-hidden rounded-xl ring-2 transition ${activeImage === url ? 'ring-indigo-600' : 'ring-transparent hover:ring-slate-300'}`}
                >
                  <img src={url} alt="" className="aspect-square w-full object-cover" />
                </button>
              ))}
            </div>
          )}
        </div>

        {/* ========== INFO PRODUK ========== */}
        <div className="space-y-6">
          <div>
            <p className="text-sm font-semibold text-indigo-600">{product.brand?.name ?? product.category.name}</p>
            <h1 className="mt-1 text-3xl font-bold tracking-tight">{product.name}</h1>
            <div className="mt-3 flex items-center gap-3 text-sm text-slate-500">
              <Rating value={product.rating} />
              <span>{product.rating > 0 ? `${product.rating} · ${product.reviews_count} ulasan` : 'Belum ada ulasan'}</span>
            </div>
          </div>

          <p className="text-3xl font-extrabold">{formatRupiah(product.price)}</p>

          <div className="flex flex-wrap gap-2">
            {product.tags.map((tag) => (
              <Link key={tag.id} to={`/products?tag=${tag.slug}`} className="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600 hover:bg-indigo-50 hover:text-indigo-700">
                #{tag.name}
              </Link>
            ))}
          </div>

          <div className="card space-y-5 p-5">
            <div className="flex items-center justify-between text-sm">
              <span className="text-slate-500">Stok tersedia</span>
              <span className={`font-semibold ${product.stock > 0 ? 'text-emerald-600' : 'text-rose-600'}`}>
                {product.stock > 0 ? `${product.stock} pcs` : 'Habis'}
              </span>
            </div>

            <div className="flex items-center gap-3">
              <div className="flex items-center rounded-xl ring-1 ring-slate-200">
                <button onClick={() => setQuantity(Math.max(1, quantity - 1))} className="p-3 text-slate-600 hover:text-indigo-600">
                  <Minus className="size-4" />
                </button>
                <span className="w-10 text-center font-semibold">{quantity}</span>
                <button onClick={() => setQuantity(Math.min(product.stock, quantity + 1))} className="p-3 text-slate-600 hover:text-indigo-600">
                  <Plus className="size-4" />
                </button>
              </div>
              <button onClick={handleAddToCart} disabled={adding || product.stock === 0} className="btn btn-primary flex-1 py-3">
                <ShoppingCart className="size-5" /> {adding ? 'Menambahkan...' : 'Tambah ke Keranjang'}
              </button>
              <button
                onClick={toggleWishlist}
                className={`btn btn-secondary p-3 ${product.is_wishlisted ? 'text-rose-500' : ''}`}
                title="Wishlist"
              >
                <Heart className={`size-5 ${product.is_wishlisted ? 'fill-rose-500' : ''}`} />
              </button>
            </div>
          </div>

          <div>
            <h2 className="mb-2 font-semibold">Deskripsi</h2>
            <p className="text-sm leading-relaxed whitespace-pre-line text-slate-600">{product.description}</p>
          </div>
        </div>
      </div>

      <ProductReviews key={slug} slug={slug} canReview={canReview} onReviewed={() => setCanReview(false)} />

      {related.length > 0 && (
        <section>
          <h2 className="mb-5 text-xl font-bold tracking-tight">Produk Terkait</h2>
          <div className="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
            {related.map((item) => (
              <ProductCard key={item.id} product={item} />
            ))}
          </div>
        </section>
      )}
    </div>
  )
}
```

📄 **`src/pages/NotFound.jsx`**

```jsx
import { Link } from 'react-router'

export default function NotFound() {
  return (
    <div className="container-page grid min-h-[60vh] place-items-center text-center">
      <div>
        <p className="text-sm font-semibold text-indigo-600">404</p>
        <h1 className="mt-2 text-3xl font-bold tracking-tight">Halaman tidak ditemukan</h1>
        <p className="mt-2 text-slate-500">Maaf, halaman yang Anda cari tidak tersedia.</p>
        <Link to="/" className="btn btn-primary mt-8">Kembali ke Beranda</Link>
      </div>
    </div>
  )
}
```

### 28.2 Halaman autentikasi

📄 **`src/pages/auth/Login.jsx`**

```jsx
import { useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import AuthCard from '../../components/AuthCard'
import Input from '../../components/Input'
import { useAuth } from '../../context/AuthContext'
import { useToast } from '../../context/ToastContext'
import { validationErrors } from '../../lib/format'

export default function Login() {
  const { login } = useAuth()
  const toast = useToast()
  const [searchParams] = useSearchParams()
  const [form, setForm] = useState({ email: '', password: '' })
  const [errors, setErrors] = useState({})
  const [loading, setLoading] = useState(false)

  const handleSubmit = async (event) => {
    event.preventDefault()
    setLoading(true)
    setErrors({})
    try {
      const data = await login(form)
      toast.success(data.message)
      // Redirect ditangani oleh <GuestRoute> (kembali ke halaman asal)
    } catch (error) {
      setErrors(validationErrors(error))
      setLoading(false)
    }
  }

  return (
    <AuthCard
      title="Selamat datang kembali"
      subtitle="Masuk untuk melanjutkan belanja"
      footer={<>Belum punya akun? <Link to="/register" className="font-semibold text-indigo-600">Daftar sekarang</Link></>}
    >
      {searchParams.get('verified') && (
        <p className="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">Email berhasil diverifikasi. Silakan masuk.</p>
      )}
      <form onSubmit={handleSubmit} className="space-y-5">
        <Input label="Email" type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} error={errors.email} placeholder="customer@larashop.test" autoFocus />
        <div>
          <div className="mb-1.5 flex justify-between">
            <span className="text-sm font-medium text-slate-700">Password</span>
            <Link to="/forgot-password" className="text-sm font-semibold text-indigo-600">Lupa password?</Link>
          </div>
          <Input type="password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} error={errors.password} />
        </div>
        <button disabled={loading} className="btn btn-primary w-full py-3">{loading ? 'Memproses...' : 'Masuk'}</button>
      </form>
    </AuthCard>
  )
}
```

📄 **`src/pages/auth/Register.jsx`**

```jsx
import { useState } from 'react'
import { Link } from 'react-router'
import AuthCard from '../../components/AuthCard'
import Input from '../../components/Input'
import { useAuth } from '../../context/AuthContext'
import { useToast } from '../../context/ToastContext'
import { validationErrors } from '../../lib/format'

export default function Register() {
  const { register } = useAuth()
  const toast = useToast()
  const [form, setForm] = useState({ name: '', email: '', phone: '', password: '', password_confirmation: '' })
  const [errors, setErrors] = useState({})
  const [loading, setLoading] = useState(false)

  const field = (name) => ({
    value: form[name],
    onChange: (e) => setForm({ ...form, [name]: e.target.value }),
    error: errors[name],
  })

  const handleSubmit = async (event) => {
    event.preventDefault()
    setLoading(true)
    setErrors({})
    try {
      const data = await register(form)
      toast.success(data.message)
    } catch (error) {
      setErrors(validationErrors(error))
      setLoading(false)
    }
  }

  return (
    <AuthCard
      title="Buat akun baru"
      subtitle="Gratis dan hanya butuh 1 menit"
      footer={<>Sudah punya akun? <Link to="/login" className="font-semibold text-indigo-600">Masuk</Link></>}
    >
      <form onSubmit={handleSubmit} className="space-y-4">
        <Input label="Nama Lengkap" autoFocus {...field('name')} />
        <Input label="Email" type="email" {...field('email')} />
        <Input label="No. HP (opsional)" {...field('phone')} />
        <Input label="Password" type="password" {...field('password')} />
        <Input label="Konfirmasi Password" type="password" {...field('password_confirmation')} />
        <button disabled={loading} className="btn btn-primary w-full py-3">{loading ? 'Memproses...' : 'Daftar'}</button>
      </form>
    </AuthCard>
  )
}
```

📄 **`src/pages/auth/ForgotPassword.jsx`**

```jsx
import { useState } from 'react'
import { Link } from 'react-router'
import AuthCard from '../../components/AuthCard'
import Input from '../../components/Input'
import api from '../../lib/api'
import { validationErrors } from '../../lib/format'

export default function ForgotPassword() {
  const [email, setEmail] = useState('')
  const [errors, setErrors] = useState({})
  const [message, setMessage] = useState('')
  const [loading, setLoading] = useState(false)

  const handleSubmit = async (event) => {
    event.preventDefault()
    setLoading(true)
    setErrors({})
    try {
      const { data } = await api.post('/forgot-password', { email })
      setMessage(data.message)
    } catch (error) {
      setErrors(validationErrors(error))
    } finally {
      setLoading(false)
    }
  }

  return (
    <AuthCard
      title="Lupa password?"
      subtitle="Kami akan mengirim link reset ke email Anda"
      footer={<Link to="/login" className="font-semibold text-indigo-600">&larr; Kembali ke halaman masuk</Link>}
    >
      {message ? (
        <p className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{message}</p>
      ) : (
        <form onSubmit={handleSubmit} className="space-y-5">
          <Input label="Email" type="email" value={email} onChange={(e) => setEmail(e.target.value)} error={errors.email} autoFocus />
          <button disabled={loading} className="btn btn-primary w-full py-3">{loading ? 'Mengirim...' : 'Kirim Link Reset'}</button>
        </form>
      )}
    </AuthCard>
  )
}
```

📄 **`src/pages/auth/ResetPassword.jsx`**

```jsx
import { useState } from 'react'
import { useNavigate, useSearchParams } from 'react-router'
import AuthCard from '../../components/AuthCard'
import Input from '../../components/Input'
import { useToast } from '../../context/ToastContext'
import api from '../../lib/api'
import { validationErrors } from '../../lib/format'

export default function ResetPassword() {
  // Link dari email: /reset-password?token=xxx&email=yyy
  const [searchParams] = useSearchParams()
  const navigate = useNavigate()
  const toast = useToast()
  const [form, setForm] = useState({
    token: searchParams.get('token') ?? '',
    email: searchParams.get('email') ?? '',
    password: '',
    password_confirmation: '',
  })
  const [errors, setErrors] = useState({})
  const [loading, setLoading] = useState(false)

  const handleSubmit = async (event) => {
    event.preventDefault()
    setLoading(true)
    setErrors({})
    try {
      const { data } = await api.post('/reset-password', form)
      toast.success(data.message)
      navigate('/login')
    } catch (error) {
      setErrors(validationErrors(error))
      setLoading(false)
    }
  }

  return (
    <AuthCard title="Reset password" subtitle="Buat password baru untuk akun Anda">
      <form onSubmit={handleSubmit} className="space-y-4">
        <Input label="Email" type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} error={errors.email} />
        <Input label="Password Baru" type="password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} error={errors.password} />
        <Input label="Konfirmasi Password Baru" type="password" value={form.password_confirmation} onChange={(e) => setForm({ ...form, password_confirmation: e.target.value })} />
        <button disabled={loading} className="btn btn-primary w-full py-3">{loading ? 'Menyimpan...' : 'Simpan Password'}</button>
      </form>
    </AuthCard>
  )
}
```

> 📘 Link reset password di email customer berbentuk `http://localhost:5183/reset-password?token=...&email=...` (diatur di `AppServiceProvider`, Langkah 10).

### 28.3 Halaman belanja

📄 **`src/pages/Cart.jsx`**

```jsx
import { Minus, Plus, ShoppingCart, Trash2 } from 'lucide-react'
import { Link } from 'react-router'
import EmptyState from '../components/EmptyState'
import { PageLoader } from '../components/Spinner'
import { useCart } from '../context/CartContext'
import { useToast } from '../context/ToastContext'
import { errorMessage, formatRupiah } from '../lib/format'

export default function Cart() {
  const { cart, updateItem, removeItem } = useCart()
  const toast = useToast()

  const changeQuantity = async (item, quantity) => {
    if (quantity < 1) return
    try {
      await updateItem(item.id, quantity)
    } catch (error) {
      toast.error(errorMessage(error))
    }
  }

  if (!cart) return <PageLoader />

  return (
    <div className="container-page py-8">
      <h1 className="mb-8 text-2xl font-bold tracking-tight sm:text-3xl">Keranjang Belanja</h1>

      {cart.items.length === 0 ? (
        <EmptyState
          icon={ShoppingCart}
          title="Keranjang masih kosong"
          description="Yuk, temukan produk favoritmu dan tambahkan ke keranjang."
          action={<Link to="/products" className="btn btn-primary">Mulai Belanja</Link>}
        />
      ) : (
        <div className="grid gap-8 lg:grid-cols-[1fr_360px]">
          <div className="card divide-y divide-slate-100">
            {cart.items.map((item) => (
              <div key={item.id} className="flex gap-4 p-5">
                <img src={item.product.thumbnail_url} alt="" className="size-24 rounded-xl object-cover" />
                <div className="flex flex-1 flex-col justify-between gap-3 sm:flex-row sm:items-center">
                  <div>
                    <Link to={`/products/${item.product.slug}`} className="font-semibold hover:text-indigo-600">{item.product.name}</Link>
                    <p className="text-sm text-slate-500">{formatRupiah(item.product.price)} · stok {item.product.stock}</p>
                  </div>
                  <div className="flex items-center gap-4">
                    <div className="flex items-center rounded-xl ring-1 ring-slate-200">
                      <button onClick={() => changeQuantity(item, item.quantity - 1)} className="p-2 text-slate-500 hover:text-indigo-600"><Minus className="size-4" /></button>
                      <span className="w-8 text-center text-sm font-semibold">{item.quantity}</span>
                      <button onClick={() => changeQuantity(item, item.quantity + 1)} className="p-2 text-slate-500 hover:text-indigo-600"><Plus className="size-4" /></button>
                    </div>
                    <p className="w-28 text-right font-semibold">{formatRupiah(item.subtotal)}</p>
                    <button onClick={() => removeItem(item.id)} className="rounded-lg p-2 text-slate-400 hover:bg-rose-50 hover:text-rose-600"><Trash2 className="size-4" /></button>
                  </div>
                </div>
              </div>
            ))}
          </div>

          <div className="card h-fit space-y-4 p-6 lg:sticky lg:top-24">
            <h2 className="font-semibold">Ringkasan Belanja</h2>
            <div className="flex justify-between text-sm">
              <span className="text-slate-500">Total ({cart.total_quantity} barang)</span>
              <span className="font-semibold">{formatRupiah(cart.subtotal)}</span>
            </div>
            <Link to="/checkout" className="btn btn-primary w-full py-3">Lanjut ke Checkout</Link>
          </div>
        </div>
      )}
    </div>
  )
}
```

📄 **`src/pages/Checkout.jsx`**

```jsx
import { MapPin, Plus, TicketPercent, Truck } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Navigate, useNavigate } from 'react-router'
import AddressForm from '../components/AddressForm'
import { PageLoader } from '../components/Spinner'
import { useCart } from '../context/CartContext'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { errorMessage, formatRupiah } from '../lib/format'

export default function Checkout() {
  const { cart, refreshCart } = useCart()
  const toast = useToast()
  const navigate = useNavigate()

  const [addresses, setAddresses] = useState(null)
  const [couriers, setCouriers] = useState([])
  const [form, setForm] = useState({ address_id: null, courier_id: null, notes: '' })
  const [showAddressForm, setShowAddressForm] = useState(false)
  const [couponCode, setCouponCode] = useState('')
  const [coupon, setCoupon] = useState(null)
  const [submitting, setSubmitting] = useState(false)

  useEffect(() => {
    Promise.all([api.get('/addresses'), api.get('/couriers')]).then(([addressRes, courierRes]) => {
      const list = addressRes.data.data
      setAddresses(list)
      setCouriers(courierRes.data.data)
      setForm((current) => ({
        ...current,
        address_id: list.find((address) => address.is_default)?.id ?? list[0]?.id ?? null,
        courier_id: courierRes.data.data[0]?.id ?? null,
      }))
      setShowAddressForm(list.length === 0)
    })
  }, [])

  if (!cart || !addresses) return <PageLoader />
  if (cart.items.length === 0) return <Navigate to="/cart" replace />

  const courier = couriers.find((item) => item.id === form.courier_id)
  const discount = coupon?.discount ?? 0
  const total = cart.subtotal - discount + (courier?.cost ?? 0)

  const applyCoupon = async () => {
    try {
      const { data } = await api.post('/coupons/check', { code: couponCode })
      setCoupon(data.data)
      toast.success(data.message)
    } catch (error) {
      setCoupon(null)
      toast.error(errorMessage(error))
    }
  }

  const handleAddressSaved = (address) => {
    setAddresses((list) => [address, ...list])
    setForm({ ...form, address_id: address.id })
    setShowAddressForm(false)
  }

  const placeOrder = async () => {
    setSubmitting(true)
    try {
      const { data } = await api.post('/checkout', { ...form, coupon_code: coupon?.code })
      toast.success(data.message)
      navigate(`/orders/${data.data.id}`, { replace: true })
      refreshCart() // keranjang sudah dikosongkan oleh backend
    } catch (error) {
      toast.error(errorMessage(error))
      setSubmitting(false)
    }
  }

  return (
    <div className="container-page py-8">
      <h1 className="mb-8 text-2xl font-bold tracking-tight sm:text-3xl">Checkout</h1>

      <div className="grid gap-8 lg:grid-cols-[1fr_380px]">
        <div className="space-y-6">
          {/* ========== ALAMAT ========== */}
          <section className="card p-6">
            <div className="mb-4 flex items-center justify-between">
              <h2 className="flex items-center gap-2 font-semibold"><MapPin className="size-5 text-indigo-600" /> Alamat Pengiriman</h2>
              {!showAddressForm && (
                <button onClick={() => setShowAddressForm(true)} className="flex items-center gap-1 text-sm font-semibold text-indigo-600">
                  <Plus className="size-4" /> Alamat Baru
                </button>
              )}
            </div>

            {showAddressForm ? (
              <AddressForm onSaved={handleAddressSaved} onCancel={addresses.length ? () => setShowAddressForm(false) : null} />
            ) : (
              <div className="grid gap-3">
                {addresses.map((address) => (
                  <label
                    key={address.id}
                    className={`flex cursor-pointer gap-3 rounded-xl p-4 ring-1 transition ${
                      form.address_id === address.id ? 'bg-indigo-50/50 ring-2 ring-indigo-600' : 'ring-slate-200 hover:ring-slate-300'
                    }`}
                  >
                    <input type="radio" checked={form.address_id === address.id} onChange={() => setForm({ ...form, address_id: address.id })} className="mt-1 accent-indigo-600" />
                    <div className="text-sm">
                      <p className="font-semibold">{address.label} · {address.recipient_name} <span className="font-normal text-slate-500">({address.phone})</span></p>
                      <p className="mt-1 text-slate-500">{address.full_text}</p>
                    </div>
                  </label>
                ))}
              </div>
            )}
          </section>

          {/* ========== KURIR ========== */}
          <section className="card p-6">
            <h2 className="mb-4 flex items-center gap-2 font-semibold"><Truck className="size-5 text-indigo-600" /> Pilih Kurir</h2>
            <div className="grid gap-3 sm:grid-cols-2">
              {couriers.map((item) => (
                <label
                  key={item.id}
                  className={`flex cursor-pointer items-center justify-between rounded-xl p-4 ring-1 transition ${
                    form.courier_id === item.id ? 'bg-indigo-50/50 ring-2 ring-indigo-600' : 'ring-slate-200 hover:ring-slate-300'
                  }`}
                >
                  <span className="flex items-center gap-3">
                    <input type="radio" checked={form.courier_id === item.id} onChange={() => setForm({ ...form, courier_id: item.id })} className="accent-indigo-600" />
                    <span className="text-sm">
                      <span className="block font-semibold">{item.name} {item.service}</span>
                      <span className="text-slate-500">Estimasi {item.estimate}</span>
                    </span>
                  </span>
                  <span className="text-sm font-semibold">{formatRupiah(item.cost)}</span>
                </label>
              ))}
            </div>
          </section>

          <section className="card p-6">
            <label className="label">Catatan untuk penjual (opsional)</label>
            <textarea value={form.notes} onChange={(e) => setForm({ ...form, notes: e.target.value })} rows={2} className="input" placeholder="Contoh: warna hitam, packing kayu" />
          </section>
        </div>

        {/* ========== RINGKASAN ========== */}
        <aside className="card h-fit space-y-5 p-6 lg:sticky lg:top-24">
          <h2 className="font-semibold">Ringkasan Pesanan</h2>
          <ul className="space-y-3">
            {cart.items.map((item) => (
              <li key={item.id} className="flex items-center gap-3 text-sm">
                <img src={item.product.thumbnail_url} alt="" className="size-12 rounded-lg object-cover" />
                <span className="flex-1">
                  <span className="line-clamp-1 font-medium">{item.product.name}</span>
                  <span className="text-slate-500">{item.quantity} x {formatRupiah(item.product.price)}</span>
                </span>
              </li>
            ))}
          </ul>

          <div className="flex gap-2">
            <div className="relative flex-1">
              <TicketPercent className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
              <input value={couponCode} onChange={(e) => setCouponCode(e.target.value.toUpperCase())} placeholder="Kode kupon" className="input pl-9 uppercase" />
            </div>
            <button onClick={applyCoupon} disabled={!couponCode} className="btn btn-secondary">Pakai</button>
          </div>
          {coupon && (
            <p className="rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-700">
              Kupon <b>{coupon.code}</b> aktif. {coupon.description}
            </p>
          )}

          <dl className="space-y-2 border-t border-slate-100 pt-4 text-sm">
            <Row label="Subtotal" value={formatRupiah(cart.subtotal)} />
            {discount > 0 && <Row label="Diskon" value={`-${formatRupiah(discount)}`} className="text-emerald-600" />}
            <Row label="Ongkos kirim" value={formatRupiah(courier?.cost ?? 0)} />
            <Row label="Total Bayar" value={formatRupiah(total)} className="border-t border-slate-100 pt-3 text-base font-bold" />
          </dl>

          <button onClick={placeOrder} disabled={submitting || !form.address_id || !form.courier_id} className="btn btn-primary w-full py-3">
            {submitting ? 'Memproses...' : 'Buat Pesanan'}
          </button>
        </aside>
      </div>
    </div>
  )
}

function Row({ label, value, className = '' }) {
  return (
    <div className={`flex justify-between ${className}`}>
      <dt className="text-slate-500">{label}</dt>
      <dd className="font-semibold">{value}</dd>
    </div>
  )
}
```

📄 **`src/pages/Orders.jsx`**

```jsx
import { Receipt } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import EmptyState from '../components/EmptyState'
import Pagination from '../components/Pagination'
import { PageLoader } from '../components/Spinner'
import StatusBadge from '../components/StatusBadge'
import api from '../lib/api'
import { formatDate, formatRupiah } from '../lib/format'

const tabs = [
  { value: '', label: 'Semua' },
  { value: 'pending', label: 'Belum Bayar' },
  { value: 'paid', label: 'Dibayar' },
  { value: 'processing', label: 'Diproses' },
  { value: 'shipped', label: 'Dikirim' },
  { value: 'completed', label: 'Selesai' },
  { value: 'cancelled', label: 'Dibatalkan' },
]

export default function Orders() {
  const [searchParams, setSearchParams] = useSearchParams()
  const [orders, setOrders] = useState(null)
  const [meta, setMeta] = useState(null)
  const status = searchParams.get('status') ?? ''

  useEffect(() => {
    setOrders(null)
    api.get('/orders', { params: Object.fromEntries(searchParams) }).then(({ data }) => {
      setOrders(data.data)
      setMeta(data.meta)
    })
  }, [searchParams])

  return (
    <div className="container-page py-8">
      <h1 className="mb-6 text-2xl font-bold tracking-tight sm:text-3xl">Pesanan Saya</h1>

      <div className="mb-6 flex gap-2 overflow-x-auto pb-1">
        {tabs.map((tab) => (
          <button
            key={tab.value}
            onClick={() => setSearchParams(tab.value ? { status: tab.value } : {})}
            className={`rounded-full px-4 py-2 text-sm font-medium whitespace-nowrap transition ${
              status === tab.value ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50'
            }`}
          >
            {tab.label}
          </button>
        ))}
      </div>

      {!orders ? (
        <PageLoader />
      ) : orders.length === 0 ? (
        <EmptyState icon={Receipt} title="Belum ada pesanan" description="Pesanan yang Anda buat akan muncul di sini." action={<Link to="/products" className="btn btn-primary">Belanja Sekarang</Link>} />
      ) : (
        <div className="space-y-4">
          {orders.map((order) => (
            <Link key={order.id} to={`/orders/${order.id}`} className="card block p-5 transition hover:border-indigo-200 hover:shadow-lg hover:shadow-slate-200/60">
              <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                <div>
                  <p className="font-semibold">{order.invoice_number}</p>
                  <p className="text-xs text-slate-500">{formatDate(order.created_at)}</p>
                </div>
                <StatusBadge status={order.status} label={order.status_label} />
              </div>
              <div className="flex items-center gap-4 pt-4">
                <img src={order.items[0]?.thumbnail_url} alt="" className="size-16 rounded-xl bg-slate-100 object-cover" />
                <div className="flex-1 text-sm">
                  <p className="font-medium">{order.items[0]?.product_name}</p>
                  {order.items_count > 1 && <p className="text-slate-500">+{order.items_count - 1} produk lainnya</p>}
                </div>
                <div className="text-right">
                  <p className="text-xs text-slate-500">Total Belanja</p>
                  <p className="font-bold">{formatRupiah(order.total)}</p>
                </div>
              </div>
            </Link>
          ))}
          <Pagination meta={meta} onChange={(page) => setSearchParams({ ...Object.fromEntries(searchParams), page })} />
        </div>
      )}
    </div>
  )
}
```

📄 **`src/pages/OrderDetail.jsx`**

```jsx
import { CircleCheck, Clock, Landmark, Upload } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link, useParams } from 'react-router'
import Input from '../components/Input'
import { PageLoader } from '../components/Spinner'
import StatusBadge from '../components/StatusBadge'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'
import { errorMessage, formatDate, formatRupiah, validationErrors } from '../lib/format'
import NotFound from './NotFound'

const steps = [
  { value: 'pending', label: 'Dibuat' },
  { value: 'paid', label: 'Dibayar' },
  { value: 'processing', label: 'Diproses' },
  { value: 'shipped', label: 'Dikirim' },
  { value: 'completed', label: 'Selesai' },
]

export default function OrderDetail() {
  const { id } = useParams()
  const toast = useToast()
  const [order, setOrder] = useState(null)
  const [notFound, setNotFound] = useState(false)

  useEffect(() => {
    api
      .get(`/orders/${id}`)
      .then(({ data }) => setOrder(data.data))
      .catch(() => setNotFound(true))
  }, [id])

  // Aksi tombol: cancel / complete
  const runAction = async (action, confirmText) => {
    if (!window.confirm(confirmText)) return
    try {
      const { data } = await api.post(`/orders/${id}/${action}`)
      setOrder(data.data)
      toast.success(data.message)
    } catch (error) {
      toast.error(errorMessage(error))
    }
  }

  if (notFound) return <NotFound />
  if (!order) return <PageLoader />

  const currentStep = steps.findIndex((step) => step.value === order.status)

  return (
    <div className="container-page max-w-5xl space-y-6 py-8">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <Link to="/orders" className="text-sm text-slate-500 hover:text-indigo-600">&larr; Pesanan Saya</Link>
          <h1 className="mt-1 text-2xl font-bold tracking-tight">{order.invoice_number}</h1>
          <p className="text-sm text-slate-500">Dibuat {formatDate(order.created_at)}</p>
        </div>
        <StatusBadge status={order.status} label={order.status_label} />
      </div>

      {/* ========== PROGRESS STATUS ========== */}
      {order.status === 'cancelled' ? (
        <div className="card border-rose-200 bg-rose-50 p-5 text-sm text-rose-700">Pesanan ini telah dibatalkan.</div>
      ) : (
        <div className="card p-6">
          <ol className="grid grid-cols-5">
            {steps.map((step, index) => (
              <li key={step.value} className="relative flex flex-col items-center gap-2 text-center">
                {index > 0 && <span className={`absolute top-4 right-1/2 h-0.5 w-full ${index <= currentStep ? 'bg-indigo-600' : 'bg-slate-200'}`} />}
                <span className={`relative z-10 grid size-8 place-items-center rounded-full text-xs font-bold ${index <= currentStep ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-400'}`}>
                  {index < currentStep ? <CircleCheck className="size-4" /> : index + 1}
                </span>
                <span className={`text-xs font-medium ${index <= currentStep ? 'text-slate-900' : 'text-slate-400'}`}>{step.label}</span>
              </li>
            ))}
          </ol>
        </div>
      )}

      <div className="grid gap-6 lg:grid-cols-[1fr_340px]">
        <div className="space-y-6">
          {/* ========== PEMBAYARAN ========== */}
          {order.status === 'pending' && <PaymentSection order={order} onUpdated={setOrder} />}

          {/* ========== ITEM ========== */}
          <section className="card divide-y divide-slate-100">
            {order.items.map((item) => (
              <div key={item.id} className="flex items-center gap-4 p-5">
                <img src={item.thumbnail_url} alt="" className="size-16 rounded-xl bg-slate-100 object-cover" />
                <div className="flex-1 text-sm">
                  <p className="font-semibold">{item.product_name}</p>
                  <p className="text-slate-500">{item.quantity} x {formatRupiah(item.price)}</p>
                  {order.status === 'completed' && item.product_slug && (
                    <Link to={`/products/${item.product_slug}`} className="mt-1 inline-block text-xs font-semibold text-indigo-600">Beri ulasan &rarr;</Link>
                  )}
                </div>
                <p className="font-semibold">{formatRupiah(item.subtotal)}</p>
              </div>
            ))}
            <dl className="space-y-2 p-5 text-sm">
              <div className="flex justify-between"><dt className="text-slate-500">Subtotal</dt><dd>{formatRupiah(order.subtotal)}</dd></div>
              {order.discount > 0 && (
                <div className="flex justify-between text-emerald-600"><dt>Diskon {order.coupon_code && `(${order.coupon_code})`}</dt><dd>-{formatRupiah(order.discount)}</dd></div>
              )}
              <div className="flex justify-between"><dt className="text-slate-500">Ongkir {order.courier?.name} {order.courier?.service}</dt><dd>{formatRupiah(order.shipping_cost)}</dd></div>
              <div className="flex justify-between border-t border-slate-100 pt-3 text-base font-bold"><dt>Total</dt><dd>{formatRupiah(order.total)}</dd></div>
            </dl>
          </section>
        </div>

        <aside className="space-y-6">
          <section className="card space-y-3 p-5 text-sm">
            <h2 className="font-semibold">Pengiriman</h2>
            <p className="font-medium">{order.recipient_name} · {order.phone}</p>
            <p className="text-slate-500">{order.shipping_address}</p>
            {order.shipment?.tracking_number && (
              <p className="rounded-lg bg-slate-50 p-3">No. Resi: <b className="font-mono">{order.shipment.tracking_number}</b></p>
            )}
            {order.notes && <p className="rounded-lg bg-amber-50 p-3 text-amber-800">Catatan: {order.notes}</p>}
          </section>

          {(order.can?.cancel || order.can?.complete) && (
            <section className="card space-y-2 p-5">
              {order.can.complete && (
                <button onClick={() => runAction('complete', 'Konfirmasi pesanan sudah diterima?')} className="btn btn-primary w-full">Pesanan Diterima</button>
              )}
              {order.can.cancel && (
                <button onClick={() => runAction('cancel', 'Yakin ingin membatalkan pesanan ini?')} className="btn btn-danger w-full">Batalkan Pesanan</button>
              )}
            </section>
          )}

          <section className="card p-5">
            <h2 className="mb-4 font-semibold">Riwayat</h2>
            <ol className="space-y-4 border-l border-slate-200 pl-4">
              {order.histories.map((history, index) => (
                <li key={index} className="relative text-sm">
                  <span className="absolute top-1.5 -left-[21px] size-2 rounded-full bg-indigo-500 ring-4 ring-white" />
                  <p className="font-medium">{history.status_label}</p>
                  <p className="text-slate-500">{history.note}</p>
                  <p className="text-xs text-slate-400">{formatDate(history.created_at)}</p>
                </li>
              ))}
            </ol>
          </section>
        </aside>
      </div>
    </div>
  )
}

function PaymentSection({ order, onUpdated }) {
  const toast = useToast()
  const [form, setForm] = useState({ bank_name: '', account_name: '', proof: null })
  const [errors, setErrors] = useState({})
  const [uploading, setUploading] = useState(false)
  const payment = order.payment

  const handleSubmit = async (event) => {
    event.preventDefault()
    setUploading(true)
    setErrors({})

    // Upload file wajib memakai FormData (multipart/form-data)
    const body = new FormData()
    body.append('bank_name', form.bank_name)
    body.append('account_name', form.account_name)
    if (form.proof) body.append('proof', form.proof)

    try {
      const { data } = await api.post(`/orders/${order.id}/payment`, body)
      onUpdated(data.data)
      toast.success(data.message)
    } catch (error) {
      setErrors(validationErrors(error))
      toast.error(errorMessage(error))
    } finally {
      setUploading(false)
    }
  }

  return (
    <section className="card space-y-5 p-6">
      <div className="flex items-start gap-3 rounded-xl bg-amber-50 p-4 text-sm text-amber-800">
        <Clock className="mt-0.5 size-5 shrink-0" />
        <p>Selesaikan pembayaran sebelum <b>{formatDate(order.payment_deadline)}</b> atau pesanan akan dibatalkan otomatis.</p>
      </div>

      <div>
        <h2 className="mb-3 flex items-center gap-2 font-semibold"><Landmark className="size-5 text-indigo-600" /> Transfer ke rekening berikut</h2>
        <div className="grid gap-3 sm:grid-cols-2">
          {order.bank_accounts?.map((account) => (
            <div key={account.number} className="rounded-xl bg-slate-50 p-4 text-sm">
              <p className="font-semibold">{account.bank}</p>
              <p className="font-mono text-lg tracking-wider">{account.number}</p>
              <p className="text-slate-500">a.n. {account.name}</p>
            </div>
          ))}
        </div>
        <p className="mt-3 text-sm">Jumlah transfer: <b className="text-indigo-600">{formatRupiah(order.total)}</b></p>
      </div>

      {payment?.proof_url && (
        <div className={`rounded-xl p-4 text-sm ${payment.status === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-sky-50 text-sky-700'}`}>
          {payment.status === 'rejected'
            ? 'Bukti pembayaran ditolak admin. Silakan unggah ulang bukti yang benar.'
            : 'Bukti pembayaran sudah diunggah dan sedang diverifikasi admin.'}{' '}
          <a href={payment.proof_url} target="_blank" rel="noreferrer" className="font-semibold underline">Lihat bukti</a>
        </div>
      )}

      {order.can?.pay && (
        <form onSubmit={handleSubmit} className="grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2">
          <Input label="Bank Pengirim" placeholder="BCA" value={form.bank_name} onChange={(e) => setForm({ ...form, bank_name: e.target.value })} error={errors.bank_name} />
          <Input label="Nama Pemilik Rekening" value={form.account_name} onChange={(e) => setForm({ ...form, account_name: e.target.value })} error={errors.account_name} />
          <div className="sm:col-span-2">
            <label className="label">Bukti Transfer</label>
            <input type="file" accept="image/*" onChange={(e) => setForm({ ...form, proof: e.target.files[0] })}
              className="block w-full text-sm text-slate-500 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700" />
            {errors.proof && <p className="mt-1.5 text-xs text-rose-600">{errors.proof[0]}</p>}
          </div>
          <button disabled={uploading} className="btn btn-primary sm:col-span-2">
            <Upload className="size-4" /> {uploading ? 'Mengunggah...' : payment?.proof_url ? 'Unggah Ulang Bukti' : 'Kirim Bukti Pembayaran'}
          </button>
        </form>
      )}
    </section>
  )
}
```

> 📘 **Upload file dari React** wajib memakai objek `FormData`. Axios otomatis mengubah header menjadi `multipart/form-data` saat body berupa `FormData`.

📄 **`src/pages/Wishlist.jsx`**

```jsx
import { Heart, Trash2 } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link } from 'react-router'
import EmptyState from '../components/EmptyState'
import ProductCard from '../components/ProductCard'
import { PageLoader } from '../components/Spinner'
import { useToast } from '../context/ToastContext'
import api from '../lib/api'

export default function Wishlist() {
  const toast = useToast()
  const [products, setProducts] = useState(null)

  useEffect(() => {
    api.get('/wishlist').then(({ data }) => setProducts(data.data))
  }, [])

  const remove = async (product) => {
    const { data } = await api.post(`/wishlist/${product.id}`) // toggle -> hapus
    setProducts((list) => list.filter((item) => item.id !== product.id))
    toast.success(data.message)
  }

  if (!products) return <PageLoader />

  return (
    <div className="container-page py-8">
      <h1 className="mb-8 text-2xl font-bold tracking-tight sm:text-3xl">Wishlist Saya</h1>
      {products.length === 0 ? (
        <EmptyState icon={Heart} title="Wishlist masih kosong" description="Simpan produk favoritmu agar mudah ditemukan nanti." action={<Link to="/products" className="btn btn-primary">Jelajahi Produk</Link>} />
      ) : (
        <div className="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
          {products.map((product) => (
            <div key={product.id} className="space-y-2">
              <ProductCard product={product} />
              <button onClick={() => remove(product)} className="btn btn-danger w-full py-2">
                <Trash2 className="size-4" /> Hapus
              </button>
            </div>
          ))}
        </div>
      )}
    </div>
  )
}
```

### 28.4 Halaman akun

📄 **`src/pages/account/Profile.jsx`**

```jsx
import { Camera } from 'lucide-react'
import { useState } from 'react'
import { Link } from 'react-router'
import Input from '../../components/Input'
import { useAuth } from '../../context/AuthContext'
import { useToast } from '../../context/ToastContext'
import api from '../../lib/api'
import { errorMessage, validationErrors } from '../../lib/format'

export default function Profile() {
  const { user, setUser } = useAuth()
  const toast = useToast()

  const [form, setForm] = useState({
    name: user.name,
    phone: user.phone ?? '',
    gender: user.profile?.gender ?? '',
    birth_date: user.profile?.birth_date ?? '',
    bio: user.profile?.bio ?? '',
  })
  const [avatar, setAvatar] = useState(null)
  const [errors, setErrors] = useState({})
  const [saving, setSaving] = useState(false)

  const [passwords, setPasswords] = useState({ current_password: '', password: '', password_confirmation: '' })
  const [passwordErrors, setPasswordErrors] = useState({})

  const saveProfile = async (event) => {
    event.preventDefault()
    setSaving(true)
    setErrors({})

    const body = new FormData()
    Object.entries(form).forEach(([key, value]) => body.append(key, value ?? ''))
    if (avatar) body.append('avatar', avatar)

    try {
      const { data } = await api.post('/me', body)
      setUser(data.data)
      setAvatar(null)
      toast.success(data.message)
    } catch (error) {
      setErrors(validationErrors(error))
      toast.error(errorMessage(error))
    } finally {
      setSaving(false)
    }
  }

  const savePassword = async (event) => {
    event.preventDefault()
    setPasswordErrors({})
    try {
      const { data } = await api.put('/me/password', passwords)
      setPasswords({ current_password: '', password: '', password_confirmation: '' })
      toast.success(data.message)
    } catch (error) {
      setPasswordErrors(validationErrors(error))
    }
  }

  return (
    <div className="container-page max-w-5xl py-8">
      <div className="mb-8 flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">Profil Saya</h1>
        <Link to="/account/addresses" className="btn btn-secondary">Kelola Alamat</Link>
      </div>

      <div className="grid gap-6 lg:grid-cols-[1fr_340px]">
        <form onSubmit={saveProfile} className="card space-y-5 p-6">
          <div className="flex items-center gap-5">
            <label className="group relative cursor-pointer">
              <img src={avatar ? URL.createObjectURL(avatar) : user.avatar_url} alt="" className="size-20 rounded-full object-cover ring-4 ring-slate-100" />
              <span className="absolute inset-0 grid place-items-center rounded-full bg-slate-900/50 text-white opacity-0 transition group-hover:opacity-100">
                <Camera className="size-5" />
              </span>
              <input type="file" accept="image/*" className="hidden" onChange={(e) => setAvatar(e.target.files[0])} />
            </label>
            <div>
              <p className="font-semibold">{user.name}</p>
              <p className="text-sm text-slate-500">{user.email}</p>
              {errors.avatar && <p className="text-xs text-rose-600">{errors.avatar[0]}</p>}
            </div>
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <Input label="Nama Lengkap" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} error={errors.name} />
            <Input label="No. HP" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} error={errors.phone} />
            <Input label="Jenis Kelamin" as="select" value={form.gender} onChange={(e) => setForm({ ...form, gender: e.target.value })} error={errors.gender}>
              <option value="">- Pilih -</option>
              <option value="male">Laki-laki</option>
              <option value="female">Perempuan</option>
            </Input>
            <Input label="Tanggal Lahir" type="date" value={form.birth_date} onChange={(e) => setForm({ ...form, birth_date: e.target.value })} error={errors.birth_date} />
          </div>
          <Input label="Bio" as="textarea" rows={3} value={form.bio} onChange={(e) => setForm({ ...form, bio: e.target.value })} error={errors.bio} />

          <div className="flex justify-end">
            <button disabled={saving} className="btn btn-primary">{saving ? 'Menyimpan...' : 'Simpan Profil'}</button>
          </div>
        </form>

        <form onSubmit={savePassword} className="card h-fit space-y-4 p-6">
          <h2 className="font-semibold">Ubah Password</h2>
          <Input label="Password Saat Ini" type="password" value={passwords.current_password} onChange={(e) => setPasswords({ ...passwords, current_password: e.target.value })} error={passwordErrors.current_password} />
          <Input label="Password Baru" type="password" value={passwords.password} onChange={(e) => setPasswords({ ...passwords, password: e.target.value })} error={passwordErrors.password} />
          <Input label="Konfirmasi Password Baru" type="password" value={passwords.password_confirmation} onChange={(e) => setPasswords({ ...passwords, password_confirmation: e.target.value })} />
          <button className="btn btn-primary w-full">Ubah Password</button>
        </form>
      </div>
    </div>
  )
}
```

📄 **`src/pages/account/Addresses.jsx`**

```jsx
import { MapPin, Pencil, Plus, Trash2 } from 'lucide-react'
import { useEffect, useState } from 'react'
import AddressForm from '../../components/AddressForm'
import EmptyState from '../../components/EmptyState'
import { PageLoader } from '../../components/Spinner'
import { useToast } from '../../context/ToastContext'
import api from '../../lib/api'

export default function Addresses() {
  const toast = useToast()
  const [addresses, setAddresses] = useState(null)
  const [editing, setEditing] = useState(null) // null = tutup, 'new' = tambah, objek = edit

  const loadAddresses = () => api.get('/addresses').then(({ data }) => setAddresses(data.data))

  useEffect(() => {
    loadAddresses()
  }, [])

  const handleSaved = () => {
    setEditing(null)
    loadAddresses()
  }

  const remove = async (address) => {
    if (!window.confirm(`Hapus alamat "${address.label}"?`)) return
    const { data } = await api.delete(`/addresses/${address.id}`)
    toast.success(data.message)
    loadAddresses()
  }

  const makeDefault = async (address) => {
    await api.put(`/addresses/${address.id}`, { ...address, is_default: true })
    toast.success('Alamat utama diperbarui.')
    loadAddresses()
  }

  if (!addresses) return <PageLoader />

  return (
    <div className="container-page max-w-4xl py-8">
      <div className="mb-8 flex items-center justify-between">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">Alamat Saya</h1>
        {!editing && (
          <button onClick={() => setEditing('new')} className="btn btn-primary"><Plus className="size-4" /> Tambah Alamat</button>
        )}
      </div>

      {editing && (
        <div className="card mb-6 p-6">
          <h2 className="mb-5 font-semibold">{editing === 'new' ? 'Tambah Alamat Baru' : 'Edit Alamat'}</h2>
          <AddressForm address={editing === 'new' ? null : editing} onSaved={handleSaved} onCancel={() => setEditing(null)} />
        </div>
      )}

      {addresses.length === 0 && !editing ? (
        <EmptyState icon={MapPin} title="Belum ada alamat" description="Tambahkan alamat untuk mempercepat proses checkout." />
      ) : (
        <div className="grid gap-4">
          {addresses.map((address) => (
            <div key={address.id} className={`card p-5 ${address.is_default ? 'ring-2 ring-indigo-600' : ''}`}>
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="text-sm">
                  <p className="flex items-center gap-2 font-semibold">
                    {address.label}
                    {address.is_default && <span className="rounded-full bg-indigo-50 px-2 py-0.5 text-xs text-indigo-700">Utama</span>}
                  </p>
                  <p className="mt-1">{address.recipient_name} · {address.phone}</p>
                  <p className="mt-1 text-slate-500">{address.full_text}</p>
                </div>
                <div className="flex items-center gap-1">
                  {!address.is_default && (
                    <button onClick={() => makeDefault(address)} className="btn btn-secondary px-3 py-1.5 text-xs">Jadikan Utama</button>
                  )}
                  <button onClick={() => setEditing(address)} className="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-indigo-600"><Pencil className="size-4" /></button>
                  <button onClick={() => remove(address)} className="rounded-lg p-2 text-slate-400 hover:bg-rose-50 hover:text-rose-600"><Trash2 className="size-4" /></button>
                </div>
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  )
}
```

## Langkah 29: Routing & Entry Point

Ganti seluruh isi **`src/App.jsx`**:

📄 **`src/App.jsx`**

```jsx
import { Route, Routes } from 'react-router'
import Layout from './components/Layout.jsx'
import { GuestRoute, ProtectedRoute } from './components/RouteGuards.jsx'
import Addresses from './pages/account/Addresses.jsx'
import Profile from './pages/account/Profile.jsx'
import ForgotPassword from './pages/auth/ForgotPassword.jsx'
import Login from './pages/auth/Login.jsx'
import Register from './pages/auth/Register.jsx'
import ResetPassword from './pages/auth/ResetPassword.jsx'
import Cart from './pages/Cart.jsx'
import Checkout from './pages/Checkout.jsx'
import Home from './pages/Home.jsx'
import NotFound from './pages/NotFound.jsx'
import OrderDetail from './pages/OrderDetail.jsx'
import Orders from './pages/Orders.jsx'
import ProductDetail from './pages/ProductDetail.jsx'
import Products from './pages/Products.jsx'
import Wishlist from './pages/Wishlist.jsx'

export default function App() {
  return (
    <Routes>
      <Route element={<Layout />}>
        {/* Halaman publik */}
        <Route index element={<Home />} />
        <Route path="products" element={<Products />} />
        <Route path="products/:slug" element={<ProductDetail />} />

        {/* Hanya untuk tamu (belum login) */}
        <Route element={<GuestRoute />}>
          <Route path="login" element={<Login />} />
          <Route path="register" element={<Register />} />
          <Route path="forgot-password" element={<ForgotPassword />} />
          <Route path="reset-password" element={<ResetPassword />} />
        </Route>

        {/* Wajib login */}
        <Route element={<ProtectedRoute />}>
          <Route path="cart" element={<Cart />} />
          <Route path="checkout" element={<Checkout />} />
          <Route path="orders" element={<Orders />} />
          <Route path="orders/:id" element={<OrderDetail />} />
          <Route path="wishlist" element={<Wishlist />} />
          <Route path="account" element={<Profile />} />
          <Route path="account/addresses" element={<Addresses />} />
        </Route>

        <Route path="*" element={<NotFound />} />
      </Route>
    </Routes>
  )
}
```

Ganti seluruh isi **`src/main.jsx`**:

📄 **`src/main.jsx`**

```jsx
import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { BrowserRouter } from 'react-router'
import App from './App.jsx'
import { AuthProvider } from './context/AuthContext.jsx'
import { CartProvider } from './context/CartContext.jsx'
import { ToastProvider } from './context/ToastContext.jsx'
import './index.css'

createRoot(document.getElementById('root')).render(
  <StrictMode>
    <BrowserRouter>
      <ToastProvider>
        <AuthProvider>
          <CartProvider>
            <App />
          </CartProvider>
        </AuthProvider>
      </ToastProvider>
    </BrowserRouter>
  </StrictMode>,
)
```

> 📘 **Urutan Provider penting:** `CartProvider` memakai `useAuth()` dan `useToast()`, sehingga harus berada **di dalam** `AuthProvider` dan `ToastProvider`.

## Langkah 30: Menjalankan Aplikasi & Skenario Uji

### 30.1 Jalankan semuanya

| Terminal | Folder | Perintah | Alamat |
|---|---|---|---|
| 1 | `larashop` | `php artisan serve` | http://127.0.0.1:8100 |
| 2 | `larashop` | `npm run dev` | port 5184 (aset CSS/JS panel admin) |
| 3 | `larashop` | `php artisan queue:work` | (queue worker) |
| opsional | `larashop` | `php artisan schedule:work` | membersihkan token login yang kedaluwarsa setiap hari |
| 4 | `larashop-web` | `npm run dev` | http://localhost:5183 |

> 💡 Agar data contoh kembali seperti awal: `php artisan demo:refresh`. Semua data toko dihapus, kecuali akun admin, staff, dan customer contoh.

### 30.2 Skenario uji end-to-end

Lakukan berurutan dan centang setiap langkah yang berhasil:

| No | Aplikasi | Skenario | Hasil yang diharapkan | ✔ |
|---:|---|---|---|:---:|
| 1 | React | Buka beranda | Banner bergeser otomatis, kategori & produk tampil | ☐ |
| 2 | React | Katalog → filter kategori **Buku**, urutkan **Harga Terendah** | URL berubah `?category=buku&sort=price_asc`, produk terfilter | ☐ |
| 3 | React | Buka detail produk (belum login) → **Tambah ke Keranjang** | Diarahkan ke halaman Login | ☐ |
| 4 | React | Login `customer@larashop.test` / `password` | Kembali ke halaman produk tadi | ☐ |
| 5 | React | Tambah 2 qty ke keranjang, klik ❤️ wishlist | Toast muncul, badge keranjang = 2 | ☐ |
| 6 | React | Checkout: pilih alamat & kurir, kupon `HEMAT10` | Diskon muncul di ringkasan | ☐ |
| 7 | React | Klik **Buat Pesanan** | Halaman detail pesanan + info rekening + batas waktu bayar | ☐ |
| 8 | Laravel | Lihat terminal queue & inbox Mailtrap | Job `SendOrderInvoice` DONE, email **Invoice Pesanan** masuk ke Mailtrap | ☐ |
| 9 | React | Upload bukti transfer | Pesan "sedang diverifikasi admin" | ☐ |
| 10 | Admin | Login admin → Pesanan → detail → **Verifikasi Pembayaran** | Status menjadi **Sudah Dibayar** | ☐ |
| 11 | Admin | Ubah status **Diproses** → **Dikirim** (isi resi) | Riwayat status bertambah, email **Update Pesanan** masuk ke Mailtrap | ☐ |
| 12 | React | Refresh detail pesanan → **Pesanan Diterima** | Status **Selesai** | ☐ |
| 13 | React | Buka produk yang dibeli | Form ulasan muncul → kirim ulasan bintang 5 | ☐ |
| 14 | Admin | Menu Ulasan | Ulasan baru tampil, bisa disembunyikan | ☐ |
| 15 | React | Daftar akun baru → klik tombol verifikasi di email Mailtrap | Kembali ke aplikasi React, banner kuning "Email belum diverifikasi" hilang | ☐ |
| 16 | React | Lupa password → klik tombol di email Mailtrap → reset | Bisa login dengan password baru | ☐ |
| 17 | React | Checkout lalu **Batalkan Pesanan** | Status Dibatalkan, stok produk kembali | ☐ |
| 18 | Admin | Login staff → coba hapus produk / buka `/admin/users` | Tombol hapus tidak ada, `/admin/users` = 403 | ☐ |
| 19 | Laravel | `ORDER_PAYMENT_DEADLINE_MINUTES=2` → checkout tanpa bayar → tunggu 2 menit | Pesanan dibatalkan otomatis oleh Job | ☐ |

### 30.3 Build untuk produksi (opsional)

```bash
# Panel admin (di folder larashop)
npm run build

# Aplikasi React (di folder larashop-web) → hasil di folder dist/
npm run build
npm run preview
```

---

## 🛠️ Troubleshooting

| Masalah | Penyebab & Solusi |
|---|---|
| `Vite manifest not found` | `npm run dev` di folder `larashop` belum dijalankan (atau jalankan `npm run build`) |
| Gambar upload tidak muncul (404) | Jalankan `php artisan storage:link`. Pastikan `APP_URL` di `.env` **sama persis** dengan alamat server (`http://127.0.0.1:8100`) |
| Error CORS di console browser | Pastikan `VITE_API_URL=/api/v1` dan `LARASHOP_API_TARGET` di `larashop-web/.env` benar, jalankan `php artisan config:clear`, restart `npm run dev` React setelah mengubah `.env` |
| `401 Unauthenticated` | Header `Authorization: Bearer {token}` tidak terkirim atau token sudah dihapus (logout). Login ulang |
| `403` saat akses API | Ditolak Policy (misal bukan pemilik pesanan) atau akun nonaktif |
| `419 Page Expired` (Blade) | Form tidak memiliki `@csrf`, atau session kedaluwarsa. Refresh halaman |
| `Target class [role] does not exist` | Alias middleware belum didaftarkan di `bootstrap/app.php` |
| `Call to undefined function rupiah()` | `"files": ["app/helpers.php"]` belum ada di `composer.json`, lalu jalankan `composer dump-autoload` |
| Seeder error kolom `slug` | Trait `WithoutModelEvents` di `DatabaseSeeder` belum dihapus |
| Error *foreign key* saat migrate | Urutan file migration salah. Cek urutan timestamp sesuai Langkah 5 |
| `SQLSTATE[HY000] [1045]` / `[2002]` | Username/password/port database di `.env` salah, atau MySQL belum dijalankan |
| Email tidak masuk ke Mailtrap | Cek `MAIL_*` di `.env` lalu `php artisan config:clear`. Email verifikasi dan email pesanan (invoice & status) dikirim lewat queue, jadi pastikan `php artisan queue:work` berjalan. Cek job gagal dengan `php artisan queue:failed` |
| `535 5.7.0 Invalid credentials` / `Connection to "sandbox.smtp.mailtrap.io:2525" has been closed unexpectedly` | Username/password Mailtrap salah. Salin ulang dari *Integration → SMTP*, lalu `php artisan config:clear` (dan restart `queue:work`) |
| `Connection could not be established` / *timed out* | Port 2525 diblokir jaringan (misal Wi-Fi kampus/kantor). Ganti `MAIL_PORT=587`, atau coba jaringan lain |
| Error seperti `550 5.7.0 Too many emails per second` | Batas kirim paket gratis Mailtrap. Tunggu sebentar; job email pesanan akan dicoba ulang otomatis (`#[Tries]` + `#[Backoff]`) |
| Tombol/link di email tidak bisa dibuka | Link mengarah ke `APP_URL` (Laravel) & `FRONTEND_URL` (React). Pastikan kedua server sedang berjalan di komputer yang sama |
| Job tidak diproses | `QUEUE_CONNECTION=database`, worker berjalan, lalu restart worker setelah mengubah kode |
| Perubahan `.env` Laravel tidak berpengaruh | Jalankan `php artisan config:clear` lalu restart `php artisan serve` |
| Halaman React putih kosong | Buka DevTools → Console untuk melihat error. Pastikan nama import & path file sesuai (huruf besar/kecil berpengaruh) |
| Pesan validasi masih bahasa Inggris | Jalankan Langkah 4.3 (`laravel-lang`) dan pastikan `APP_LOCALE=id` |

---

## 🚀 Tugas Pengembangan (Bonus)

Setelah proyek inti selesai, pilih **minimal 2** fitur berikut untuk dikembangkan sendiri:

1. **Laporan penjualan**: halaman laporan dengan filter rentang tanggal + export ke CSV/Excel.
2. **Notifikasi database**: simpan notifikasi ke tabel `notifications` (`php artisan make:notifications-table`), tampilkan ikon lonceng di panel admin saat ada pesanan baru.
3. **Varian produk**: tabel `product_variants` (ukuran/warna) dengan stok masing-masing.
4. **Soft delete produk**: gunakan trait `SoftDeletes` + halaman "Tong Sampah" untuk *restore*.
5. **Ongkir otomatis**: integrasi API RajaOngkir / Biteship berdasarkan kota tujuan dan berat produk.
6. **Payment gateway**: integrasi Midtrans/Xendit (mode sandbox) sebagai pengganti transfer manual.
7. **Automated testing**: tulis *feature test* dengan PHPUnit/Pest untuk alur checkout & otorisasi Policy.
8. **Rate limiter kustom**: batasi `POST /checkout` maksimal 5x per menit per user dengan `RateLimiter::for()`.
9. **Dark mode** pada aplikasi React menggunakan *variant* `dark:` Tailwind.
10. **Deploy**: backend ke VPS/hosting, frontend ke Vercel/Netlify (sesuaikan `APP_URL`, `FRONTEND_URL`, dan `VITE_API_URL`).

---

## 📊 Kriteria Penilaian

| Aspek | Indikator | Bobot |
|---|---|---:|
| Database & Model | Migration 23 tabel benar, relasi One-to-One / One-to-Many / Many-to-Many berfungsi, seeder & factory berjalan | 15% |
| CRUD & Upload | Semua modul admin dapat tambah/ubah/hapus, validasi tampil, upload & hapus file bekerja | 15% |
| Autentikasi | Register, login, logout, verifikasi email, lupa & reset password (web & API) | 15% |
| Otorisasi | Middleware `role`/`active`, Gate, dan Policy membatasi akses sesuai tabel hak akses | 10% |
| Queue Job | Email invoice & status via queue, pembatalan otomatis bekerja | 10% |
| RESTful API | Endpoint sesuai dokumentasi, memakai API Resource, status code tepat | 15% |
| Frontend React | Semua halaman berfungsi, state login & keranjang benar, upload bukti bayar | 15% |
| UI/UX & Kerapian Kode | Tampilan rapi & responsif, kode terstruktur, penamaan konsisten | 5% |

### 📦 Cara Pengumpulan

1. Upload kedua folder (`larashop` & `larashop-web`) ke **satu repository GitHub** (jangan ikutkan `vendor/`, `node_modules/`, dan `.env`).
2. Sertakan **screenshot** halaman utama (dashboard admin, katalog, checkout, detail pesanan).
3. Rekam **video demo** maksimal 5 menit yang menjalankan skenario uji di Langkah 30.2.

---

<p align="center">Selamat mengerjakan! 🚀 Happy coding with <b>Laravel 13</b> & <b>React</b>.</p>

