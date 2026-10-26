<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Elektronik' => ['Earbuds Bluetooth ANC', 'Power Bank 20000mAh', 'Smartwatch Fitness', 'Speaker Portable Mini', 'Keyboard Mechanical RGB', 'Mouse Wireless Silent'],
            'Fashion Pria' => ['Kemeja Flanel Kotak', 'Kaos Polos Cotton Combed', 'Celana Chino Slim Fit', 'Jaket Bomber Waterproof', 'Sneakers Canvas Classic', 'Topi Baseball Basic'],
            'Fashion Wanita' => ['Blouse Linen Oversize', 'Rok Plisket Panjang', 'Tote Bag Kanvas', 'Hijab Voal Premium', 'Cardigan Rajut Lembut', 'Flat Shoes Comfort'],
            'Rumah Tangga' => ['Rice Cooker Digital 1.8L', 'Blender Serbaguna', 'Set Pisau Dapur Stainless', 'Rak Sepatu Susun 5', 'Lampu Meja LED', 'Botol Minum 1 Liter'],
            'Olahraga' => ['Matras Yoga Anti Slip', 'Dumbbell Set 10kg', 'Sepatu Lari Ringan', 'Jersey Futsal Dry-Fit', 'Tali Skipping Speed', 'Tas Gym Duffel'],
            'Buku' => ['Belajar Laravel', 'Penulisan Clean Code Edisi Indonesia', 'Atomic Habits', 'Mahir JavaScript Modern', 'Desain UI/UX Praktis', 'Filosofi Teras'],
            'Spare Part Motor' => [
                'Busi Iridium Racing Motor',
                'Kampas Rem Cakram Depan Motor',
                'Oli Mesin Motor Matic 10W-40 0.8L',
                'Aki Kering Motor GTZ5S 12V 3.5Ah',
                'V-Belt & Roller Set CVT Motor Matic',
                'Filter Udara Motor Matic Injeksi',
                'Rantai & Gear Paket Motor Bebek',
                'Shockbreaker Belakang Motor 330mm',
            ],
            'Spare Part Mobil' => [
                'Filter Oli Mesin Mobil Universal',
                'Kampas Rem Depan Mobil (Brake Pads)',
                'Oli Mesin Mobil Full Synthetic 5W-30 4L',
                'Aki Kering Mobil Maintenance Free 12V 45Ah',
                'Wiper Blade Frameless Kaca Depan Mobil',
                'Filter Udara Mesin Mobil (Air Filter)',
                'Busi Mobil Iridium Long Life',
                'Kopling Set (Clutch Disc & Cover) Mobil',
            ],
        ];

        $brands = collect([
            'Nusantara', 'Arkana', 'Bumi Living', 'Kinetik',
            'Pustaka Kita', 'Lumina', 'Rimba', 'Sentosa',
            'Aspira', 'Federal Parts', 'Denso', 'Bosch', 'Astra Otoparts',
        ])
            ->map(fn ($name) => Brand::create([
                'name' => $name,
                'description' => "Produk original dari brand {$name}.",
            ]));

        $tags = collect(['Best Seller', 'Promo', 'Terbaru', 'Original', 'Eksklusif', 'Ramah Lingkungan'])
            ->map(fn ($name) => Tag::create(['name' => $name]));

        $categoryBrandMap = [
            'Spare Part Motor' => ['Aspira', 'Federal Parts', 'Denso', 'Bosch', 'Astra Otoparts'],
            'Spare Part Mobil' => ['Bosch', 'Denso', 'Astra Otoparts', 'Aspira', 'Federal Parts'],
            'Buku' => ['Pustaka Kita', 'Nusantara', 'Sentosa'],
            'Elektronik' => ['Lumina', 'Kinetik', 'Arkana', 'Bosch'],
            'Fashion Pria' => ['Nusantara', 'Arkana', 'Rimba'],
            'Fashion Wanita' => ['Nusantara', 'Arkana', 'Lumina'],
            'Rumah Tangga' => ['Bumi Living', 'Lumina', 'Sentosa'],
            'Olahraga' => ['Kinetik', 'Rimba', 'Nusantara'],
        ];

        foreach ($catalog as $categoryName => $productNames) {
            $catSlug = Str::slug($categoryName);
            $categoryImage = Storage::disk('public')->exists("categories/{$catSlug}.jpg")
                ? "categories/{$catSlug}.jpg"
                : null;

            $category = Category::create([
                'name' => $categoryName,
                'description' => "Koleksi produk {$categoryName} pilihan.",
                'image' => $categoryImage,
            ]);

            $matchedBrandNames = $categoryBrandMap[$categoryName] ?? null;
            $categoryBrands = $matchedBrandNames
                ? $brands->filter(fn (Brand $brand) => in_array($brand->name, $matchedBrandNames))
                : $brands;

            if ($categoryBrands->isEmpty()) {
                $categoryBrands = $brands;
            }

            foreach ($productNames as $productName) {
                $brand = $categoryBrands->random();

                $prodSlug = Str::slug($productName);
                $thumbnail = Storage::disk('public')->exists("products/{$prodSlug}.jpg")
                    ? "products/{$prodSlug}.jpg"
                    : null;

                $product = Product::factory()->create([
                    'category_id' => $category->id,
                    'brand_id' => $brand->id,
                    'name' => $productName,
                    'thumbnail' => $thumbnail,
                    'description' => "{$productName} dari {$brand->name} adalah pilihan tepat untuk kebutuhan {$categoryName} Anda.\n\n"
                        ."Dibuat dengan material berkualitas, nyaman digunakan sehari-hari, dan sudah melalui quality control sebelum dikirim.\n\n"
                        .'Garansi 7 hari tukar barang jika produk yang diterima tidak sesuai.',
                ]);

                $product->tags()->attach($tags->random(rand(1, 3))->pluck('id'));
            }
        }
    }
}
