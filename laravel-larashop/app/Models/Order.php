<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Scopes\SampleDataOnly;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

#[Fillable([
    'invoice_number', 'checkout_id', 'user_id', 'courier_id', 'courier_name', 'coupon_id', 'recipient_name', 'phone',
    'shipping_address', 'subtotal', 'discount', 'shipping_cost', 'shipping_estimate', 'total', 'status', 'notes', 'paid_at', 'payment_due_at',
])]
#[ScopedBy(SampleDataOnly::class)]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'integer',
            'discount' => 'integer',
            'shipping_cost' => 'integer',
            'total' => 'integer',
            'paid_at' => 'datetime',
            'payment_due_at' => 'datetime',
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

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function paymentAttempts(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class);
    }

    public function latestPaymentAttempt(): HasOne
    {
        return $this->hasOne(PaymentAttempt::class)->latestOfMany();
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class)->chaperone('order')->latest('id');
    }

    /* ======================== SCOPE ======================== */

    /**
     * Pesanan yang uangnya sudah diterima dan tidak dibatalkan. Ini dasar angka pendapatan di panel.
     */
    #[Scope]
    protected function sold(Builder $query): void
    {
        $query->whereNotNull('orders.paid_at')->where('orders.status', '!=', OrderStatus::Cancelled);
    }

    /**
     * Keadaan pembayaran di antrean petugas: review, unpaid, rejected, verified. Setiap pesanan berjalan masuk tepat satu.
     * "attention" adalah daftar tambahan untuk pembayaran online yang bermasalah, apa pun status pesanannya.
     */
    #[Scope]
    protected function paymentState(Builder $query, string $state): void
    {
        if ($state === 'attention') {
            $query->whereHas('paymentAttempts', fn (Builder $attempt) => $attempt->needsAttention());

            return;
        }

        if ($state === 'verified') {
            $query->whereRelation('payment', 'status', 'verified');

            return;
        }

        $query->where('orders.status', OrderStatus::Pending)->whereHas('payment', fn (Builder $payment) => match ($state) {
            'review' => $payment->where('status', 'pending')->whereNotNull('proof'),
            'unpaid' => $payment->where('status', 'pending')->whereNull('proof'),
            'rejected' => $payment->where('status', 'rejected'),
        });
    }

    /**
     * Rentang tanggal toko. Hari terakhir ikut dihitung penuh.
     */
    #[Scope]
    protected function betweenDates(Builder $query, ?Carbon $from, ?Carbon $to, string $column = 'created_at'): void
    {
        $query
            ->when($from, fn (Builder $query) => $query->where("orders.{$column}", '>=', $from->copy()->startOfDay()))
            ->when($to, fn (Builder $query) => $query->where("orders.{$column}", '<', $to->copy()->addDay()->startOfDay()));
    }

    /* ======================== HELPER ======================== */

    public static function generateInvoiceNumber(): string
    {
        return 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
    }

    /**
     * Berat kirim dalam gram, atau null untuk pesanan lama yang berat barangnya belum disalin.
     */
    public function shippingWeight(): ?int
    {
        return $this->items->contains(fn (OrderItem $item) => $item->weight === null)
            ? null
            : $this->items->sum(fn (OrderItem $item) => $item->weight * $item->quantity);
    }

    public function isPending(): bool
    {
        return $this->status === OrderStatus::Pending;
    }

    /**
     * Batas waktu pembayaran. Pesanan yang dibuat sebelum kolom payment_due_at ada memakai created_at.
     */
    public function paymentDeadline(): Carbon
    {
        return $this->payment_due_at
            ?? $this->created_at->copy()->addMinutes(config('shop.payment_deadline_minutes'));
    }

    /**
     * Melewati tenggat tanpa bukti, atau buktinya ditolak dan tidak diunggah ulang.
     */
    public function isOverdue(): bool
    {
        return $this->isPending() && ! $this->payment?->isWaitingForReview() && now()->gte($this->paymentDeadline());
    }

    /**
     * Dihitung sejak pesanan selesai. Pesanan yang belum selesai belum punya batas waktu retur.
     */
    public function returnDeadline(): ?Carbon
    {
        return $this->status === OrderStatus::Completed
            ? $this->shipment?->delivered_at?->copy()->addDays(config('shop.return_days'))
            : null;
    }

    public function acceptsReturn(): bool
    {
        return (bool) $this->returnDeadline()?->isFuture();
    }

    public function hasShippingRefund(): bool
    {
        return $this->returns->contains(fn (OrderReturn $return) => $return->isActive() && $return->shipping_refund > 0);
    }
}
