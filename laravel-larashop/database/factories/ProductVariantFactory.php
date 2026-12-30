<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => strtoupper(fake()->unique()->bothify('VAR-####-??')),
            'options' => [['name' => 'Ukuran', 'value' => strtoupper(fake()->unique()->bothify('?##'))]],
            'price' => fake()->numberBetween(15, 900) * 1000,
            'stock' => fake()->numberBetween(1, 40),
            'weight' => fake()->numberBetween(100, 3000),
            'is_active' => true,
        ];
    }

    /**
     * Harga, stok, dan pilihan produk induknya ikut diringkas.
     */
    public function configure(): static
    {
        return $this->afterCreating(fn (ProductVariant $variant) => $variant->product->syncVariants());
    }

    public function options(string ...$options): static
    {
        return $this->state(fn (array $attributes) => [
            'options' => collect($options)->map(fn (string $value, string $name) => ['name' => $name, 'value' => $value])->values()->all(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
