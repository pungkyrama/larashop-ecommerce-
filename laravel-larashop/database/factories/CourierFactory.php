<?php

namespace Database\Factories;

use App\Models\Courier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Courier>
 */
class CourierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'code' => fake()->unique()->slug(2),
            'service' => fake()->randomElement(['REG', 'YES', 'EZ', 'ECO']),
            'cost' => fake()->numberBetween(8, 30) * 1000,
            'estimate' => fake()->numberBetween(1, 3).'-'.fake()->numberBetween(4, 6).' hari',
            'is_active' => true,
        ];
    }
}
