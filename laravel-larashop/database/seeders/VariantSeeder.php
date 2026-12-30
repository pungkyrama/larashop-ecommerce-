<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Varian contoh dari kolom calon_varian di produk.csv. Stok produk yang ada dibagi rata, jadi jumlahnya tidak berubah.
 *
 * Aman dijalankan di data yang sudah ada dan boleh diulang: produk yang sudah bervarian dilewati.
 */
class VariantSeeder extends Seeder
{
    public function run(): void
    {
        $choices = collect(CatalogSeeder::rows())->pluck('calon_varian', 'sku')->filter()->map(self::choices(...));

        DB::transaction(function () use ($choices) {
            $products = Product::whereIn('sku', $choices->keys())->whereNull('max_price')->orderBy('id')->lockForUpdate()->get();

            foreach ($products as $product) {
                $this->split($product, $choices[$product->sku]);
            }
        });
    }

    /**
     * "Ukuran: S, M; Warna: Putih" menjadi ['Ukuran' => ['S', 'M'], 'Warna' => ['Putih']].
     *
     * @return array<string, list<string>>
     */
    public static function choices(string $text): array
    {
        return collect(explode(';', $text))->mapWithKeys(function (string $part) {
            [$name, $values] = explode(':', $part, 2);

            return [trim($name) => array_map(trim(...), explode(',', $values))];
        })->all();
    }

    /**
     * @param  array<string, list<string>>  $choices
     */
    private function split(Product $product, array $choices): void
    {
        $combinations = Arr::crossJoin(...array_values($choices));
        $each = intdiv($product->stock, count($combinations));
        $left = $product->stock % count($combinations);

        foreach ($combinations as $index => $values) {
            $product->variants()->create([
                'sku' => $product->sku.'-'.implode('-', array_map(fn (string $value) => Str::upper(Str::slug($value)), $values)),
                'options' => array_map(fn (string $name, string $value) => compact('name', 'value'), array_keys($choices), $values),
                'price' => $product->price,
                'weight' => $product->weight,
                'stock' => $each + ($index < $left ? 1 : 0),
                'sort_order' => $index + 1,
            ]);
        }

        $product->syncVariants();
    }
}
