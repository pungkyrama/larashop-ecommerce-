<?php

namespace Database\Seeders;

use App\Models\Banner;
use Illuminate\Database\Seeder;

class BannerSeeder extends Seeder
{
    public function run(): void
    {
        $banners = [
            ['title' => 'Belanja Hemat Akhir Bulan', 'subtitle' => 'Pakai kupon HEMAT10 untuk diskon 10%', 'image' => 'https://picsum.photos/seed/banner-1/1600/600'],
            ['title' => 'Koleksi Elektronik Terbaru', 'subtitle' => 'Gadget pilihan dengan garansi resmi', 'image' => 'https://picsum.photos/seed/banner-2/1600/600'],
            ['title' => 'Spare Part Motor & Mobil Terlengkap', 'subtitle' => 'Suku cadang original dan bergaransi untuk kendaraan Anda', 'image' => 'https://picsum.photos/seed/banner-sparepart/1600/600'],
            ['title' => 'Gratis Ongkir Tanpa Drama', 'subtitle' => 'Potongan Rp 25.000 dengan kode DISKON25K', 'image' => 'https://picsum.photos/seed/banner-3/1600/600'],
        ];

        foreach ($banners as $index => $banner) {
            Banner::create($banner + ['link' => '/products', 'sort_order' => $index + 1]);
        }
    }
}
