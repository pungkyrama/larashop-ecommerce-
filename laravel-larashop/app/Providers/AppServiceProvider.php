<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\PaymentAttempt;
use App\Models\ReviewPhoto;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ShopNotification;
use App\Services\DemoLogin;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mime\Address;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(DemoLogin::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->defineGates();
        $this->customizeAuthEmails();
        $this->skipSampleRecipients();

        // Angka di menu dan lonceng, tampil di semua halaman panel.
        View::composer('components.layouts.admin', fn ($view) => $view->with([
            'waitingPayments' => Order::paymentState('review')->count() + PaymentAttempt::needsAttention()->count(),
            'waitingReturns' => OrderReturn::needsAction()->count(),
            'waitingPhotos' => ReviewPhoto::waiting()->count(),
            'isSharedDemo' => app(DemoLogin::class)->isShared(auth()->user()),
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
     * Di toko yang membuka akun demo, jangan mengirim email ke alamat contoh. Surat yang selalu gagal sampai merusak
     * nama baik pengirim, sehingga email untuk pembeli sungguhan ikut masuk spam.
     */
    protected function skipSampleRecipients(): void
    {
        Event::listen(function (MessageSending $event): ?bool {
            $isSample = collect($event->message->getTo())->every(fn (Address $to) => DemoLogin::isSample($to->getAddress()));

            return $isSample && app(DemoLogin::class)->isPublic() ? false : null;
        });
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
