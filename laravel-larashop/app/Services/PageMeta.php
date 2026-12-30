<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Judul, deskripsi, dan data produk untuk mesin pencari dan pratinjau tautan.
 * Toko dirender di browser, sedangkan WhatsApp dan sejenisnya hanya membaca HTML awal.
 *
 * "url" adalah alamat resmi halaman. Halaman tanpa "url" tidak boleh masuk hasil pencarian.
 */
class PageMeta
{
    /**
     * Halaman yang sah, tetapi isinya milik satu pengunjung. Harus sama dengan daftar di react-larashop/src/App.jsx.
     */
    private const PRIVATE_PAGES = '~^(cart|checkout|orders(/[^/]+)?|wishlist|notifications|account(/addresses)?|login|register|forgot-password|reset-password)$~';

    /**
     * Halaman informasi. Isinya di react-larashop/src/pages/info.
     */
    public const INFO_PAGES = [
        'syarat-ketentuan' => ['title' => 'Syarat dan Ketentuan', 'description' => 'Aturan akun, pemesanan, pembayaran, pengiriman, pembatalan, dan retur di LaraShop.'],
        'kebijakan-privasi' => ['title' => 'Kebijakan Privasi', 'description' => 'Data yang disimpan LaraShop, kegunaannya, siapa yang bisa melihatnya, dan pilihan Anda.'],
        'kredit-foto' => ['title' => 'Kredit Foto', 'description' => 'Pembuat, lisensi, dan sumber setiap foto yang dipakai di LaraShop.'],
    ];

    private const FILTERS = ['search', 'category', 'brand', 'tag', 'min_price', 'max_price', 'featured'];

    /**
     * Jumlah produk per halaman di katalog.
     */
    private const PER_PAGE = 12;

    public function for(string $path, array $query = []): array
    {
        $page = match (true) {
            $path === '' => ['url' => self::storeUrl('/')],
            $path === 'products' => $this->catalog(array_filter($query, fn ($value) => is_string($value) && $value !== '')),
            preg_match('~^products/[^/]+$~', $path) === 1 => $this->product(Str::after($path, 'products/')),
            isset(self::INFO_PAGES[$path]) => [...self::INFO_PAGES[$path], 'url' => self::storeUrl("/{$path}")],
            preg_match(self::PRIVATE_PAGES, $path) === 1 => [],
            default => ['status' => 404, 'title' => 'Halaman tidak ditemukan'],
        };

        return $page + [
            'status' => 200,
            'title' => 'Belanja Online',
            'description' => $this->shopDescription(),
            'url' => null,
            'image' => self::storeUrl('/share.png'),
            'type' => 'website',
            'structuredData' => null,
        ];
    }

    public static function storeUrl(string $path): string
    {
        return rtrim(config('shop.frontend_url'), '/').$path;
    }

    public static function catalogUrl(array $query = []): string
    {
        return self::storeUrl('/products').($query ? '?'.http_build_query($query) : '');
    }

    private function catalog(array $query): array
    {
        $filters = array_intersect_key($query, array_flip(self::FILTERS));
        $category = isset($filters['category']) ? Category::query()->active()->firstWhere('slug', $filters['category']) : null;
        $brand = isset($filters['brand']) ? Brand::query()->firstWhere('slug', $filters['brand']) : null;
        $total = Product::query()->active()->applyFilters($filters)->count();

        $name = $category?->name ?? $brand?->name;
        $page = max(1, (int) ($query['page'] ?? 1));

        // Gabungan filter jumlahnya tidak terbatas dan isinya berulang, jadi hanya kategori atau merek yang masuk pencarian.
        $isListed = $filters === [] || (count($filters) === 1 && $name !== null);
        $hasProducts = $page <= ceil($total / self::PER_PAGE);

        $title = match (true) {
            isset($filters['search']) => 'Hasil pencarian "'.Str::limit($filters['search'], 60).'"',
            $name !== null => $name,
            isset($filters['featured']) => 'Produk unggulan',
            default => 'Semua produk',
        };

        return [
            'title' => $page > 1 ? "{$title}, halaman {$page}" : $title,
            'url' => $isListed && $hasProducts ? self::catalogUrl(array_filter([
                'category' => $category?->slug,
                'brand' => $brand?->slug,
                'page' => $page > 1 ? $page : null,
            ])) : null,
        ] + ($isListed ? [
            'description' => Str::squish("{$category?->description} Lihat harga, stok, dan ulasan {$total} produk {$name} di ".config('app.name').'.'),
        ] : []);
    }

    private function product(string $slug): array
    {
        $product = Product::query()
            ->active()
            ->with(['category', 'brand'])
            ->withAvg(['reviews as rating_avg' => fn ($q) => $q->approved()], 'rating')
            ->withCount(['reviews' => fn ($q) => $q->approved()])
            ->firstWhere('slug', $slug);

        if (! $product) {
            return ['status' => 404, 'title' => 'Produk tidak ditemukan'];
        }

        $url = self::storeUrl("/products/{$product->slug}");
        $summary = Str::squish(Str::before(trim((string) $product->description), "\n"));
        $description = $summary !== ''
            ? Str::limit($summary, 155, '…', preserveWords: true)
            : "Lihat harga, stok, dan ulasan {$product->name} di ".config('app.name').'.';

        return [
            'title' => $product->name,
            'description' => $description,
            'url' => $url,
            'type' => 'product',
            'structuredData' => array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $product->name,
                'description' => $description,
                'sku' => $product->sku,
                'image' => $product->thumbnail ? $product->thumbnail_url : null,
                'category' => $product->category?->name,
                'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand->name] : null,
                'offers' => [
                    ...($product->hasVariants()
                        ? ['@type' => 'AggregateOffer', 'lowPrice' => $product->price, 'highPrice' => $product->max_price]
                        : ['@type' => 'Offer', 'price' => $product->price]),
                    'url' => $url,
                    'priceCurrency' => 'IDR',
                    'availability' => 'https://schema.org/'.($product->stock > 0 ? 'InStock' : 'OutOfStock'),
                ],
                'aggregateRating' => $product->reviews_count > 0 ? [
                    '@type' => 'AggregateRating',
                    'ratingValue' => round((float) $product->rating_avg, 1),
                    'reviewCount' => $product->reviews_count,
                ] : null,
            ]),
        ] + ($product->thumbnail ? ['image' => $this->shareImageUrl($product)] : []);
    }

    /**
     * Aplikasi pesan menyimpan gambar per alamat, jadi alamatnya ikut berubah saat foto diganti.
     */
    private function shareImageUrl(Product $product): string
    {
        return config('app.url').route('storefront.share', [
            'slug' => $product->slug,
            'v' => substr(md5($product->thumbnail), 0, 8),
        ], absolute: false);
    }

    private function shopDescription(): string
    {
        $categories = Category::query()->active()->orderBy('name')->limit(5)->pluck('name')->implode(', ');

        return Str::squish(($categories ? "{$categories}, dan lainnya di " : 'Belanja di ').config('app.name').'. Lihat harga, stok, dan ulasan pembeli sebelum memesan.');
    }
}
