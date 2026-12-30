<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\ReviewPhoto;
use App\Services\SmallPhoto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Foto ulasan contoh memakai foto produknya sendiri. Dua yang terbaru dibiarkan menunggu persetujuan petugas.
 */
class ReviewPhotoSeeder extends Seeder
{
    private const TOTAL = 8;

    private const WAITING = 2;

    public function run(): void
    {
        $reviews = Review::approved()
            ->where('rating', '>=', 4)
            ->whereRelation('product', 'is_active', true)
            ->with('product')
            ->latest()
            ->latest('id')
            ->take(self::TOTAL)
            ->get();

        foreach ($reviews as $index => $review) {
            $photo = $review->photos()->create([
                'path' => ReviewPhoto::FOLDER.'/contoh-ulasan-'.($index + 1).'.webp',
                'is_approved' => $index >= self::WAITING,
            ]);
            $original = app()->runningUnitTests() ? null : Storage::disk('public')->get((string) $review->product->thumbnail);

            if ($original && $contents = SmallPhoto::redraw($original, 800)) {
                Storage::disk($photo->disk())->put($photo->path, $contents);
            }
        }
    }
}
