<?php

namespace Database\Factories;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('AUREN-####')),
            'description' => fake()->sentence(6),
            'type' => CouponType::Fixed,
            'value' => fake()->randomFloat(2, 5, 100),
            'min_subtotal' => null,
            'max_discount' => null,
            'usage_limit' => null,
            'per_user_limit' => null,
            'used_count' => 0,
            'starts_at' => null,
            'expires_at' => null,
            'is_active' => true,
        ];
    }

    /**
     * Configure the coupon as a percentage discount.
     */
    public function percent(float $percentage = 15): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => CouponType::Percent,
            'value' => $percentage,
        ]);
    }

    /**
     * Configure the coupon as a fixed amount discount.
     */
    public function fixed(float $amount = 25): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => CouponType::Fixed,
            'value' => $amount,
        ]);
    }

    /**
     * Indicate that the coupon has expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_at' => now()->subMonths(3),
            'expires_at' => now()->subDay(),
            'is_active' => false,
        ]);
    }

    /**
     * Override the coupon code.
     */
    public function withCode(string $code): static
    {
        return $this->state(fn (array $attributes) => [
            'code' => Str::upper($code),
        ]);
    }
}
