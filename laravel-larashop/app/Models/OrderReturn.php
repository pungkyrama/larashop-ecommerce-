<?php

namespace App\Models;

use App\Enums\ReturnReason;
use App\Enums\ReturnStatus;
use App\Models\Scopes\SampleDataOnly;
use Database\Factories\OrderReturnFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pengajuan retur. Statusnya hanya diubah lewat ReturnService.
 */
#[Fillable([
    'order_id', 'number', 'status', 'reason', 'description', 'photos', 'bank_name', 'account_number', 'account_name',
    'refund_amount', 'shipping_refund', 'staff_note', 'reviewed_by', 'reviewed_at', 'received_by', 'received_at',
    'refunded_by', 'refunded_at', 'refund_reference',
])]
#[ScopedBy(SampleDataOnly::class)]
class OrderReturn extends Model
{
    /** @use HasFactory<OrderReturnFactory> */
    use HasFactory;

    /**
     * Foto dari pembeli disimpan di disk privat, sama seperti bukti transfer.
     */
    public const PHOTO_DISK = 'local';

    protected $attributes = ['status' => 'requested'];

    protected function casts(): array
    {
        return [
            'status' => ReturnStatus::class,
            'reason' => ReturnReason::class,
            'photos' => 'array',
            'account_number' => 'encrypted',
            'refund_amount' => 'integer',
            'shipping_refund' => 'integer',
            'reviewed_at' => 'datetime',
            'received_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderReturnItem::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function refunder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }

    /**
     * Menunggu petugas: perlu ditinjau, atau barangnya sudah diterima dan dananya belum dikembalikan.
     */
    #[Scope]
    protected function needsAction(Builder $query): void
    {
        $query->whereIn('status', [ReturnStatus::Requested, ReturnStatus::Received]);
    }

    public static function generateNumber(): string
    {
        return 'RTR-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
    }

    /**
     * Barang di retur yang ditolak atau dibatalkan boleh diajukan lagi.
     */
    public function isActive(): bool
    {
        return ! in_array($this->status, [ReturnStatus::Rejected, ReturnStatus::Cancelled], true);
    }

    /**
     * Pemanggil wajib memeriksa hak akses lebih dulu.
     */
    public function photoResponse(int $index): StreamedResponse
    {
        $path = $this->photos[$index] ?? null;

        abort_unless($path && Storage::disk(self::PHOTO_DISK)->exists($path), 404);

        return Storage::disk(self::PHOTO_DISK)->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
