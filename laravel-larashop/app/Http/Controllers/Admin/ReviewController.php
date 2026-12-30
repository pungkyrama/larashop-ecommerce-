<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ReviewPhotoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $reviews = Review::with(['user', 'product', 'photos'])
            ->when($request->rating, fn ($query, $rating) => $query->where('rating', $rating))
            ->when($request->filled('approved'), fn ($query) => $query->where('is_approved', $request->boolean('approved')))
            ->when($request->boolean('waiting'), fn ($query) => $query->whereHas('photos', fn ($photos) => $photos->waiting()))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.reviews.index', compact('reviews'));
    }

    public function toggle(Review $review)
    {
        Gate::authorize('update', $review);

        $review->update(['is_approved' => ! $review->is_approved]);

        return back()->with('success', $review->is_approved ? 'Ulasan ditampilkan.' : 'Ulasan disembunyikan.');
    }

    public function destroy(Review $review, ReviewPhotoService $photos)
    {
        Gate::authorize('delete', $review);

        $files = $review->photos;
        $review->delete();
        $photos->deleteFiles($files);

        return back()->with('success', 'Ulasan berhasil dihapus.');
    }
}
