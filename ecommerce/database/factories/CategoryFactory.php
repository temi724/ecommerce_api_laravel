<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Category>
 */
class CategoryFactory extends Factory
{
        /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->words(2, true);

        return [
            'name' => ucwords($name),
            'slug' => Str::slug($name),
            'description' => fake()->sentence(10),
            'image' => 'https://via.placeholder.com/300x200?text=' . urlencode($name),
            'is_active' => fake()->boolean(90),
            'sort_order' => fake()->numberBetween(1, 100),
            'meta_data' => [
                'meta_title' => ucwords($name) . ' - ' . fake()->words(3, true),
                'meta_description' => fake()->sentence(15)
            ],
            'parent_id' => null // Will be set in seeder for subcategories
        ];
    }

    /**
     * Create an inactive category.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Create a subcategory with parent.
     */
    public function subcategory($parentId): static
    {
        return $this->state(fn (array $attributes) => [
            'parent_id' => $parentId,
        ]);
    }
}
