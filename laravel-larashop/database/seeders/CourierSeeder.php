<?php

namespace Database\Seeders;

use App\Models\Courier;
use Illuminate\Database\Seeder;

class CourierSeeder extends Seeder
{
    public function run(): void
    {
        $couriers = [
            ['name' => 'JNE', 'code' => 'jne-reg', 'service' => 'REG', 'cost' => 12000, 'estimate' => '2-3 hari'],
            ['name' => 'JNE', 'code' => 'jne-yes', 'service' => 'YES', 'cost' => 25000, 'estimate' => '1 hari'],
            ['name' => 'J&T Express', 'code' => 'jnt-ez', 'service' => 'EZ', 'cost' => 11000, 'estimate' => '2-4 hari'],
            ['name' => 'SiCepat', 'code' => 'sicepat-reg', 'service' => 'REG', 'cost' => 10000, 'estimate' => '2-3 hari'],
            ['name' => 'AnterAja', 'code' => 'anteraja-reg', 'service' => 'Reguler', 'cost' => 9000, 'estimate' => '3-5 hari'],
            ['name' => 'Pos Indonesia', 'code' => 'pos-exp', 'service' => 'Express', 'cost' => 18000, 'estimate' => '1-2 hari'],
            ['name' => 'Pos Indonesia', 'code' => 'pos-reg', 'service' => 'Reguler', 'cost' => 10000, 'estimate' => '2-4 hari'],
        ];

        foreach ($couriers as $courier) {
            Courier::firstOrCreate(['code' => $courier['code']], $courier);
        }
    }
}
