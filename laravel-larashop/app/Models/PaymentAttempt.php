<?php

namespace App\Models;

use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentIssue;
use App\Models\Scopes\SampleDataOnly;
use Database\Factories\PaymentAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu halaman pembayaran di Midtrans. Hanya OrderService yang boleh mengubah hasilnya.
 */
#[Fillable([
    'order_id', 'reference', 'amount', 'redirect_url', 'status', 'gateway_status', 'transaction_id', 'method',
    'issue', 'resolution', 'resolved_by', 'resolved_at', 'expires_at', 'paid_at', 'checked_at',
])]
#[ScopedBy(SampleDataOnly::class)]
class PaymentAttempt extends Model
{
    /** @use HasFactory<PaymentAttemptFactory> */
    use HasFactory;

    protected $attributes = ['status' => 'open'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'status' => PaymentAttemptStatus::class,
            'issue' => PaymentIssue::class,
            'resolved_at' => 'datetime',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'checked_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * Masih mungkin dibayar.
     */
    #[Scope]
    protected function unfinished(Builder $query): void
    {
        $query->whereIn('status', [PaymentAttemptStatus::Open, PaymentAttemptStatus::Pending]);
    }

    #[Scope]
    protected function needsAttention(Builder $query): void
    {
        $query->whereNotNull('issue')->whereNull('resolved_at');
    }

    public function isUnfinished(): bool
    {
        return in_array($this->status, [PaymentAttemptStatus::Open, PaymentAttemptStatus::Pending], true);
    }

    public function hasOpenIssue(): bool
    {
        return $this->issue !== null && $this->resolved_at === null;
    }
}
