<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    public function index(Product $product)
    {
        $reviews = $product->reviews()->approved()->with('user')->latest()->paginate(5);

        return ReviewResource::collection($reviews);
    }

    public function store(Request $request, Product $product)
    {
        Gate::authorize('create', [Review::class, $product]);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $review = $product->reviews()->create([
            ...$data,
            'user_id' => $request->user()->id,
        ]);

        return (new ReviewResource($review->load('user')))
            ->additional(['message' => 'Terima kasih atas ulasan Anda!'])
            ->response()
            ->setStatusCode(201);
    }
}
