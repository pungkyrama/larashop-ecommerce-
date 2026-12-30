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
use App\Models\Tag;
use Illuminate\Http\JsonResponse;

class CatalogController extends Controller
{
    public function banners()
    {
        $banners = Banner::active()->orderBy('sort_order')->get()->map(fn (Banner $banner) => [
            'id' => $banner->id,
            'title' => $banner->title,
            'subtitle' => $banner->subtitle,
            'image_url' => $banner->image_url,
            'image_small_url' => $banner->image_small_url,
            'link' => $banner->link,
        ]);

        return response()->json(['data' => $banners]);
    }

    public function categories()
    {
        $categories = Category::active()
            ->withCount(['products' => fn ($query) => $query->active()])
            ->orderBy('name')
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

    public function provinces(): JsonResponse
    {
        return response()->json(['data' => ShippingZone::provinces()]);
    }
}
