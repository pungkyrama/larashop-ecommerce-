<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'order_id', 'method', 'bank_name', 'account_name', 'amount',
    'proof', 'status', 'verified_by', 'verified_at',
])]
class Payment extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'integer', 'verified_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    protected function proofUrl(): Attribute
    {
        return Attribute::get(fn () => $this->proof ? Storage::disk('public')->url($this->proof) : null);
    }
}
