<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentIssue;
use App\Enums\StockReason;
use App\Jobs\CancelUnpaidOrder;
use App\Jobs\SendOrderInvoice;
use App\Jobs\SendOrderStatusUpdate;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Semua logika bisnis pesanan dikumpulkan di sini supaya bisa dipakai ulang
 * oleh Controller Admin (Blade), Controller API (React), dan Queue Job.
 */
class OrderService
{
    /**
     * Dua transaksi bisa saling menunggu kunci, misalnya checkout dan pembatalan oleh pembeli yang sama. MySQL membatalkan
     * salah satunya, lalu transaksi itu diulang dari awal.
     */
    public const ATTEMPTS = 3;

    public function __construct(protected StockService $stock, protected ShippingService $shipping, protected ShopNotifier $notifier) {}

    /**
     * Ubah isi keranjang menjadi pesanan. Jika "direct" diisi, hanya barang itu yang dipesan dan keranjang tidak disentuh.
     *
     * checkout_id dibuat oleh browser. Pengiriman ulang dengan ID yang sama mengembalikan pesanan yang sudah jadi.
     * total adalah jumlah yang dilihat pembeli. Jika harga, berat, atau ongkir berubah sejak itu, pesanan tidak dibuat.
     *
     * @param  array{address_id:int, courier_id:int, coupon_code?:string|null, notes?:string|null, checkout_id?:string|null, total?:int|null, direct?:array{product_id:int, variant_id?:int|null, quantity:int}|null}  $data
     */
    public function checkout(User $user, array $data): Order
    {
        $address = $user->addresses()->findOrFail($data['address_id']);

        $order = DB::transaction(function () use ($user, $address, $data) {
            // Kunci akun, keranjang, dan kupon sebelum membaca isinya, supaya checkout kedua melihat hasil yang pertama.
            User::whereKey($user->id)->lockForUpdate()->first();

            if (filled($data['checkout_id'] ?? null) && $existing = $user->orders()->where('checkout_id', $data['checkout_id'])->first()) {
                return $existing;
            }

            $direct = $data['direct'] ?? null;
            $cart = $direct ? null : $user->cart()->lockForUpdate()->first();

            if (filled($data['coupon_code'] ?? null)) {
                Coupon::where('code', strtoupper($data['coupon_code']))->lockForUpdate()->first();
            }

            $items = $direct
                ? collect([new CartItem($direct)])
                : $cart?->items()->orderBy('product_id')->orderBy('id')->get();

            if (! $items || $items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Keranjang belanja masih kosong.']);
            }

            // Subtotal, item, dan pengurangan stok memakai baris terkunci yang sama. Produk selalu dikunci sebelum variannya.
            $products = Product::whereKey($items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $variants = ProductVariant::whereKey($items->pluck('variant_id')->filter())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $lines = [];

            foreach ($items as $item) {
                $product = $products->get($item->product_id);
                $variant = $variants->get($item->variant_id);
                $issue = $item->setRelation('product', $product)->setRelation('variant', $variant)->issue();

                if ($issue) {
                    throw ValidationException::withMessages(['cart' => match ($issue['code']) {
                        'missing', 'inactive' => 'Ada produk yang sudah tidak dijual.',
                        'stock' => "Stok produk {$item->name()} tidak mencukupi.",
                        default => "{$product->name}: {$issue['message']}",
                    }]);
                }

                $lines[] = [
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'sku' => ($variant ?? $product)->sku,
                    'variant_options' => $variant?->options,
                    'price' => $item->unitPrice(),
                    'weight' => $item->unitWeight(),
                    'quantity' => $item->quantity,
                    'subtotal' => $item->unitPrice() * $item->quantity,
                ];
            }

            $subtotal = array_sum(array_column($lines, 'subtotal'));

            [$coupon, $discount] = $this->resolveCoupon($user, $data['coupon_code'] ?? null, $subtotal);

            $grams = array_sum(array_map(fn (array $line) => $line['weight'] * $line['quantity'], $lines));
            $shipping = $this->shipping->quote($address, $grams, (int) $data['courier_id']);
            $total = $subtotal - $discount + $shipping['cost'];

            if (isset($data['total']) && (int) $data['total'] !== $total) {
                throw ValidationException::withMessages([
                    'total' => 'Total berubah dari '.rupiah((int) $data['total']).' menjadi '.rupiah($total).'. Periksa lagi rinciannya, lalu buat pesanan.',
                ]);
            }

            $order = $user->orders()->create([
                'invoice_number' => Order::generateInvoiceNumber(),
                'checkout_id' => $data['checkout_id'] ?? null,
                'courier_id' => $shipping['courier_id'],
                'courier_name' => $shipping['name'],
                'coupon_id' => $coupon?->id,
                'recipient_name' => $address->recipient_name,
                'phone' => $address->phone,
                'shipping_address' => $address->full_text,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping_cost' => $shipping['cost'],
                'shipping_estimate' => $shipping['estimate'],
                'total' => $total,
                'status' => OrderStatus::Pending,
                'notes' => $data['notes'] ?? null,
                'payment_due_at' => $this->newPaymentDeadline(),
            ]);

            $order->items()->createMany($lines);

            foreach ($lines as $line) {
                $this->stock->move($products->get($line['product_id']), -$line['quantity'], StockReason::Sale, $user, $order, variant: $variants->get($line['variant_id']));
            }

            $order->payment()->create(['amount' => $order->total]);
            $order->shipment()->create();
            $order->histories()->create([
                'status' => OrderStatus::Pending,
                'user_id' => $user->id,
                'note' => 'Pesanan dibuat',
            ]);

            $coupon?->users()->attach($user->id, ['order_id' => $order->id]);

            $this->notifier->orderPlaced($order);

            // Hanya baris yang dipesan. Barang yang baru ditambahkan dari tab lain tetap ada.
            $cart?->items()->whereKey($items->modelKeys())->delete();

            return $order;
        }, self::ATTEMPTS);

        if (! $order->wasRecentlyCreated) {
            return $order;
        }

        SendOrderInvoice::dispatch($order);

        CancelUnpaidOrder::dispatch($order)->delay($order->payment_due_at);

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
     * Status "paid" hanya bisa dicapai lewat verifyPayment() dan recordOnlinePayment().
     */
    public function changeStatus(Order $order, OrderStatus $status, ?User $by = null, ?string $note = null, ?string $trackingNumber = null): Order
    {
        DB::transaction(function () use ($order, $status, $by, $note, $trackingNumber) {
            $locked = $this->lockOrder($order);

            if (! $locked->status->canTransitionTo($status)) {
                throw ValidationException::withMessages([
                    'status' => "Status tidak bisa diubah dari {$locked->status->label()} ke {$status->label()}.",
                ]);
            }

            $this->applyStatus($locked, $status, $by, $note, $trackingNumber);
        }, self::ATTEMPTS);

        return $this->refreshAndNotify($order);
    }

    /**
     * Pembeli hanya boleh membatalkan selama pesanan belum dibayar, termasuk saat petugas memverifikasi di waktu yang sama.
     */
    public function cancelByCustomer(Order $order, User $customer): Order
    {
        DB::transaction(function () use ($order, $customer) {
            $locked = $this->lockOrder($order);

            if (! $locked->isPending()) {
                throw ValidationException::withMessages([
                    'status' => "Pesanan tidak bisa dibatalkan karena sudah berstatus {$locked->status->label()}.",
                ]);
            }

            $note = $locked->payment?->proof
                ? 'Dibatalkan oleh pembeli. Bukti transfer pernah diunggah, periksa apakah dana sudah masuk.'
                : 'Dibatalkan oleh pembeli';

            $this->applyStatus($locked, OrderStatus::Cancelled, $customer, $note);
        }, self::ATTEMPTS);

        return $this->refreshAndNotify($order);
    }

    /**
     * Batalkan pesanan yang melewati tenggat, lihat Order::isOverdue(). Return false jika pesanan sudah tidak memenuhi syarat.
     */
    public function cancelIfUnpaid(Order $order): bool
    {
        $cancelled = DB::transaction(function () use ($order) {
            $locked = $this->lockOrder($order);

            if (! $locked->isOverdue()) {
                return false;
            }

            $this->applyStatus($locked, OrderStatus::Cancelled, null, 'Dibatalkan otomatis: melewati batas waktu pembayaran');

            return true;
        }, self::ATTEMPTS);

        if ($cancelled) {
            $this->refreshAndNotify($order);
        }

        return $cancelled;
    }

    /**
     * Simpan bukti transfer. Berkas lama baru dihapus setelah data yang baru tersimpan.
     *
     * @param  array{bank_name:string, account_name:string}  $data
     */
    public function submitProof(Order $order, User $by, UploadedFile $file, array $data): Order
    {
        $disk = Storage::disk(Payment::PROOF_DISK);
        $path = $file->store('payments', Payment::PROOF_DISK);

        try {
            $oldPath = DB::transaction(function () use ($order, $by, $data, $path) {
                $locked = $this->lockOrder($order);

                if (! $locked->isPending()) {
                    throw ValidationException::withMessages([
                        'proof' => "Pesanan ini sudah berstatus {$locked->status->label()}.",
                    ]);
                }

                $oldPath = $locked->payment->proof;

                $locked->payment->update([
                    'bank_name' => $data['bank_name'],
                    'account_name' => $data['account_name'],
                    'proof' => $path,
                    'proof_uploaded_at' => now(),
                    'status' => 'pending',
                    'rejection_reason' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                ]);

                $locked->histories()->create([
                    'status' => $locked->status,
                    'user_id' => $by->id,
                    'note' => 'Bukti pembayaran diunggah, menunggu verifikasi admin',
                ]);

                $this->notifier->proofSubmitted($locked);

                return $oldPath;
            });
        } catch (Throwable $exception) {
            $disk->delete($path);

            throw $exception;
        }

        if ($oldPath) {
            $disk->delete($oldPath);
        }

        return $order->refresh();
    }

    public function verifyPayment(Order $order, User $by, ?string $proofVersion = null): void
    {
        DB::transaction(function () use ($order, $by, $proofVersion) {
            $locked = $this->lockOrder($order);
            $this->ensureReviewable($locked, $proofVersion);

            $locked->payment->update([
                'status' => 'verified',
                'verified_by' => $by->id,
                'verified_at' => now(),
            ]);

            $locked->paid_at = now();
            $this->applyStatus($locked, OrderStatus::Paid, $by, 'Pembayaran diverifikasi');
        });

        $this->refreshAndNotify($order);
    }

    /**
     * Catat jawaban Midtrans untuk satu percobaan bayar. Aman dipanggil berulang dan dari beberapa proses sekaligus.
     *
     * Pesanan menjadi lunas hanya jika masih menunggu pembayaran dan jumlahnya tepat. Uang yang masuk di luar itu ditandai
     * untuk petugas, dan pesanannya tidak diubah.
     *
     * @param  array{status:PaymentAttemptStatus, gateway_status:string, reversed:bool, amount:float, currency:string, transaction_id:string|null, method:string}|null  $result  null = pembeli belum memilih metode
     */
    public function recordOnlinePayment(PaymentAttempt $attempt, ?array $result): void
    {
        $order = $attempt->order;

        $isPaidNow = DB::transaction(function () use ($order, $attempt, $result) {
            $locked = $this->lockOrder($order);
            $attempt = PaymentAttempt::lockForUpdate()->findOrFail($attempt->id);
            $wasPaid = $attempt->status === PaymentAttemptStatus::Paid;
            $attempt->checked_at = now();

            if ($result === null) {
                if ($attempt->isUnfinished() && $attempt->expires_at->isPast()) {
                    $attempt->status = PaymentAttemptStatus::Closed;
                }

                $attempt->save();

                return false;
            }

            if ($wasPaid) {
                // Jawaban lama yang terlambat, misalnya "pending", tidak mengubah pembayaran yang sudah diterima.
                if ($result['reversed']) {
                    $attempt->gateway_status = $result['gateway_status'];

                    // Dana lain yang sudah ditandai, atau yang pesanannya batal, memang seharusnya dikembalikan.
                    if (in_array($attempt->issue, [null, PaymentIssue::ProofUploaded], true) && $locked->status !== OrderStatus::Cancelled) {
                        $attempt->fill(['issue' => PaymentIssue::Reversed, 'resolution' => null, 'resolved_by' => null, 'resolved_at' => null]);
                        $this->notifier->onlinePaymentIssue($attempt);
                    }
                }

                $attempt->save();

                return false;
            }

            $attempt->fill(Arr::only($result, ['status', 'gateway_status', 'transaction_id', 'method']));

            if ($attempt->status !== PaymentAttemptStatus::Paid) {
                $attempt->save();

                return false;
            }

            $attempt->paid_at = now();
            $attempt->issue = match (true) {
                $result['reversed'] => PaymentIssue::Reversed,
                $result['currency'] !== 'IDR', $result['amount'] !== (float) $attempt->amount => PaymentIssue::WrongAmount,
                $locked->status === OrderStatus::Cancelled => PaymentIssue::Late,
                ! $locked->isPending() => PaymentIssue::AlreadyPaid,
                $locked->payment->isWaitingForReview() => PaymentIssue::ProofUploaded,
                default => null,
            };
            $attempt->save();

            if ($attempt->issue) {
                $this->notifier->onlinePaymentIssue($attempt);
            }

            if ($attempt->issue && $attempt->issue !== PaymentIssue::ProofUploaded) {
                return false;
            }

            $locked->payment->update([
                'method' => 'midtrans',
                'status' => 'verified',
                'rejection_reason' => null,
                'verified_by' => null,
                'verified_at' => now(),
            ]);

            $locked->paid_at = now();
            $this->applyStatus($locked, OrderStatus::Paid, null, "Pembayaran online diterima lewat {$attempt->method}");

            if (! $attempt->issue) {
                $this->notifier->paidOnline($locked);
            }

            return true;
        }, self::ATTEMPTS);

        if ($isPaidNow) {
            $this->refreshAndNotify($order);
        }
    }

    /**
     * Tolak bukti dan beri pelanggan tenggat baru untuk mengunggah ulang.
     */
    public function rejectPayment(Order $order, User $by, string $reason, ?string $proofVersion = null): void
    {
        DB::transaction(function () use ($order, $by, $reason, $proofVersion) {
            $locked = $this->lockOrder($order);
            $this->ensureReviewable($locked, $proofVersion);

            $locked->payment->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'verified_by' => $by->id,
                'verified_at' => now(),
            ]);

            $locked->update(['payment_due_at' => $this->newPaymentDeadline()]);

            $locked->histories()->create([
                'status' => $locked->status,
                'user_id' => $by->id,
                'note' => "Bukti pembayaran ditolak: {$reason}",
            ]);

            $this->notifier->proofRejected($locked, $reason, $by);
        });

        $this->refreshAndNotify($order);

        CancelUnpaidOrder::dispatch($order)->delay($order->payment_due_at);
    }

