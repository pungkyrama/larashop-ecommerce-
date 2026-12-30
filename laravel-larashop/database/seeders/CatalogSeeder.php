<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use App\Services\SmallPhoto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class CatalogSeeder extends Seeder
{
    private const CATEGORIES = [
        'Elektronik' => 'Audio, pengisi daya, dan perlengkapan meja kerja.',
        'Fashion Pria' => 'Pakaian, sepatu, dan aksesori pria untuk sehari-hari.',
        'Fashion Wanita' => 'Pakaian, hijab, tas, dan sepatu wanita.',
        'Rumah Tangga' => 'Peralatan dapur, kamar, dan penataan rumah.',
        'Olahraga' => 'Perlengkapan latihan di rumah dan kegiatan luar ruang.',
        'Buku' => 'Buku pengetahuan, cerita, dan jurnal.',
        'Spare Part Motor' => 'Suku cadang dan perawatan sepeda motor.',
        'Spare Part Mobil' => 'Suku cadang dan perawatan mobil.',
    ];

    public function run(): void
    {
        $rows = self::rows();

        $categories = collect(self::CATEGORIES)->map(fn (string $description, string $name) => Category::create([
            'name' => $name,
            'description' => $description,
            'image' => 'categories/'.Str::slug($name).'.webp',
        ]));

        $brands = collect($rows)->groupBy('merek')->map(fn ($items, string $name) => Brand::create([
            'name' => $name,
            'description' => "Merek contoh untuk {$items->pluck('kategori')->unique()->implode(' dan ')}.",
        ]));

        $tags = collect($rows)->flatMap(fn (array $row) => explode(',', $row['tag']))->unique()->values()
            ->mapWithKeys(fn (string $name) => [$name => Tag::create(['name' => $name])->id]);

        foreach ($rows as $index => $row) {
            $product = new Product([
                'category_id' => $categories[$row['kategori']]->id,
                'brand_id' => $brands[$row['merek']]->id,
                'name' => $row['nama'],
                'sku' => $row['sku'],
                'description' => self::description($row),
                'price' => (int) $row['harga'],
                'stock' => (int) $row['stok'],
                'weight' => (int) $row['berat_gram'],
                'thumbnail' => "products/{$row['slug']}.webp",
                'is_active' => true,
                'is_featured' => $row['unggulan'] === '1',
            ]);

            // Tersebar sebelum penjualan contoh (90 hari), supaya urutan "terbaru" mencampur semua kategori.
            $createdAt = now()->subDays(91 + ($index * 29) % 75);
            $product->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
            $product->tags()->attach(collect(explode(',', $row['tag']))->map(fn (string $name) => $tags[$name]));
        }

        // Tes tidak perlu menyalin berkas.
        if (! app()->runningUnitTests()) {
            self::copyAssets();
        }
    }

    /**
     * @return list<array<string, string>>
     */
    public static function rows(): array
    {
        $file = fopen(database_path('seeders/data/produk.csv'), 'r');
        $header = fgetcsv($file, escape: '');
        $rows = [];

        while (($values = fgetcsv($file, escape: '')) !== false) {
            $rows[] = array_combine($header, $values);
        }

        fclose($file);

        return $rows;
    }

    /**
     * Lokasi semua foto contoh, relatif terhadap database/seeders/assets dan disk public.
     *
     * @return list<string>
     */
    public static function assetPaths(): array
    {
        return [
            ...array_map(fn (array $row) => "products/{$row['slug']}.webp", self::rows()),
            ...array_map(fn (string $name) => 'categories/'.Str::slug($name).'.webp', array_keys(self::CATEGORIES)),
            ...array_map(fn (array $banner) => "banners/{$banner['category']}.webp", BannerSeeder::BANNERS),
        ];
    }

    /**
     * @return list<string>
     */
    public static function missingAssets(): array
    {
        return array_values(array_filter(
            self::assetPaths(),
            fn (string $path) => ! is_file(database_path("seeders/assets/{$path}")),
        ));
    }

    public static function copyAssets(): void
    {
        foreach (self::assetPaths() as $path) {
            if (! Storage::disk('public')->put($path, file_get_contents(database_path("seeders/assets/{$path}")))) {
                throw new RuntimeException("Foto {$path} gagal disalin.");
            }

            SmallPhoto::make($path);
        }
    }

    /**
     * @param  array<string, string>  $row
     */
    private static function description(array $row): string
    {
        $specifications = collect(explode(';', $row['spesifikasi']))->map(fn (string $item) => '• '.trim($item));

        return "{$row['keterangan']}\n\nSpesifikasi:\n{$specifications->implode("\n")}";
    }
}
