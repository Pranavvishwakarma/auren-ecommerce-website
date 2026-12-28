<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $method = fake()->randomElement([PaymentMethod::Cod, PaymentMethod::Card]);

        return [
            'order_id' => Order::factory(),
            'method' => $method,
            'status' => PaymentStatus::Pending,
            'amount' => fake()->randomFloat(2, 40, 2500),
            'transaction_reference' => Str::upper(Str::random(14)),
            'payload' => [
                'gateway' => $method === PaymentMethod::Card ? 'stripe' : 'manual',
                'reference' => Str::upper(Str::random(10)),
            ],
            'paid_at' => null,
        ];
    }

    /**
     * Mark the payment as successfully paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Paid,
            'paid_at' => fake()->dateTimeBetween('-8 months', 'now'),
        ]);
    }

    /**
     * Use cash on delivery.
     */
    public function cod(): static
    {
        return $this->state(fn (array $attributes) => [
            'method' => PaymentMethod::Cod,
        ]);
    }

    /**
     * Use a card payment.
     */
    public function card(): static
    {
        return $this->state(fn (array $attributes) => [
            'method' => PaymentMethod::Card,
        ]);
    }

    /**
     * Mark the payment as failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Failed,
        ]);
    }
}
