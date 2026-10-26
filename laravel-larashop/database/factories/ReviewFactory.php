<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'product_id' => Product::factory(),
            'rating' => fake()->randomElement([3, 4, 4, 5, 5, 5]),
            'comment' => fake()->randomElement([
                'Barang sesuai deskripsi, pengiriman cepat!',
                'Kualitas bagus untuk harga segini. Recommended.',
                'Packing rapi dan aman, seller responsif.',
                'Lumayan, sesuai ekspektasi.',
                'Mantap, bakal order lagi.',
            ]),
            'is_approved' => true,
        ];
    }
}
