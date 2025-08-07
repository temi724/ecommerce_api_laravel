<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->words(3, true);
        $price = fake()->randomFloat(2, 10, 1000);

        return [
            'name' => ucwords($name),
            'slug' => Str::slug($name) . '-' . fake()->unique()->numberBetween(1000, 9999),
            'description' => fake()->paragraphs(3, true),
            'short_description' => fake()->sentence(15),
            'sku' => 'SKU-' . fake()->unique()->bothify('??####'),
            'price' => $price,
            'compare_price' => fake()->boolean(30) ? fake()->randomFloat(2, $price * 1.1, $price * 2) : null,
            'cost_price' => fake()->randomFloat(2, $price * 0.3, $price * 0.7),
            'stock_quantity' => fake()->numberBetween(0, 100),
            'min_stock_level' => fake()->numberBetween(1, 10),
            'track_inventory' => fake()->boolean(80),
            'status' => fake()->randomElement(['active', 'inactive', 'out_of_stock']),
            'is_featured' => fake()->boolean(20),
            'is_digital' => fake()->boolean(10),
            'weight' => fake()->randomFloat(2, 0.1, 10),
            'dimensions' => fake()->numberBetween(1, 50) . 'x' . fake()->numberBetween(1, 50) . 'x' . fake()->numberBetween(1, 50),
            'brand' => fake()->company(),
            'attributes' => [
                'color' => fake()->colorName(),
                'material' => fake()->randomElement(['plastic', 'metal', 'wood', 'fabric', 'glass'])
            ],
            'images' => [
                'https://via.placeholder.com/600x400?text=Image1',
                'https://via.placeholder.com/600x400?text=Image2'
            ],
            'meta_data' => [
                'meta_title' => ucwords($name),
                'meta_description' => fake()->sentence(20)
            ],
            'view_count' => fake()->numberBetween(0, 1000),
            'average_rating' => fake()->randomFloat(2, 0, 5),
            'review_count' => fake()->numberBetween(0, 50)
        ];
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
            'status' => 'active'
        ]);
    }

    public function onSale(): static
    {
        return $this->state(function (array $attributes) {
            $originalPrice = $attributes['price'] ?? fake()->randomFloat(2, 50, 500);
            $salePrice = $originalPrice * fake()->randomFloat(2, 0.7, 0.9); // 10-30% off

            return [
                'price' => $salePrice,
                'compare_price' => $originalPrice,
                'status' => 'active'
            ];
        });
    }

    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock_quantity' => 0,
            'status' => 'out_of_stock'
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive'
        ]);
    }
}
