<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// Halaman toko. Server web meneruskan alamat toko ke sini, misalnya /products/abc menjadi /toko/products/abc.
// Tanpa sesi dan cookie, karena isinya sama untuk semua pengunjung.
Route::prefix('toko')->name('storefront.')->withoutMiddleware('web')->group(function () {
    Route::get('sitemap.xml', [StorefrontController::class, 'sitemap'])->name('sitemap');
    Route::get('robots.txt', [StorefrontController::class, 'robots'])->name('robots');
    Route::get('share/{slug}.jpg', [StorefrontController::class, 'share'])->middleware('throttle:60,1,share')->name('share');
    Route::get('{path?}', [StorefrontController::class, 'page'])->where('path', '.*')->name('page');
});

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store']);

    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:5,1');

    Route::get('forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:5,1')->name('password.email');

    Route::get('reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [ResetPasswordController::class, 'store'])->name('password.store');
});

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

Route::middleware(['auth', 'verified', 'active', 'role:admin,staff', 'demo'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::redirect('/', '/admin/dashboard')->name('home');
        Route::get('dashboard', Admin\DashboardController::class)->name('dashboard');
        Route::get('dashboard/products.csv', [Admin\DashboardController::class, 'exportProducts'])->name('dashboard.products.export');
        Route::get('search', Admin\SearchController::class)->name('search');

        Route::get('notifications', [Admin\NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/read', [Admin\NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::get('notifications/{notification}', [Admin\NotificationController::class, 'open'])->whereUuid('notification')->name('notifications.open');

        Route::get('profile', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [Admin\ProfileController::class, 'password'])->name('profile.password');

        Route::resource('products', Admin\ProductController::class)->except('show');
        Route::get('products/{product}/variants', [Admin\ProductVariantController::class, 'index'])->name('products.variants.index');
        Route::post('products/{product}/variants', [Admin\ProductVariantController::class, 'store'])->name('products.variants.store');
        Route::put('products/{product}/variants', [Admin\ProductVariantController::class, 'update'])->name('products.variants.update');
        Route::delete('products/{product}/variants/{variant}', [Admin\ProductVariantController::class, 'destroy'])->scopeBindings()->name('products.variants.destroy');
        Route::get('inventory', [Admin\InventoryController::class, 'index'])->name('inventory.index');
        Route::get('inventory/{product}', [Admin\InventoryController::class, 'show'])->name('inventory.show');
        Route::post('inventory/{product}', [Admin\InventoryController::class, 'store'])->name('inventory.store');
        Route::resource('categories', Admin\CategoryController::class)->except('show');
        Route::patch('categories/{category}/move', [Admin\CategoryController::class, 'move'])->middleware('can:manage-marketing')->name('categories.move');
        Route::resource('brands', Admin\BrandController::class)->except('show');
        Route::resource('tags', Admin\TagController::class)->except('show');
        Route::resource('couriers', Admin\CourierController::class)->except('show');

        Route::get('payments', Admin\PaymentController::class)->name('payments.index');
        Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/export.csv', [Admin\OrderController::class, 'export'])->name('orders.export');
        Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
        Route::get('orders/{order}/payment/proof', [Admin\OrderController::class, 'paymentProof'])->name('orders.payment.proof');
        Route::post('orders/{order}/payment/verify', [Admin\OrderController::class, 'verifyPayment'])->name('orders.payment.verify');
        Route::post('orders/{order}/payment/reject', [Admin\OrderController::class, 'rejectPayment'])->name('orders.payment.reject');
        Route::post('orders/{order}/payment/check', [Admin\PaymentAttemptController::class, 'check'])->name('orders.payment.check');
        Route::post('payment-attempts/{attempt}/resolve', [Admin\PaymentAttemptController::class, 'resolve'])->name('payment-attempts.resolve');

        Route::get('returns', [Admin\OrderReturnController::class, 'index'])->name('returns.index');
        Route::get('returns/{return}/photos/{index}', [Admin\OrderReturnController::class, 'photo'])->whereNumber('index')->name('returns.photo');
        Route::post('returns/{return}/approve', [Admin\OrderReturnController::class, 'approve'])->name('returns.approve');
        Route::post('returns/{return}/reject', [Admin\OrderReturnController::class, 'reject'])->name('returns.reject');
        Route::post('returns/{return}/receive', [Admin\OrderReturnController::class, 'receive'])->name('returns.receive');
        Route::post('returns/{return}/refund', [Admin\OrderReturnController::class, 'refund'])->name('returns.refund');

        Route::get('reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');
        Route::patch('reviews/{review}/toggle', [Admin\ReviewController::class, 'toggle'])->name('reviews.toggle');
        Route::delete('reviews/{review}', [Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');
        Route::get('review-photos/{photo}', [Admin\ReviewPhotoController::class, 'show'])->name('review-photos.show');
        Route::patch('review-photos/{photo}/approve', [Admin\ReviewPhotoController::class, 'approve'])->name('review-photos.approve');
        Route::delete('review-photos/{photo}', [Admin\ReviewPhotoController::class, 'destroy'])->name('review-photos.destroy');

        Route::middleware('can:manage-marketing')->group(function () {
            Route::resource('coupons', Admin\CouponController::class)->except('show');
            Route::resource('banners', Admin\BannerController::class)->except('show');
            Route::get('footer', [Admin\StoreSettingController::class, 'editFooter'])->name('footer.edit');
            Route::put('footer', [Admin\StoreSettingController::class, 'updateFooter'])->name('footer.update');
        });

        Route::resource('users', Admin\UserController::class)->except('show');
    });
