<?php

namespace Database\Seeders;

use App\Models\Banner;
use Illuminate\Database\Seeder;

class BannerSeeder extends Seeder
{
    /**
     * Foto setiap banner bernama sama dengan kategorinya, di folder banners.
     */
    public const BANNERS = [
        ['title' => 'Warna Baru untuk Gaya Anda', 'subtitle' => 'Hijab, tas, dan sepatu untuk setiap hari', 'category' => 'fashion-wanita'],
        ['title' => 'Rumah Rapi, Hati Senang', 'subtitle' => 'Perlengkapan dapur, kamar, dan kamar mandi', 'category' => 'rumah-tangga'],
        ['title' => 'Siap Menjelajah', 'subtitle' => 'Tenda, ransel, dan perlengkapan latihan', 'category' => 'olahraga'],
        ['title' => 'Rawat Motor Anda', 'subtitle' => 'Suku cadang dan perawatan sepeda motor', 'category' => 'spare-part-motor'],
    ];

    public function run(): void
    {
        foreach (self::BANNERS as $index => $banner) {
            Banner::create([
                'title' => $banner['title'],
                'subtitle' => $banner['subtitle'],
                'image' => "banners/{$banner['category']}.webp",
                'link' => "/products?category={$banner['category']}",
                'sort_order' => $index + 1,
            ]);
        }
    }
}
