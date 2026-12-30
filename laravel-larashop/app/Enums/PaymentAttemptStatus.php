<?php

namespace App\Enums;

enum PaymentAttemptStatus: string
{
    /** Halaman pembayaran sudah dibuat, pembeli belum memilih metode. */
    case Open = 'open';

    /** Metode sudah dipilih, uangnya belum masuk. */
    case Pending = 'pending';

    case Paid = 'paid';

    /** Kedaluwarsa, dibatalkan, atau gagal. */
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Belum memilih metode',
            self::Pending => 'Menunggu dibayar',
            self::Paid => 'Sudah dibayar',
            self::Closed => 'Tidak dibayar',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'slate',
            self::Pending => 'blue',
            self::Paid => 'green',
            self::Closed => 'slate',
        };
    }
}
