<?php

namespace Database\Seeders;

use App\Enums\ShippingZone;
use App\Models\Courier;
use Illuminate\Database\Seeder;

/**
 * Tarif contoh per kilogram dari Jakarta, bukan tarif resmi kurir.
 *
 * Aman diulang: kurir yang tarif wilayahnya sudah dibedakan petugas tidak diubah.
 */
class CourierSeeder extends Seeder
{
    /**
     * Kode => [nama, layanan, tarif dan estimasi menurut urutan ShippingZone]. Null berarti tidak dilayani.
     */
    private const COURIERS = [
        'jne-reg' => ['JNE', 'REG', [[10000, '1-2 hari'], [15000, '2-3 hari'], [28000, '3-5 hari'], [26000, '3-5 hari'], [36000, '3-6 hari'], [38000, '3-6 hari'], [75000, '5-9 hari']]],
        'jne-yes' => ['JNE', 'YES', [[20000, '1 hari'], [28000, '1 hari'], [48000, '1-2 hari'], [45000, '1-2 hari'], [58000, '1-2 hari'], [62000, '1-2 hari'], null]],
        'jnt-ez' => ['J&T Express', 'EZ', [[10000, '1-2 hari'], [14000, '2-4 hari'], [27000, '3-6 hari'], [25000, '3-6 hari'], [35000, '4-7 hari'], [37000, '4-7 hari'], [78000, '6-10 hari']]],
        'sicepat-reg' => ['SiCepat', 'REG', [[9000, '1-2 hari'], [13000, '2-3 hari'], [25000, '3-5 hari'], [24000, '3-5 hari'], [34000, '4-6 hari'], [36000, '4-6 hari'], [72000, '6-9 hari']]],
        'anteraja-reg' => ['AnterAja', 'Reguler', [[8000, '1-3 hari'], [12000, '3-5 hari'], [24000, '4-7 hari'], [23000, '4-7 hari'], [32000, '5-8 hari'], [35000, '5-8 hari'], null]],
        'pos-exp' => ['Pos Indonesia', 'Express', [[16000, '1 hari'], [22000, '1-2 hari'], [40000, '2-3 hari'], [38000, '2-3 hari'], [50000, '2-4 hari'], [54000, '2-4 hari'], null]],
        'pos-reg' => ['Pos Indonesia', 'Reguler', [[9000, '2-3 hari'], [13000, '2-4 hari'], [24000, '4-7 hari'], [22000, '4-7 hari'], [30000, '5-9 hari'], [32000, '5-9 hari'], [65000, '7-14 hari']]],
    ];

    public function run(): void
    {
        foreach (self::COURIERS as $code => [$name, $service, $rows]) {
            $courier = Courier::firstOrNew(['code' => $code], ['name' => $name, 'service' => $service, 'is_active' => true]);

            // Setelah migrasi, satu tarif lama berlaku sama untuk semua wilayah. Itu diganti, sisanya dibiarkan.
            $isFlat = collect($courier->rates)->unique()->count() <= 1;

            if ($isFlat) {
                $rates = array_combine(array_column(ShippingZone::cases(), 'value'), $rows);
                $courier->rates = array_map(fn (array $rate) => ['cost' => $rate[0], 'estimate' => $rate[1]], array_filter($rates));
                $courier->save();
            }
        }
    }
}
