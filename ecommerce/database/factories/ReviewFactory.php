<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Review>
 */
class ReviewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $rating = fake()->numberBetween(1, 5);

        return [
            'user_id' => User::factory(),
            'product_id' => Product::factory(),
            'rating' => $rating,
            'comment' => fake()->paragraphs(2, true),
            'is_verified_purchase' => fake()->boolean(60),
            'is_approved' => fake()->boolean(85),
            'images' => fake()->boolean(30) ? [
                'storage/reviews/review1.jpg',
                'storage/reviews/review2.jpg'
            ] : []
        ];
    }

    /**
     * Create an approved review.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_approved' => true,
            'is_verified_purchase' => true
        ]);
    }

    /**
     * Create a pending review.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_approved' => false
        ]);
    }

    /**
     * Create a rejected review.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_approved' => false
        ]);
    }

    /**
     * Create a high rating review.
     */
    public function highRating(): static
    {
        return $this->state(fn (array $attributes) => [
            'rating' => fake()->numberBetween(4, 5),
            'is_approved' => true
        ]);
    }

    /**
     * Create a low rating review.
     */
    public function lowRating(): static
    {
        return $this->state(fn (array $attributes) => [
            'rating' => fake()->numberBetween(1, 2),
            'is_approved' => true
        ]);
    }

    /**
     * Create a verified purchase review.
     */
    public function verifiedPurchase(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_verified_purchase' => true,
            'is_approved' => true
        ]);
    }

    /**
     * Create a review with images.
     */
    public function withImages(): static
    {
        return $this->state(fn (array $attributes) => [
            'images' => [
                'storage/reviews/review_' . fake()->uuid() . '.jpg',
                'storage/reviews/review_' . fake()->uuid() . '.jpg',
                'storage/reviews/review_' . fake()->uuid() . '.jpg'
            ]
        ]);
    }
}
