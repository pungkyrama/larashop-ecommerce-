<?php

namespace Database\Seeders;

use App\Models\Banner;
use Illuminate\Database\Seeder;

class BannerSeeder extends Seeder
{
    public function run(): void
    {
        $banners = [
            ['title' => 'Rumah Rapi, Hati Senang', 'subtitle' => 'Perlengkapan dapur, kamar, dan kamar mandi', 'category' => 'rumah-tangga'],
            ['title' => 'Warna Baru untuk Gaya Anda', 'subtitle' => 'Hijab, tas, dan sepatu untuk setiap hari', 'category' => 'fashion-wanita'],
            ['title' => 'Siap Menjelajah', 'subtitle' => 'Tenda, ransel, dan perlengkapan latihan', 'category' => 'olahraga'],
            ['title' => 'Rawat Motor Anda', 'subtitle' => 'Suku cadang dan perawatan sepeda motor', 'category' => 'spare-part-motor'],
        ];

        foreach ($banners as $index => $banner) {
            $number = $index + 1;

            Banner::create([
                'title' => $banner['title'],
                'subtitle' => $banner['subtitle'],
                'image' => "banners/banner-{$number}.webp",
                'link' => "/products?category={$banner['category']}",
                'sort_order' => $number,
            ]);
        }
    }
}
