<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'category_id', 'brand_id', 'name', 'sku', 'description', 'price',
    'stock', 'weight', 'thumbnail', 'is_active', 'is_featured',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasSlug;

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'max_price' => 'integer',
            'stock' => 'integer',
            'weight' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    /* ======================== RELASI ======================== */

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    // One-to-Many: galeri foto produk
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    // Many-to-Many (tabel pivot "product_tag")
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    // Many-to-Many: user yang menyimpan produk ini ke wishlist
    public function wishlistedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'wishlists')->withTimestamps();
    }

    /* ======================== SCOPE ======================== */

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    #[Scope]
    protected function outOfStock(Builder $query): void
    {
        $query->where('stock', 0);
    }

    /**
     * Menipis berarti masih ada, tetapi tidak lebih dari ambang. Yang sudah habis dihitung terpisah.
     */
    #[Scope]
    protected function lowStock(Builder $query): void
    {
        $query->whereBetween('stock', [1, config('shop.low_stock_threshold')]);
    }

    /**
     * Filter panel: ?stock=out|low|safe
     */
    #[Scope]
    protected function stockState(Builder $query, ?string $state): void
    {
        match ($state) {
            'out' => $query->outOfStock(),
            'low' => $query->lowStock(),
            'safe' => $query->where('stock', '>', config('shop.low_stock_threshold')),
            default => null,
        };
    }

    /**
     * Satu baris per barang yang punya stok sendiri: produk tanpa varian, atau setiap varian.
     *
     * Kolom tambahan: variant_id, variant_options, stock_sku, stock_left, dan variant_active.
     */
    #[Scope]
    protected function stockItems(Builder $query): void
    {
        $query->leftJoin('product_variants', 'product_variants.product_id', '=', 'products.id')
            ->select('products.*', 'product_variants.id as variant_id', 'product_variants.options as variant_options')
            ->selectRaw('coalesce(product_variants.sku, products.sku) as stock_sku')
            ->selectRaw('coalesce(product_variants.stock, products.stock) as stock_left')
            ->selectRaw('coalesce(product_variants.is_active, 1) as variant_active');
    }

    /**
     * Keadaan stok untuk stockItems(): out, low, safe, atau short (habis maupun menipis).
     */
    #[Scope]
    protected function stockItemState(Builder $query, ?string $state): void
    {
        $left = 'coalesce(product_variants.stock, products.stock)';
        $threshold = config('shop.low_stock_threshold');

        match ($state) {
            'out' => $query->whereRaw("{$left} = 0"),
            'low' => $query->whereRaw("{$left} between 1 and ?", [$threshold]),
            'safe' => $query->whereRaw("{$left} > ?", [$threshold]),
            'short' => $query->whereRaw("{$left} <= ?", [$threshold]),
            default => null,
        };
    }

    /**
     * Barang stok yang sedang dijual, atau sebaliknya: produk maupun variannya harus aktif.
     */
    #[Scope]
    protected function stockItemOnSale(Builder $query, bool $onSale = true): void
    {
        $isOnSale = fn (Builder $query) => $query
            ->where('products.is_active', true)
            ->whereRaw('coalesce(product_variants.is_active, 1) = 1');

        $onSale ? $query->where($isOnSale) : $query->whereNot($isOnSale);
    }

    /**
     * Filter katalog: ?search=&category=&brand=&tag=&min_price=&max_price=
     */
    #[Scope]
    protected function applyFilters(Builder $query, array $filters): void
    {
        // Isi URL bebas diubah pengunjung, jadi filter yang bukan teks (mis. search[]=a) diabaikan.
        $filters = array_filter($filters, 'is_string');

        $query
            ->when($filters['search'] ?? null, function ($query, $search) {
                // % dan _ dicari sebagai huruf biasa. Tanda "!" dipakai sebagai escape karena bawaan MySQL dan SQLite berbeda.
                $keyword = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], Str::limit($search, 100, '')).'%';

                $query->where(fn ($q) => $q->whereRaw("products.name like ? escape '!'", [$keyword])
                    ->orWhereRaw("products.sku like ? escape '!'", [$keyword])
                    ->orWhereHas('variants', fn ($variant) => $variant->whereRaw("sku like ? escape '!'", [$keyword])));
            })
            ->when($filters['category'] ?? null, fn ($query, $slug) => $query->whereHas('category', fn ($q) => $q->where('slug', $slug)))
            ->when($filters['brand'] ?? null, fn ($query, $slug) => $query->whereHas('brand', fn ($q) => $q->where('slug', $slug)))
            ->when($filters['tag'] ?? null, fn ($query, $slug) => $query->whereHas('tags', fn ($q) => $q->where('slug', $slug)))
            ->when($filters['min_price'] ?? null, fn ($query, $min) => $query->where('price', '>=', (int) $min))
            ->when($filters['max_price'] ?? null, fn ($query, $max) => $query->where('price', '<=', (int) $max));
    }

    /* ======================== HELPER ======================== */

    public function hasVariants(): bool
    {
        return $this->max_price !== null;
    }

    /**
     * Ringkas varian ke kolom produk: price termurah, max_price termahal, dan stock seluruh varian yang dijual.
     *
     * Kolom ringkasan membuat katalog, filter harga, dan urutan harga tidak perlu membaca tabel varian.
     */
    public function syncVariants(): void
    {
        // Dibaca dengan kunci, karena bacaan biasa di dalam transaksi bisa berisi data sebelum transaksi lain selesai.
        $variants = $this->variants()->lockForUpdate()->get();
        $onSale = $variants->where('is_active', true);
        $priced = $onSale->isEmpty() ? $variants : $onSale;

        $this->forceFill([
            'price' => $priced->min('price') ?? $this->price,
            'max_price' => $priced->max('price'),
            'stock' => (int) $onSale->sum('stock'),
        ])->save();
    }

    /**
     * Penanda isi formulir edit. Stok tidak ikut, karena berubah setiap ada pesanan dan tidak diedit di formulir.
     * Begitu juga harga produk bervarian.
     */
    public function formVersion(): string
    {
        return hash('sha256', json_encode([
            ...$this->only(['category_id', 'brand_id', 'name', 'sku', 'description', 'weight', 'thumbnail', 'is_active', 'is_featured']),
            'price' => $this->hasVariants() ? null : $this->price,
        ]));
    }

    /* ======================== ACCESSOR ======================== */

    /**
     * Harga untuk panel. Produk yang harga variannya berbeda menampilkan rentangnya.
     */
    protected function priceLabel(): Attribute
    {
        return Attribute::get(fn () => rupiah($this->price).($this->max_price > $this->price ? ' – '.rupiah($this->max_price) : ''));
    }

    protected function thumbnailUrl(): Attribute
    {
        return Attribute::get(fn () => $this->thumbnail
            ? Storage::disk('public')->url($this->thumbnail)
            : config('app.url').'/images/tanpa-gambar.svg');
    }
}
