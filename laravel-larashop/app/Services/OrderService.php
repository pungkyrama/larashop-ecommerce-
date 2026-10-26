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

        $order = DB::transaction(function () use ($user, $cart, $address, $courier, $data) {
            $subtotal = 0;

            foreach ($cart->items as $item) {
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

            $coupon?->users()->attach($user->id, ['order_id' => $order->id]);

            $cart->items()->delete();

            return $order;
        });

        SendOrderInvoice::dispatch($order);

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

        $order->user->usedCoupons()->wherePivot('order_id', $order->id)->detach();
    }
}
