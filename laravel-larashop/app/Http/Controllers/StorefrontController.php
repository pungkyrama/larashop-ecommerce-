<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\PageMeta;
use App\Services\SmallPhoto;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * HTML toko React yang sudah berisi judul, deskripsi, dan data produk.
 */
class StorefrontController extends Controller
{
    public function page(Request $request, PageMeta $meta, string $path = ''): Response
    {
        $index = config('shop.storefront_index');
        abort_unless(is_file($index), 503, 'Toko belum dibangun. Jalankan "npm run build" di folder react-larashop.');

        $page = $meta->for($path, $request->query());
        $head = view('storefront.head', $page)->render();
        $html = preg_replace_callback('~<title>.*?</title>~s', fn () => $head, file_get_contents($index), 1);

        return response($html, $page['status']);
    }

    public function share(string $slug): Response
    {
        $product = Product::query()->active()->where('slug', $slug)->firstOrFail();
        $photo = $product->thumbnail ? SmallPhoto::jpeg($product->thumbnail) : null;
        abort_unless($photo !== null, 404);

        return response($photo, 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'public, max-age=86400']);
    }

    public function sitemap(): Response
    {
        $hasProducts = fn ($query) => $query->active();

        return response()->view('storefront.sitemap', [
            'pages' => [
                PageMeta::storeUrl('/'),
                PageMeta::catalogUrl(),
                ...Category::query()->active()->whereHas('products', $hasProducts)->orderBy('id')->pluck('slug')->map(fn ($slug) => PageMeta::catalogUrl(['category' => $slug])),
                ...Brand::query()->whereHas('products', $hasProducts)->orderBy('id')->pluck('slug')->map(fn ($slug) => PageMeta::catalogUrl(['brand' => $slug])),
            ],
            'products' => Product::query()->active()->orderBy('id')->get(['slug', 'updated_at']),
        ])->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        return response("User-agent: *\nDisallow: /admin\n\nSitemap: ".PageMeta::storeUrl('/sitemap.xml')."\n", 200, ['Content-Type' => 'text/plain']);
    }
}
