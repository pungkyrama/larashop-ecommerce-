<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query()
            ->active()
            ->with(['category', 'brand'])
            ->withAvg(['reviews as rating_avg' => fn ($q) => $q->approved()], 'rating')
            ->withCount(['reviews' => fn ($q) => $q->approved()])
            ->applyFilters($request->only(['search', 'category', 'brand', 'tag', 'min_price', 'max_price']))
            ->when($request->boolean('featured'), fn ($q) => $q->where('is_featured', true));

        match ($request->input('sort')) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'popular' => $query->orderByDesc('reviews_count'),
            default => $query->latest(),
        };

        $perPage = max(1, min($request->integer('per_page') ?: 12, 48));

        return ProductResource::collection($query->paginate($perPage)->withQueryString());
    }

    public function show(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);

        $user = auth('sanctum')->user();

        $product->load(['category', 'brand', 'tags', 'images'])
            ->loadAvg(['reviews as rating_avg' => fn ($q) => $q->approved()], 'rating')
            ->loadCount(['reviews' => fn ($q) => $q->approved()]);

        $product->is_wishlisted = $user && $product->wishlistedBy()->whereKey($user->id)->exists();

        $related = Product::active()
            ->with('category')
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->withAvg(['reviews as rating_avg' => fn ($q) => $q->approved()], 'rating')
            ->inRandomOrder()
            ->take(4)
            ->get();

        return (new ProductResource($product))->additional([
            'related' => ProductResource::collection($related),
            'can_review' => $user !== null && Gate::forUser($user)->allows('create', [Review::class, $product]),
        ]);
    }
}
