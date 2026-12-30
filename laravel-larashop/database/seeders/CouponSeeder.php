<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::factory()->percent(10, 50000)->create([
            'code' => 'HEMAT10',
            'description' => 'Diskon 10% maksimal Rp 50.000, min. belanja Rp 100.000',
            'min_purchase' => 100000,
            'expires_at' => now()->addMonths(3),
        ]);

        Coupon::factory()->create([
            'code' => 'DISKON25K',
            'description' => 'Potongan Rp 25.000, min. belanja Rp 150.000',
            'value' => 25000,
            'min_purchase' => 150000,
            'expires_at' => now()->addMonths(3),
        ]);

        Coupon::factory()->expired()->create([
            'code' => 'KADALUARSA',
            'description' => 'Potongan Rp 10.000, min. belanja Rp 50.000. Contoh kupon yang sudah kedaluwarsa',
            'value' => 10000,
            'min_purchase' => 50000,
        ]);
    }
}
