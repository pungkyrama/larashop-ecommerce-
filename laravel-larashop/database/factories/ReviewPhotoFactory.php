<?php

namespace Database\Factories;

use App\Models\Review;
use App\Models\ReviewPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Hanya barisnya. Berkasnya ditulis pemanggil jika diperlukan.
 *
 * @extends Factory<ReviewPhoto>
 */
class ReviewPhotoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'review_id' => Review::factory(),
            'path' => ReviewPhoto::FOLDER.'/'.fake()->uuid().'.webp',
            'is_approved' => false,
        ];
    }

    public function approved(): static
    {
        return $this->state(['is_approved' => true]);
    }
}
