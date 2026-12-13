<div align="center">
  <h1>🛒 Larashop E-Commerce Platform</h1>
  <p><strong>Full-Stack Online Store Built with Laravel 13 REST API &amp; React 19 + Tailwind CSS 4</strong></p>

  <p>
    <img src="https://img.shields.io/badge/Backend-Laravel%2013-FF2D20?style=flat-square&logo=laravel" alt="Laravel 13" />
    <img src="https://img.shields.io/badge/Frontend-React%2019-61DAFB?style=flat-square&logo=react" alt="React 19" />
    <img src="https://img.shields.io/badge/Styles-Tailwind%20CSS%204-38B2AC?style=flat-square&logo=tailwind-css" alt="Tailwind CSS 4" />
    <img src="https://img.shields.io/badge/Bundler-Vite%208-646CFF?style=flat-square&logo=vite" alt="Vite 8" />
    <img src="https://img.shields.io/badge/Auth-Laravel%20Sanctum-4F46E5?style=flat-square&logo=laravel" alt="Sanctum" />
  </p>
</div>

---

## ✨ Key Features

- **Authentication & Account Security:** Registration, login with rate limiting (`throttle`), password reset flow, email verification resend, and profile/password management via **Laravel Sanctum**.
- **Catalog & Discovery:** Product listing & slug detail pages, banners, categories, brands, tags, couriers, and customer product reviews.
- **Shopping Cart & Wishlist:** Persistent cart items (`GET/POST/PATCH/DELETE`), wishlist toggling, and user shipping address CRUD (`apiResource`).
- **Checkout & Order Lifecycle:** Coupon validation (`POST /api/v1/coupons/check`), checkout processing, payment initiation, cancellation, and order completion tracking.

---

## 🏗️ Monorepo Structure

```text
larashop-ecommerce-/
├── laravel-larashop/    # Laravel 13 REST API (v1 endpoints, Sanctum auth, Eloquent models)
└── react-larashop/      # React 19 + React Router 8 + Axios + Tailwind CSS 4 SPA
```

---

## 🚀 Local Setup

### 1. Backend (`laravel-larashop`)
```bash
cd laravel-larashop
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

### 2. Frontend (`react-larashop`)
```bash
cd react-larashop
npm install
npm run dev
```
