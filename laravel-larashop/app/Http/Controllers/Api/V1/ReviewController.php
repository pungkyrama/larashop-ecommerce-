<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Product;
use App\Models\Review;
use App\Services\ReviewPhotoService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    public function index(Product $product)
    {
        $reviews = $product->reviews()->approved()->with(['user', 'photos'])->latest()->paginate(5);

        return ReviewResource::collection($reviews);
    }

    public function store(Request $request, Product $product, ReviewPhotoService $photos)
    {
        Gate::authorize('create', [Review::class, $product]);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'photos' => ['nullable', 'array', 'max:4'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'photos.max' => 'Paling banyak empat foto.',
            'photos.*.image' => 'Berkas harus berupa foto JPG, PNG, atau WebP.',
            'photos.*.mimes' => 'Berkas harus berupa foto JPG, PNG, atau WebP.',
            'photos.*.max' => 'Setiap foto paling besar 5 MB.',
        ]);

        $files = array_values($request->file('photos', []));
        $review = $photos->submit($product, $request->user(), Arr::except($data, 'photos'), $files);

        return (new ReviewResource($review->load(['user', 'photos'])))
            ->additional(['message' => 'Terima kasih atas ulasan Anda!'.($files ? ' Fotonya tampil setelah diperiksa petugas.' : '')])
            ->response()
            ->setStatusCode(201);
    }
}
