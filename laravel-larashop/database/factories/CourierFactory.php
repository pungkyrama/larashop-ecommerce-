<?php

namespace Database\Factories;

use App\Enums\ShippingZone;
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
            'rates' => self::flat(fake()->numberBetween(8, 30) * 1000),
            'is_active' => true,
        ];
    }

    /**
     * Tarif yang sama untuk semua wilayah.
     *
     * @return array<string, array{cost:int, estimate:string}>
     */
    public static function flat(int $cost, string $estimate = '2-4 hari'): array
    {
        return array_fill_keys(array_column(ShippingZone::cases(), 'value'), compact('cost', 'estimate'));
    }
}
