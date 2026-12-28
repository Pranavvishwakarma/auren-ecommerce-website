<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'label' => fake()->randomElement(['Home', 'Work', 'Office', 'Apartment']),
            'full_name' => fake()->name(),
            'phone' => fake()->numerify('+1-###-###-####'),
            'line1' => fake()->streetAddress(),
            'line2' => fake()->boolean(40) ? 'Apt '.fake()->numberBetween(1, 40) : null,
            'city' => fake()->city(),
            'state' => fake()->randomElement(['CA', 'NY', 'TX', 'WA', 'IL', 'FL', 'MA']),
            'postal_code' => fake()->postcode(),
            'country' => 'US',
            'is_default_shipping' => false,
            'is_default_billing' => false,
        ];
    }

    /**
     * Mark the address as the default shipping address.
     */
    public function defaultShipping(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_default_shipping' => true,
        ]);
    }

    /**
     * Mark the address as the default billing address.
     */
    public function defaultBilling(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_default_billing' => true,
        ]);
    }
}
