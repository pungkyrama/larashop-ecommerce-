<?php

namespace App\Enums;

enum ReturnStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Received = 'received';
    case Refunded = 'refunded';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Menunggu Ditinjau',
            self::Approved => 'Disetujui',
            self::Received => 'Barang Diterima',
            self::Refunded => 'Dana Dikembalikan',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Requested => 'yellow',
            self::Approved, self::Received => 'blue',
            self::Refunded => 'green',
            self::Rejected => 'red',
            self::Cancelled => 'slate',
        };
    }

    /**
     * Apa yang terjadi berikutnya, untuk pembeli.
     */
    public function customerNote(): string
    {
        return match ($this) {
            self::Requested => 'Toko sedang meninjau pengajuan Anda.',
            self::Approved => 'Kirim barangnya ke toko. Dana dikembalikan setelah barang diterima dan diperiksa.',
            self::Received => 'Barang sudah kami terima. Dana akan ditransfer ke rekening Anda.',
            self::Refunded => 'Dana sudah ditransfer ke rekening Anda.',
            self::Rejected => 'Pengajuan ini tidak dapat kami terima.',
            self::Cancelled => 'Anda membatalkan pengajuan ini.',
        };
    }
}
