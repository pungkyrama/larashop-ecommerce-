<?php

namespace App\Services;

use App\Enums\PaymentAttemptStatus;
use App\Jobs\CheckOnlinePayment;
use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pembayaran online: membuka halaman bayar, menanyakan hasilnya ke Midtrans, dan menutupnya.
 *
 * Pesanan hanya dianggap lunas dari jawaban server Midtrans, tidak pernah dari halaman yang dibuka pembeli.
 * Midtrans tidak bisa mengirim notifikasi ke localhost, jadi status juga ditanyakan saat pembeli membuka pesanannya
 * dan saat tenggat habis.
 */
class OnlinePaymentService
{
    public function __construct(protected Midtrans $midtrans, protected OrderService $orders) {}

    /**
     * Alamat halaman pembayaran. Halaman yang masih berlaku dipakai lagi, supaya klik ganda tidak membuat dua tagihan.
     */
    public function open(Order $order): string
    {
        try {
            return Cache::lock("online-payment:{$order->id}", 40)->block(20, function () use ($order) {
                // Percobaan sebelumnya mungkin sudah dibayar tanpa sempat tercatat.
                $this->sync($order);
                $this->ensurePayable($order->refresh());

                return $this->reusablePage($order) ?? $this->createPage($order);
            });
        } catch (HttpClientException|LockTimeoutException $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'payment' => 'Halaman pembayaran belum bisa dibuka. Coba lagi sebentar lagi, atau pakai transfer bank.',
            ]);
        }
    }

    /**
     * Tanyakan hasil semua percobaan yang masih mungkin dibayar.
     *
     * @throws HttpClientException
     */
    public function sync(Order $order): void
    {
        $order->paymentAttempts()->unfinished()->get()->each($this->syncAttempt(...));
    }

    /**
     * @throws HttpClientException
     */
    public function syncAttempt(PaymentAttempt $attempt): void
    {
        $this->orders->recordOnlinePayment($attempt, $this->midtrans->status($attempt));
    }

    /**
     * Tutup semua tagihan yang belum dibayar, sebelum pesanan dibatalkan atau sesudah lunas dengan cara lain.
     *
     * Return false jika Midtrans tidak bisa dihubungi. Halaman yang metodenya belum dipilih tidak bisa ditutup dari sini,
     * jadi CheckOnlinePayment memeriksanya sekali lagi setelah masa berlakunya habis.
     */
    public function close(Order $order): bool
    {
        try {
            $this->sync($order);

            foreach ($order->paymentAttempts()->unfinished()->get() as $attempt) {
                if ($attempt->status === PaymentAttemptStatus::Pending) {
                    $this->midtrans->cancel($attempt);
                    $this->syncAttempt($attempt);
                }
            }
        } catch (HttpClientException $exception) {
            report($exception);

            return false;
        }

        $order->paymentAttempts()->where('status', PaymentAttemptStatus::Open)->update(['status' => PaymentAttemptStatus::Closed]);

        return true;
    }

    private function ensurePayable(Order $order): void
    {
        $message = match (true) {
            ! $order->isPending() => "Pesanan ini sudah berstatus {$order->status->label()}.",
            (bool) $order->payment?->isWaitingForReview() => 'Bukti transfer Anda sedang diperiksa, jadi tidak perlu membayar lagi.',
            $order->paymentAttempts()->needsAttention()->exists() => 'Pembayaran Anda sudah masuk dan sedang diperiksa toko, jadi tidak perlu membayar lagi.',
            now()->diffInMinutes($order->paymentDeadline()) < Midtrans::MIN_MINUTES => 'Waktu pembayaran pesanan ini hampir habis, jadi halaman pembayaran tidak bisa dibuka lagi.',
            default => null,
        };

        if ($message) {
            throw ValidationException::withMessages(['payment' => $message]);
        }
    }

    private function reusablePage(Order $order): ?string
    {
        return $order->paymentAttempts()->unfinished()
            ->whereNotNull('redirect_url')
            ->where('expires_at', '>', now()->addMinute())
            ->latest('id')
            ->value('redirect_url');
    }

    /**
     * @throws HttpClientException
     */
    private function createPage(Order $order): string
    {
        // Referensi tidak boleh dipakai dua kali di Midtrans, termasuk setelah database dipulihkan dari cadangan.
        $attempt = $order->paymentAttempts()->create([
            'reference' => $order->invoice_number.'-'.Str::lower(Str::random(6)),
            'amount' => $order->total,
            'expires_at' => $order->paymentDeadline()->min(now()->addMinutes(Midtrans::MAX_MINUTES)),
        ]);

        try {
            $attempt->update(['redirect_url' => $this->midtrans->createPage($attempt, $order->load('items'))]);
        } catch (HttpClientException $exception) {
            $attempt->update(['status' => PaymentAttemptStatus::Closed]);

            throw $exception;
        }

        CheckOnlinePayment::dispatch($attempt)->delay($attempt->expires_at->addMinutes(5));

        return $attempt->redirect_url;
    }
}
