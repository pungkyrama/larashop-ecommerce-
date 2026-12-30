<?php

namespace App\Models;

use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Satu pilihan produk yang bisa dibeli, misalnya Ukuran M warna Putih. Harga, stok, dan beratnya sendiri.
 *
 * Setelah varian berubah, panggil Product::syncVariants() di transaksi yang sama.
 */
#[Fillable(['product_id', 'product_image_id', 'sku', 'options', 'price', 'stock', 'weight', 'is_active', 'sort_order'])]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(fn (ProductVariant $variant) => $variant->combination = self::combinationOf($variant->options));
    }

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'price' => 'integer',
            'stock' => 'integer',
            'weight' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(ProductImage::class, 'product_image_id');
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Kunci pembanding, supaya "Putih" dan "putih " tidak menjadi dua varian.
     *
     * @param  list<array{name:string, value:string}>  $options
     */
    public static function combinationOf(array $options): string
    {
        return collect($options)
            ->map(fn (array $option) => Str::lower(Str::squish($option['name']).':'.Str::squish($option['value'])))
            ->implode('|');
    }

    /**
     * Tulisan untuk pembeli dan petugas, misalnya "Ukuran M, Warna Putih".
     *
     * @param  list<array{name:string, value:string}>|null  $options
     */
    public static function labelOf(?array $options): ?string
    {
        return $options ? collect($options)->map(fn (array $option) => "{$option['name']} {$option['value']}")->implode(', ') : null;
    }

    protected function label(): Attribute
    {
        return Attribute::get(fn () => self::labelOf($this->options));
    }
}
