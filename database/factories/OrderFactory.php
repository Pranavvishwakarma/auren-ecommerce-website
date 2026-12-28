<?php

namespace Database\Factories;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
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
        $deliveryMethod = DeliveryMethod::Standard;
        $subtotal = fake()->randomFloat(2, 40, 2500);
        $discount = 0.0;
        $shipping = $deliveryMethod->fee();
        $tax = round($subtotal * 0.08, 2);

        return [
            'number' => $this->orderNumber(),
            'user_id' => User::factory(),
            'coupon_id' => null,
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'customer_phone' => fake()->numerify('+1-###-###-####'),
            'shipping_address' => $this->addressSnapshot(),
            'billing_address' => $this->addressSnapshot(),
            'delivery_method' => $deliveryMethod->value,
            'subtotal' => $subtotal,
            'discount_total' => $discount,
            'shipping_total' => $shipping,
            'tax_total' => $tax,
            'grand_total' => round($subtotal + $shipping + $tax - $discount, 2),
            'currency' => 'USD',
            'coupon_code' => null,
            'notes' => null,
            'placed_at' => fake()->dateTimeBetween('-8 months', 'now'),
        ];
    }

    /**
     * Mark the order as pending payment/processing.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
        ]);
    }

    /**
     * Mark the order as paid and delivered.
     */
    public function delivered(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Delivered,
            'payment_status' => PaymentStatus::Paid,
        ]);
    }

    /**
     * Assign the order to a guest (no user account).
     */
    public function guest(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => null,
        ]);
    }

    /**
     * Build a realistic order number such as AUR-2026-000123.
     */
    private function orderNumber(): string
    {
        $sequence = str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT);

        return 'AUR-'.now()->format('Y').'-'.$sequence;
    }

    /**
     * Build an address snapshot array matching Address::toSnapshot().
     *
     * @return array<string, string|null>
     */
    private function addressSnapshot(): array
    {
        return [
            'full_name' => fake()->name(),
            'phone' => fake()->numerify('+1-###-###-####'),
            'line1' => fake()->streetAddress(),
            'line2' => fake()->boolean(30) ? 'Apt '.fake()->numberBetween(1, 40) : null,
            'city' => fake()->city(),
            'state' => fake()->randomElement(['CA', 'NY', 'TX', 'WA', 'IL', 'FL', 'MA']),
            'postal_code' => fake()->postcode(),
            'country' => 'US',
        ];
    }
}
