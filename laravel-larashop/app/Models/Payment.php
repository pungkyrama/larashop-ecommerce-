<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Fillable([
    'order_id', 'method', 'bank_name', 'account_name', 'amount',
    'proof', 'proof_uploaded_at', 'status', 'rejection_reason', 'verified_by', 'verified_at',
])]
class Payment extends Model
{
    /**
     * Bukti transfer memuat data rekening, jadi disimpan di disk privat dan tidak punya URL publik.
     */
    public const PROOF_DISK = 'local';

    protected function casts(): array
    {
        return ['amount' => 'integer', 'verified_at' => 'datetime', 'proof_uploaded_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isWaitingForReview(): bool
    {
        return filled($this->proof) && $this->status === 'pending';
    }

    /**
     * Penanda bukti yang sedang dilihat petugas, tanpa membocorkan lokasi berkasnya.
     */
    protected function proofVersion(): Attribute
    {
        return Attribute::get(fn () => $this->proof ? hash('sha256', $this->proof) : null);
    }

    /**
     * Siapa yang memastikan uangnya masuk. Pembayaran online dipastikan Midtrans, bukan petugas.
     */
    protected function verifierName(): Attribute
    {
        return Attribute::get(fn () => match (true) {
            $this->method === 'midtrans' => 'Otomatis oleh Midtrans',
            default => $this->verifier?->name ?? 'Petugas dihapus',
        });
    }

    /**
     * Pemanggil wajib memeriksa hak akses pesanan lebih dulu.
     */
    public function proofResponse(): StreamedResponse
    {
        abort_unless($this->proof && Storage::disk(self::PROOF_DISK)->exists($this->proof), 404);

        return Storage::disk(self::PROOF_DISK)->response($this->proof, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
