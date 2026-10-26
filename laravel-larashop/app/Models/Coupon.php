<?php

namespace App\Models;

use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'description', 'type', 'value', 'min_purchase',
    'max_discount', 'usage_limit', 'starts_at', 'expires_at', 'is_active',
])]
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'min_purchase' => 'integer',
            'max_discount' => 'integer',
            'usage_limit' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('order_id')->withTimestamps();
    }

    /**
     * Cek apakah kupon boleh dipakai. Return pesan error, atau null jika valid.
     */
    public function validateFor(User $user, int $subtotal): ?string
    {
        return match (true) {
            ! $this->is_active => 'Kupon tidak aktif.',
            $this->starts_at?->isFuture() === true => 'Kupon belum bisa digunakan.',
            $this->expires_at?->isPast() === true => 'Kupon sudah kedaluwarsa.',
            $this->usage_limit !== null && $this->users()->count() >= $this->usage_limit => 'Kuota kupon sudah habis.',
            $this->users()->whereKey($user->id)->exists() => 'Anda sudah pernah memakai kupon ini.',
            $subtotal < $this->min_purchase => 'Minimal belanja '.rupiah($this->min_purchase).' untuk memakai kupon ini.',
            default => null,
        };
    }

    public function calculateDiscount(int $subtotal): int
    {
        if ($this->type === 'percent') {
            $discount = intdiv($subtotal * $this->value, 100);

            return $this->max_discount ? min($discount, $this->max_discount) : $discount;
        }

        return min($this->value, $subtotal);
    }
}
