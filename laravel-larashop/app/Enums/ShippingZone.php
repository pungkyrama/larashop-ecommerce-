<?php

namespace App\Enums;

use Illuminate\Support\Str;

/**
 * Wilayah tujuan. Provinsi yang sama dengan asal kirim punya tarif sendiri, sisanya dikelompokkan per pulau.
 */
enum ShippingZone: string
{
    case Local = 'local';
    case Java = 'java';
    case Sumatra = 'sumatra';
    case BaliNusa = 'bali_nusa';
    case Kalimantan = 'kalimantan';
    case Sulawesi = 'sulawesi';
    case MalukuPapua = 'maluku_papua';

    public function label(): string
    {
        return match ($this) {
            self::Local => 'Dalam '.config('shop.shipping_origin.province'),
            self::Java => 'Jawa',
            self::Sumatra => 'Sumatera',
            self::BaliNusa => 'Bali dan Nusa Tenggara',
            self::Kalimantan => 'Kalimantan',
            self::Sulawesi => 'Sulawesi',
            self::MalukuPapua => 'Maluku dan Papua',
        };
    }

    /**
     * @return list<string>
     */
    private function regionProvinces(): array
    {
        return match ($this) {
            self::Local => [],
            self::Java => ['Banten', 'DI Yogyakarta', 'DKI Jakarta', 'Jawa Barat', 'Jawa Tengah', 'Jawa Timur'],
            self::Sumatra => ['Aceh', 'Bengkulu', 'Jambi', 'Kepulauan Bangka Belitung', 'Kepulauan Riau', 'Lampung', 'Riau', 'Sumatera Barat', 'Sumatera Selatan', 'Sumatera Utara'],
            self::BaliNusa => ['Bali', 'Nusa Tenggara Barat', 'Nusa Tenggara Timur'],
            self::Kalimantan => ['Kalimantan Barat', 'Kalimantan Selatan', 'Kalimantan Tengah', 'Kalimantan Timur', 'Kalimantan Utara'],
            self::Sulawesi => ['Gorontalo', 'Sulawesi Barat', 'Sulawesi Selatan', 'Sulawesi Tengah', 'Sulawesi Tenggara', 'Sulawesi Utara'],
            self::MalukuPapua => ['Maluku', 'Maluku Utara', 'Papua', 'Papua Barat', 'Papua Barat Daya', 'Papua Pegunungan', 'Papua Selatan', 'Papua Tengah'],
        };
    }

    /**
     * Semua provinsi menurut abjad, untuk pilihan di formulir alamat.
     *
     * @return list<string>
     */
    public static function provinces(): array
    {
        return collect(self::cases())->flatMap(fn (self $zone) => $zone->regionProvinces())->sort()->values()->all();
    }

    /**
     * Null jika nama provinsinya tidak dikenal, misalnya alamat lama yang diketik bebas. Jangan menebak tarifnya.
     */
    public static function forProvince(string $province): ?self
    {
        $isSame = fn (string $name): bool => Str::lower($name) === Str::lower(Str::squish($province));

        if ($isSame(config('shop.shipping_origin.province'))) {
            return self::Local;
        }

        return collect(self::cases())->first(fn (self $zone) => collect($zone->regionProvinces())->contains($isSame));
    }
}
