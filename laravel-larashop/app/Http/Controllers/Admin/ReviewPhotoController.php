<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReviewPhoto;
use App\Services\ReviewPhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReviewPhotoController extends Controller
{
    public function __construct(protected ReviewPhotoService $photos) {}

    public function show(ReviewPhoto $photo): StreamedResponse
    {
        Gate::authorize('update', $photo->review);

        return $photo->response();
    }

    public function approve(ReviewPhoto $photo): RedirectResponse
    {
        Gate::authorize('update', $photo->review);

        try {
            $this->photos->approve($photo);
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Foto ulasan ditampilkan di toko.');
    }

    public function destroy(ReviewPhoto $photo): RedirectResponse
    {
        Gate::authorize('delete', $photo->review);

        $this->photos->delete($photo);

        return back()->with('success', 'Foto ulasan dihapus.');
    }
}
