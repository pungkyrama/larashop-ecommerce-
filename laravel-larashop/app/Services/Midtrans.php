<?php

namespace App\Services;

use App\Enums\PaymentAttemptStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentAttempt;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Penghubung ke Midtrans (Snap). Hanya kelas ini yang tahu bentuk data Midtrans, dan tidak pernah mengubah database.
 *
 * Panggil di luar transaksi database, supaya baris pesanan tidak terkunci selama menunggu jaringan.
 *
 * @see https://docs.midtrans.com/reference/backend-integration
 */
class Midtrans
{
    /** Batas masa berlaku halaman pembayaran dari Midtrans, dalam menit. */
    public const MIN_MINUTES = 5;

    public const MAX_MINUTES = 7 * 24 * 60;

    /**
     * Tanpa kunci, pembayaran online tidak ditawarkan dan toko hanya memakai transfer bank.
     */
    public function isEnabled(): bool
    {
        return filled(config('services.midtrans.server_key'));
    }

    /**
     * Buat halaman pembayaran dan kembalikan alamatnya. Data diri pembeli tidak dikirim, karena Midtrans tidak mewajibkannya.
     *
     * @throws ConnectionException|RequestException
     */
    public function createPage(PaymentAttempt $attempt, Order $order): string
    {
        $minutes = (int) floor(now()->diffInMinutes($attempt->expires_at));
        $lasts = ['duration' => max(self::MIN_MINUTES, $minutes), 'unit' => 'minutes'];

        return $this->http()->post(config('services.midtrans.snap_url').'/transactions', [
            'transaction_details' => ['order_id' => $attempt->reference, 'gross_amount' => $attempt->amount],
            'item_details' => $this->lines($order),
            'enabled_payments' => config('services.midtrans.methods'),
            'credit_card' => ['secure' => true],
            // Tanpa start_time, Midtrans menghitung dari saat metode dipilih, jadi bisa melewati tenggat pesanan.
            'expiry' => ['start_time' => now()->format('Y-m-d H:i:s O'), ...$lasts],
            'page_expiry' => $lasts,
            'callbacks' => ['finish' => config('shop.frontend_url')."/orders/{$order->id}"],
        ])->throw()->json('redirect_url');
    }

    /**
     * Keadaan terakhir menurut Midtrans, atau null jika pembeli belum memilih metode pembayaran.
     *
     * @return array{status:PaymentAttemptStatus, gateway_status:string, reversed:bool, amount:float, currency:string, transaction_id:string|null, method:string}|null
     *
     * @throws ConnectionException|RequestException
     */
    public function status(PaymentAttempt $attempt): ?array
    {
        $response = $this->http()->get($this->transactionUrl($attempt, 'status'));

        if ($this->isUnknown($response)) {
            return null;
        }

        $data = $response->throw()->json();
        $status = Str::lower($data['transaction_status'] ?? '');

        return [
            'status' => $this->outcome($status, Str::lower($data['fraud_status'] ?? 'accept')),
            'gateway_status' => $status,
            'reversed' => in_array($status, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback', 'deny'], true),
            'amount' => (float) ($data['gross_amount'] ?? 0),
            'currency' => $data['currency'] ?? 'IDR',
            'transaction_id' => $data['transaction_id'] ?? null,
            'method' => $this->methodLabel($data),
        ];
    }

    /**
     * Batalkan tagihan yang belum dibayar. Midtrans menolak dengan kode 412 jika baru saja dibayar, jadi tanyakan status sesudahnya.
     *
     * @throws ConnectionException|RequestException
     */
    public function cancel(PaymentAttempt $attempt): void
    {
        $response = $this->http()->post($this->transactionUrl($attempt, 'cancel'));

        if ($response->json('status_code') !== '412' && ! $this->isUnknown($response)) {
            $response->throw();
        }
    }

    /**
     * Pastikan notifikasi benar-benar dari Midtrans.
     *
     * @param  array<string, mixed>  $payload
     */
    public function isAuthentic(array $payload): bool
    {
        $parts = array_map(fn (string $key) => $payload[$key] ?? null, ['order_id', 'status_code', 'gross_amount', 'signature_key']);

        if (! $this->isEnabled() || array_filter($parts, is_string(...)) !== $parts) {
            return false;
        }

        [$reference, $statusCode, $amount, $signature] = $parts;

        return hash_equals(hash('sha512', $reference.$statusCode.$amount.config('services.midtrans.server_key')), $signature);
    }

    private function http(): PendingRequest
    {
        return Http::withBasicAuth((string) config('services.midtrans.server_key'), '')->acceptJson()->asJson()->connectTimeout(5)->timeout(15);
    }

    /**
     * Memakai nomor referensi, bukan transaction_id, karena pembeli bisa berganti metode di halaman yang sama.
     */
    private function transactionUrl(PaymentAttempt $attempt, string $action): string
    {
        return config('services.midtrans.api_url').'/'.rawurlencode($attempt->reference)."/{$action}";
    }

    /**
     * Midtrans menaruh kode 404 di status HTTP atau hanya di isi jawabannya.
     */
    private function isUnknown(Response $response): bool
    {
        return $response->notFound() || $response->json('status_code') === '404';
    }

    private function outcome(string $status, string $fraud): PaymentAttemptStatus
    {
        return match (true) {
            in_array($status, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true) => PaymentAttemptStatus::Paid,
            in_array($status, ['settlement', 'capture'], true) && $fraud === 'accept' => PaymentAttemptStatus::Paid,
            in_array($status, ['deny', 'cancel', 'expire', 'failure'], true), $fraud === 'deny' => PaymentAttemptStatus::Closed,
            default => PaymentAttemptStatus::Pending,
        };
    }

    /**
     * Jumlah semua baris harus tepat sama dengan total pesanan, jadi ongkir dan diskon ikut menjadi baris.
     *
     * @return list<array{id:string, name:string, price:int, quantity:int}>
     */
    private function lines(Order $order): array
    {
        $lines = $order->items->map(fn (OrderItem $item) => [
            'id' => "item-{$item->id}",
            'name' => Str::limit($item->product_name, 47),
            'price' => $item->price,
            'quantity' => $item->quantity,
        ]);

        foreach (['Ongkos kirim' => $order->shipping_cost, 'Diskon' => -$order->discount] as $name => $amount) {
            if ($amount !== 0) {
                $lines->push(['id' => Str::slug($name), 'name' => $name, 'price' => $amount, 'quantity' => 1]);
            }
        }

        return $lines->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function methodLabel(array $data): string
    {
        $bank = $data['va_numbers'][0]['bank'] ?? $data['bank'] ?? (isset($data['permata_va_number']) ? 'permata' : '');

        return trim(match ($data['payment_type'] ?? '') {
            'bank_transfer' => 'Virtual Account '.($bank === 'permata' ? 'Permata' : Str::upper($bank)),
            'echannel' => 'Mandiri Bill Payment',
            'credit_card' => 'Kartu',
            'qris' => 'QRIS',
            'gopay' => 'GoPay',
            'shopeepay' => 'ShopeePay',
            'cstore' => Str::title($data['store'] ?? 'Gerai ritel'),
            default => 'Pembayaran online',
        });
    }
}
