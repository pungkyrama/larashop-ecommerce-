<?php

namespace App\Enums;

/**
 * Pembayaran online yang perlu ditangani petugas. Pesanannya tidak diubah otomatis.
 */
enum PaymentIssue: string
{
    case Late = 'late';
    case AlreadyPaid = 'already_paid';
    case WrongAmount = 'wrong_amount';
    case ProofUploaded = 'proof_uploaded';
    case Reversed = 'reversed';

    public function label(): string
    {
        return match ($this) {
            self::Late => 'Uang masuk setelah pesanan dibatalkan',
            self::AlreadyPaid => 'Pesanan dibayar dua kali',
            self::WrongAmount => 'Jumlah yang dibayar berbeda',
            self::ProofUploaded => 'Ada bukti transfer juga',
            self::Reversed => 'Pembayaran ditarik kembali',
        };
    }

    public function instruction(): string
    {
        return match ($this) {
            self::Late => 'Kembalikan dananya. Stok sudah dilepas, jadi pesanan tidak dihidupkan lagi.',
            self::AlreadyPaid => 'Kembalikan salah satu pembayaran.',
            self::WrongAmount => 'Pesanan belum dianggap lunas. Cocokkan jumlahnya di dasbor Midtrans, lalu hubungi pembeli.',
            self::ProofUploaded => 'Pesanan sudah lunas lewat pembayaran online. Periksa mutasi rekening, dan kembalikan dananya jika transfer itu juga masuk.',
            self::Reversed => 'Midtrans mencatat dana ini dikembalikan atau ditarik. Periksa dasbor Midtrans sebelum mengirim barang.',
        };
    }

    /**
     * Penjelasan untuk pembeli, atau null jika hanya urusan petugas.
     */
    public function customerNotice(): ?string
    {
        return match ($this) {
            self::Late => 'Pembayaran Anda masuk setelah pesanan ini dibatalkan. Toko akan memeriksa dan mengembalikan dananya.',
            self::AlreadyPaid => 'Pesanan ini terbayar dua kali. Toko akan memeriksa dan mengembalikan salah satunya.',
            self::WrongAmount => 'Pembayaran Anda sudah masuk, tetapi jumlahnya berbeda dari total pesanan. Toko akan memeriksanya.',
            self::ProofUploaded, self::Reversed => null,
        };
    }
}
