<?php

namespace App\Enums;

enum ReturnReason: string
{
    case Damaged = 'damaged';
    case WrongItem = 'wrong_item';
    case Incomplete = 'incomplete';
    case NotAsDescribed = 'not_as_described';
    case ChangedMind = 'changed_mind';

    public function label(): string
    {
        return match ($this) {
            self::Damaged => 'Barang rusak atau cacat',
            self::WrongItem => 'Barang yang dikirim salah',
            self::Incomplete => 'Barang tidak lengkap',
            self::NotAsDescribed => 'Berbeda dari keterangan',
            self::ChangedMind => 'Tidak cocok atau berubah pikiran',
        };
    }

    /**
     * Jika toko yang salah, ongkos kirim ikut dikembalikan. Petugas masih bisa mengubahnya saat menyetujui.
     */
    public function isStoreFault(): bool
    {
        return $this !== self::ChangedMind;
    }
}
