<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Data untuk tes alur belanja di react-larashop/e2e. Menolak berjalan di luar SQLite, supaya tidak pernah mengisi database toko.
 */
class ShoppingFlowSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            throw new RuntimeException('ShoppingFlowSeeder hanya untuk database SQLite sementara.');
        }

        $this->call([RoleSeeder::class, CourierSeeder::class]);

        Product::factory()->for(Category::factory()->create(['name' => 'Rumah Tangga']))->create([
            'name' => 'Teko Keramik Uji', 'price' => 125000, 'stock' => 5, 'weight' => 1000, 'is_featured' => true,
        ]);

        $customer = User::factory()->customer()->create(['email' => 'pembeli@e2e.test', 'password' => 'sandi-e2e']);
        Address::factory()->for($customer)->create([
            'province' => 'DKI Jakarta', 'city' => 'Jakarta Selatan', 'district' => 'Tebet', 'postal_code' => '12810', 'is_default' => true,
        ]);
    }
}