    /**
     * Baca ulang pesanan dengan kunci baris. Hanya berlaku di dalam transaksi.
     */
    protected function lockOrder(Order $order): Order
    {
        return Order::lockForUpdate()->findOrFail($order->id);
    }

    protected function ensureReviewable(Order $order, ?string $proofVersion): void
    {
        if (! $order->isPending() || ! $order->payment?->isWaitingForReview()) {
            throw ValidationException::withMessages(['payment' => 'Pembayaran ini tidak sedang menunggu pemeriksaan.']);
        }

        if ($proofVersion !== null && $proofVersion !== $order->payment->proof_version) {
            throw ValidationException::withMessages([
                'payment' => 'Pelanggan baru saja mengganti bukti transfer. Periksa bukti yang terbaru.',
            ]);
        }
    }

    protected function applyStatus(Order $order, OrderStatus $status, ?User $by, ?string $note, ?string $trackingNumber = null): void
    {
        $order->update(['status' => $status]);

        match ($status) {
            OrderStatus::Cancelled => $this->restoreStockAndCoupon($order, $by),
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

        $this->notifier->statusChanged($order, $by);
    }

    protected function refreshAndNotify(Order $order): Order
    {
        SendOrderStatusUpdate::dispatch($order->refresh());

        return $order;
    }

    protected function newPaymentDeadline(): Carbon
    {
        return now()->addMinutes(config('shop.payment_deadline_minutes'));
    }

    protected function restoreStockAndCoupon(Order $order, ?User $by): void
    {
        // Urutan product_id sama dengan checkout, supaya dua transaksi tidak saling menunggu.
        foreach ($order->items()->whereNotNull('product_id')->orderBy('product_id')->get() as $item) {
            $product = Product::lockForUpdate()->find($item->product_id);

            if ($product) {
                $this->stock->restore($product, $item, $order, $by);
            }
        }

        $order->user->usedCoupons()->wherePivot('order_id', $order->id)->detach();
    }
}
