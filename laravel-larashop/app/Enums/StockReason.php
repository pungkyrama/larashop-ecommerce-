<?php

namespace App\Enums;

enum StockReason: string
{
    case Initial = 'initial';
    case Sale = 'sale';
    case OrderCancelled = 'order_cancelled';
    case Returned = 'returned';
    case Restock = 'restock';
    case Damaged = 'damaged';
    case Lost = 'lost';
    case Count = 'count';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'Stok awal',
            self::Sale => 'Terjual',
            self::OrderCancelled => 'Pesanan dibatalkan',
            self::Returned => 'Retur layak jual',
            self::Restock => 'Barang masuk',
            self::Damaged => 'Barang rusak',
            self::Lost => 'Barang hilang',
            self::Count => 'Hasil hitung ulang',
            self::Other => 'Lainnya',
        };
    }

    /**
     * Alasan yang boleh dipilih petugas. Sisanya hanya dicatat oleh sistem.
     *
     * @return list<self>
     */
    public static function manual(): array
    {
        return [self::Restock, self::Damaged, self::Lost, self::Count, self::Other];
    }
}
