<?php

use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('register', [V1\AuthController::class, 'register'])->middleware('throttle:6,1,register');
    Route::post('login', [V1\AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::get('demo-login', [V1\AuthController::class, 'demoLogin']);
    Route::post('forgot-password', [V1\AuthController::class, 'forgotPassword'])->middleware('throttle:6,1');
    Route::post('reset-password', [V1\AuthController::class, 'resetPassword'])->middleware('throttle:6,1,reset-password');

    Route::get('banners', [V1\CatalogController::class, 'banners']);
    Route::get('categories', [V1\CatalogController::class, 'categories']);
    Route::get('brands', [V1\CatalogController::class, 'brands']);
    Route::get('tags', [V1\CatalogController::class, 'tags']);
    Route::get('couriers', [V1\CatalogController::class, 'couriers']);
    Route::get('provinces', [V1\CatalogController::class, 'provinces']);
    Route::get('footer', [V1\CatalogController::class, 'footer']);

    Route::get('products', [V1\ProductController::class, 'index']);
    Route::get('products/{product:slug}', [V1\ProductController::class, 'show']);
    Route::get('products/{product:slug}/reviews', [V1\ReviewController::class, 'index']);

    Route::post('cart/preview', [V1\CartController::class, 'preview'])->middleware('throttle:120,1,cart-preview');

    Route::post('payments/midtrans/notification', V1\MidtransNotificationController::class);

    Route::post('client-errors', V1\ClientErrorController::class)->middleware('throttle:20,1,client-errors');

    Route::middleware(['auth:sanctum', 'active', 'demo'])->group(function () {
        Route::post('logout', [V1\AuthController::class, 'logout']);
        Route::post('email/verification-notification', [V1\AuthController::class, 'resendVerification'])
            ->middleware('throttle:6,1');

        Route::get('me', [V1\ProfileController::class, 'show']);
        Route::post('me', [V1\ProfileController::class, 'update']);
        Route::put('me/password', [V1\ProfileController::class, 'password']);

        Route::apiResource('addresses', V1\AddressController::class);

        Route::get('cart', [V1\CartController::class, 'index']);
        Route::post('cart/merge', [V1\CartController::class, 'merge'])->middleware('throttle:30,1,cart-merge');
        Route::post('cart/items', [V1\CartController::class, 'store']);
        Route::patch('cart/items/{item}', [V1\CartController::class, 'update']);
        Route::delete('cart/items/{item}', [V1\CartController::class, 'destroy']);

        Route::get('wishlist', [V1\WishlistController::class, 'index']);
        Route::post('wishlist/{product}', [V1\WishlistController::class, 'toggle']);

        Route::get('shipping/quotes', [V1\CheckoutController::class, 'shippingQuotes']);
        Route::post('coupons/check', [V1\CheckoutController::class, 'checkCoupon'])->middleware('throttle:10,1,coupon');
        Route::post('checkout', [V1\CheckoutController::class, 'store'])->middleware('throttle:10,1,checkout');

        Route::get('orders', [V1\OrderController::class, 'index']);
        Route::get('orders/{order}', [V1\OrderController::class, 'show']);
        Route::post('orders/{order}/payment', [V1\OrderController::class, 'pay'])->middleware('throttle:10,1,payment');
        Route::post('orders/{order}/payment/online', [V1\OrderController::class, 'payOnline'])->middleware('throttle:10,1,online-payment');
        Route::post('orders/{order}/payment/online/check', [V1\OrderController::class, 'checkOnlinePayment'])->middleware('throttle:30,1,online-payment-check');
        Route::get('orders/{order}/payment/proof', [V1\OrderController::class, 'paymentProof']);
        Route::post('orders/{order}/cancel', [V1\OrderController::class, 'cancel']);
        Route::post('orders/{order}/complete', [V1\OrderController::class, 'complete']);
        Route::post('orders/{order}/returns', [V1\OrderController::class, 'requestReturn'])->middleware('throttle:10,1,returns');
        Route::post('returns/{return}/cancel', [V1\OrderController::class, 'cancelReturn']);
        Route::post('orders/{order}/reorder', [V1\CartController::class, 'reorder'])->middleware('throttle:20,1,reorder');

        Route::post('products/{product:slug}/reviews', [V1\ReviewController::class, 'store'])->middleware('throttle:10,1,reviews');

        Route::get('notifications', [V1\NotificationController::class, 'index']);
        Route::post('notifications/read', [V1\NotificationController::class, 'readAll']);
        Route::post('notifications/{notification}/read', [V1\NotificationController::class, 'read'])->whereUuid('notification');
    });
});
