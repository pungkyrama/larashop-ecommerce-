<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Catatan: trait WithoutModelEvents sengaja DIHAPUS karena kita butuh
     * event "saving" pada trait HasSlug untuk membuat slug otomatis.
     */
    public function run(): void
    {
        // Nilai tetap, supaya data contoh bisa dibuat ulang dengan isi yang sama.
        fake()->seed(75);

        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            CatalogSeeder::class,
            VariantSeeder::class,
            CourierSeeder::class,
            CouponSeeder::class,
            BannerSeeder::class,
            OrderSeeder::class,
            ReturnSeeder::class,
            ReviewPhotoSeeder::class,
        ]);
    }
}
