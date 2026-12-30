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
            $this->attach($review, $index + 1, $index >= self::WAITING);
        }
    }

    public function attach(Review $review, int|string $number, bool $isApproved): void
    {
        $photo = $review->photos()->create([
            'path' => ReviewPhoto::FOLDER."/contoh-ulasan-{$number}.webp",
            'is_approved' => $isApproved,
        ]);
        $original = app()->runningUnitTests() ? null : Storage::disk('public')->get((string) $review->product->thumbnail);

        if ($original && $contents = SmallPhoto::redraw($original, 800)) {
            Storage::disk($photo->disk())->put($photo->path, $contents);
        }
    }
}
