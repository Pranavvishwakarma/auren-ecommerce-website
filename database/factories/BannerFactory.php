<?php

namespace Database\Factories;

use App\Models\Banner;
use Database\Factories\Concerns\GeneratesImageUrls;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    use GeneratesImageUrls;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->words(3, true);
        $prompt = "wide hero banner featuring {$title}, soft studio light, space for text";

        return [
            'title' => ucfirst($title),
            'subtitle' => fake()->sentence(8),
            'image' => $this->imageUrl($prompt, 'landscape_16_9'),
            'link_url' => '/shop',
            'cta_label' => fake()->randomElement(['Shop now', 'Explore', 'Discover', 'View deals']),
            'placement' => 'home_hero',
            'position' => 0,
            'is_active' => true,
            'starts_at' => null,
            'ends_at' => null,
        ];
    }

    /**
     * Place the banner in the home hero slot.
     */
    public function hero(): static
    {
        return $this->state(fn (array $attributes) => [
            'placement' => 'home_hero',
        ]);
    }

    /**
     * Place the banner in the home promo slot.
     */
    public function promo(): static
    {
        return $this->state(fn (array $attributes) => [
            'placement' => 'home_promo',
        ]);
    }

    /**
     * Hide the banner from the storefront.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
