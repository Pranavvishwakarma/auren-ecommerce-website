<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductImage;
use Database\Factories\Concerns\GeneratesImageUrls;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductImage>
 */
class ProductImageFactory extends Factory
{
    use GeneratesImageUrls;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $prompt = 'studio product photo on a soft grey seamless background, diffused light, high detail';

        return [
            'product_id' => Product::factory(),
            'path' => $this->imageUrl($prompt),
            'alt' => fake()->sentence(6),
            'position' => 0,
            'is_primary' => false,
        ];
    }

    /**
     * Mark the image as the product's primary/thumbnail image.
     */
    public function primary(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_primary' => true,
        ]);
    }
}
