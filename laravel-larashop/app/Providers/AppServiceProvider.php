<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\PaymentAttempt;
use App\Models\ReviewPhoto;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ShopNotification;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void {}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->defineGates();
        $this->customizeAuthEmails();

        // Angka di menu dan lonceng, tampil di semua halaman panel.
        View::composer('components.layouts.admin', fn ($view) => $view->with([
            'waitingPayments' => Order::paymentState('review')->count() + PaymentAttempt::needsAttention()->count(),
            'waitingReturns' => OrderReturn::needsAction()->count(),
            'waitingPhotos' => ReviewPhoto::waiting()->count(),
            'unreadNotifications' => auth()->user()->unreadNotifications()->where('type', ShopNotification::PANEL)->count(),
        ]));
    }

    protected function defineGates(): void
    {
        Gate::define('access-admin', fn (User $user) => $user->hasRole(Role::ADMIN, Role::STAFF));

        Gate::define('manage-marketing', fn (User $user) => $user->isAdmin());

        Gate::define('export-reports', fn (User $user) => $user->isAdmin());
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
