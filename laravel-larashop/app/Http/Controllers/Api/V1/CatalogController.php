<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ShippingZone;
use App\Http\Controllers\Controller;
use App\Http\Resources\BrandResource;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\TagResource;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Courier;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class CatalogController extends Controller
{
    /**
     * Slide hero beranda. Banner yang tautannya menuju kategori membawa nama kategori dan satu produk unggulannya.
     */
    public function banners(): JsonResponse
    {
        $banners = Banner::active()->orderBy('sort_order')->get();
        $slugs = $banners->map(fn (Banner $banner) => $banner->category_slug)->filter()->unique();
        $categories = Category::active()->whereIn('slug', $slugs)->get()->keyBy('slug');
        $products = $this->bannerProducts($categories);

        return response()->json(['data' => $banners->map(function (Banner $banner) use ($categories, $products) {
            $category = $categories->get($banner->category_slug);

            return [
                'id' => $banner->id,
                'title' => $banner->title,
                'subtitle' => $banner->subtitle,
                'image_url' => $banner->image_url,
                'image_small_url' => $banner->image_small_url,
                'link' => $banner->link,
                'category' => $category?->only(['name', 'slug']),
                'product' => $products->get($category?->id),
            ];
        })]);
    }

    /**
     * Produk unggulan terbaru yang masih ada stoknya, satu untuk setiap kategori.
     */
    private function bannerProducts(Collection $categories): Collection
    {
        return Product::query()
            ->active()
            ->where('is_featured', true)
            ->where('stock', '>', 0)
            ->whereIn('category_id', $categories->pluck('id'))
            ->latest()
            ->orderByDesc('id')
            ->get()
            ->unique('category_id')
            ->keyBy('category_id')
            ->map(fn (Product $product) => [
                ...$product->only(['id', 'name', 'slug', 'price', 'max_price', 'stock', 'thumbnail_url']),
                'has_variants' => $product->hasVariants(),
            ]);
    }

    public function categories()
    {
        $categories = Category::active()
            ->withCount(['products' => fn ($query) => $query->active()])
            ->ordered()
            ->get();

        return CategoryResource::collection($categories);
    }

    public function brands()
    {
        return BrandResource::collection(Brand::orderBy('name')->get());
    }

    public function tags()
    {
        return TagResource::collection(Tag::orderBy('name')->get());
    }

    public function couriers()
    {
        // Ongkirnya bergantung pada alamat dan berat, lihat shipping/quotes
        return response()->json(['data' => Courier::active()->orderBy('name')->get(['id', 'name', 'service'])]);
    }

    /**
     * Teks footer dari panel admin. Kontak yang kosong tidak ditampilkan toko.
     */
    public function footer(): JsonResponse
    {
        return response()->json(['data' => StoreSetting::footer()]);
    }

    public function provinces(): JsonResponse
    {
        return response()->json(['data' => ShippingZone::provinces()]);
    }
}
