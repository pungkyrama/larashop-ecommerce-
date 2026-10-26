<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $products = $request->user()->wishlist()
            ->with(['category', 'brand'])
            ->withAvg(['reviews as rating_avg' => fn ($q) => $q->approved()], 'rating')
            ->latest('wishlists.created_at')
            ->get()
            ->each(fn (Product $product) => $product->is_wishlisted = true);

        return ProductResource::collection($products);
    }

    public function toggle(Request $request, Product $product)
    {
        $result = $request->user()->wishlist()->toggle($product->id);
        $added = count($result['attached']) > 0;

        return response()->json([
            'message' => $added ? 'Ditambahkan ke wishlist.' : 'Dihapus dari wishlist.',
            'is_wishlisted' => $added,
        ]);
    }
}
