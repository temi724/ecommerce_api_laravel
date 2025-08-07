<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 50, 1000);
        $taxRate = 0.10;
        $taxAmount = $subtotal * $taxRate;
        $shippingAmount = $subtotal > 100 ? 0 : 15;
        $totalAmount = $subtotal + $taxAmount + $shippingAmount;

        return [
            'user_id' => User::factory(),
            'order_number' => 'ORD-' . fake()->unique()->bothify('####-####'),
            'status' => fake()->randomElement(['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled']),
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'shipping_amount' => $shippingAmount,
            'total_amount' => $totalAmount,
            'currency' => 'USD',
            'payment_status' => fake()->randomElement(['pending', 'paid', 'failed', 'refunded']),
            'payment_method' => fake()->randomElement(['cash_on_delivery', 'credit_card', 'paypal', 'stripe']),
            'shipping_address' => [
                'name' => fake()->name(),
                'phone' => fake()->phoneNumber(),
                'address_line_1' => fake()->streetAddress(),
                'address_line_2' => fake()->secondaryAddress(),
                'city' => fake()->city(),
                'state' => fake()->state(),
                'postal_code' => fake()->postcode(),
                'country' => fake()->country()
            ],
            'billing_address' => [
                'name' => fake()->name(),
                'phone' => fake()->phoneNumber(),
                'address_line_1' => fake()->streetAddress(),
                'address_line_2' => fake()->secondaryAddress(),
                'city' => fake()->city(),
                'state' => fake()->state(),
                'postal_code' => fake()->postcode(),
                'country' => fake()->country()
            ],
            'notes' => fake()->optional()->sentence(),
            'tracking_number' => fake()->optional()->bothify('TRK####????'),
            'shipped_at' => null,
            'delivered_at' => null
        ];
    }

    /**
     * Create a pending order.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'payment_status' => 'pending'
        ]);
    }

    /**
     * Create a completed order.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'delivered',
            'payment_status' => 'paid',
            'shipped_at' => fake()->dateTimeBetween('-7 days', '-3 days'),
            'delivered_at' => fake()->dateTimeBetween('-3 days', 'now'),
            'tracking_number' => fake()->bothify('TRK####????')
        ]);
    }

    /**
     * Create a shipped order.
     */
    public function shipped(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'shipped',
            'payment_status' => 'paid',
            'shipped_at' => fake()->dateTimeBetween('-5 days', 'now'),
            'tracking_number' => fake()->bothify('TRK####????')
        ]);
    }

    /**
     * Create a cancelled order.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
            'payment_status' => 'refunded'
        ]);
    }
}
