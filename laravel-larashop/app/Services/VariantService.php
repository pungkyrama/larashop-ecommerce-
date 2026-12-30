<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Buat, ubah, dan hapus varian. Baris produk selalu dikunci lebih dulu, sama seperti checkout dan koreksi stok.
 */
class VariantService
{
    public const MAX_OPTIONS = 2;

    public const MAX_VARIANTS = 60;

    public function __construct(protected StockService $stock) {}

    /**
     * Semua kombinasi dari pilihan yang ditulis petugas, kecuali yang sudah ada.
     *
     * @param  array<string, list<string>>  $choices  mis. ['Ukuran' => ['S', 'M'], 'Warna' => ['Putih']]
     * @return Collection<int, list<array{name:string, value:string}>>
     */
    public function missingCombinations(Product $product, array $choices): Collection
    {
        $existing = $product->variants->pluck('combination');

        return collect(Arr::crossJoin(...array_values($choices)))
            ->map(fn (array $values) => array_map(fn (string $name, string $value) => compact('name', 'value'), array_keys($choices), $values))
            ->reject(fn (array $options) => $existing->contains(ProductVariant::combinationOf($options)))
            ->values();
    }

    /**
     * Tambah varian. Varian pertama membagi stok produk yang ada, jadi jumlahnya harus sama persis.
     *
     * @param  list<array{options:list<array{name:string, value:string}>, sku:string, price:int, weight:int, stock:int}>  $rows
     */
    public function create(Product $product, User $by, array $rows): void
    {
        DB::transaction(function () use ($product, $by, $rows) {
            $locked = Product::lockForUpdate()->findOrFail($product->id);
            $current = $locked->variants()->lockForUpdate()->get();
            $this->ensureCombinations($current, $rows);

            $total = array_sum(array_column($rows, 'stock'));
            $isFirst = $current->isEmpty();

            if ($isFirst && $total !== $locked->stock) {
                throw ValidationException::withMessages([
                    'stock' => "Jumlah stok semua varian {$total}, padahal stok produk sekarang {$locked->stock}. Bagi stok itu ke semua varian sampai jumlahnya sama.",
                ]);
            }

            $order = (int) $current->max('sort_order');

            foreach ($rows as $row) {
                $variant = $locked->variants()->create([...$row, 'sort_order' => ++$order]);
                $this->stock->recordInitial($locked, $by, $variant, $isFirst ? 'Dibagi dari stok produk' : null);
            }

            $locked->syncVariants();
        });
    }

    /**
     * Ubah SKU, harga, berat, foto, dan status. Stok hanya berubah lewat halaman Stok.
     *
     * @param  array<int, array<string, mixed>>  $rows  dengan ID varian sebagai kunci
     */
    public function update(Product $product, array $rows, ?string $version): void
    {
        DB::transaction(function () use ($product, $rows, $version) {
            $locked = Product::lockForUpdate()->findOrFail($product->id);
            $variants = $locked->variants()->lockForUpdate()->get();

            if ($version !== null && $version !== self::version($variants)) {
                throw ValidationException::withMessages([
                    'version' => 'Varian produk ini baru saja diubah petugas lain, jadi isian Anda belum disimpan. Muat ulang halaman ini, lalu ubah lagi.',
                ]);
            }

            foreach ($variants as $variant) {
                $variant->update($rows[$variant->id] ?? []);
            }

            $locked->syncVariants();
        });
    }

    public function delete(ProductVariant $variant): void
    {
        DB::transaction(function () use ($variant) {
            $product = Product::lockForUpdate()->findOrFail($variant->product_id);
            $locked = $product->variants()->lockForUpdate()->findOrFail($variant->id);

            if ($locked->stock > 0) {
                throw ValidationException::withMessages([
                    'variant' => "Varian {$locked->label} masih punya {$locked->stock} unit. Kosongkan stoknya dulu di halaman Stok, atau nonaktifkan saja.",
                ]);
            }

            $locked->delete();
            $product->syncVariants();
        });
    }

    /**
     * Penanda isi formulir varian. Stok tidak ikut, karena berubah setiap ada pesanan.
     *
     * @param  Collection<int, ProductVariant>  $variants
     */
    public static function version(Collection $variants): string
    {
        return hash('sha256', $variants->map(fn (ProductVariant $variant) => $variant->only(['id', 'sku', 'price', 'weight', 'product_image_id', 'is_active']))->toJson());
    }

    /**
     * Nama pilihan harus sama di semua varian, dan setiap kombinasi hanya boleh satu.
     *
     * @param  Collection<int, ProductVariant>  $current
     * @param  list<array{options:list<array{name:string, value:string}>}>  $rows
     */
    private function ensureCombinations(Collection $current, array $rows): void
    {
        $options = $current->pluck('options')->concat(array_column($rows, 'options'));
        $names = $options->map(fn (array $options) => Str::lower(implode('|', array_column($options, 'name'))))->unique();
        $combinations = $options->map(ProductVariant::combinationOf(...));

        if ($names->count() > 1 || $combinations->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['names' => 'Varian produk ini baru saja berubah, atau ada kombinasi yang sama. Buat ulang daftar kombinasinya.']);
        }

        if ($options->count() > self::MAX_VARIANTS) {
            throw ValidationException::withMessages(['names' => 'Paling banyak '.self::MAX_VARIANTS.' varian per produk.']);
        }
    }
}
