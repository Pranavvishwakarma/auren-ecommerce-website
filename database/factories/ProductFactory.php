<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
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
        $name = Str::title(fake()->unique()->words(3, true));
        $price = fake()->randomFloat(2, 19, 1999);

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'sku' => strtoupper(fake()->unique()->bothify('AUR-???-####')),
            'short_description' => fake()->sentence(12),
            'description' => fake()->paragraphs(3, true),
            'price' => $price,
            'compare_at_price' => null,
            'currency' => 'USD',
            'stock' => fake()->numberBetween(8, 250),
            'low_stock_threshold' => 5,
            'is_active' => true,
            'is_featured' => false,
            'is_new_arrival' => fake()->boolean(30),
            'is_best_seller' => fake()->boolean(20),
            'rating_avg' => 0,
            'rating_count' => 0,
            'meta_title' => $name.' | AUREN',
            'meta_description' => fake()->sentence(16),
            'published_at' => fake()->dateTimeBetween('-6 months', 'now'),
        ];
    }

    /**
     * Mark the product as featured on the storefront.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
        ]);
    }

    /**
     * Mark the product as out of stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => 0,
        ]);
    }

    /**
     * Put the product on sale with a compare-at price above the selling price.
     */
    public function onSale(): static
    {
        return $this->state(function (array $attributes): array {
            $price = $attributes['price'] ?? fake()->randomFloat(2, 19, 1999);

            return [
                'price' => $price,
                'compare_at_price' => round($price * fake()->randomFloat(2, 1.15, 1.6), 2),
            ];
        });
    }

    /**
     * Leave only a small amount of stock remaining.
     */
    public function lowStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => fake()->numberBetween(1, 5),
            'low_stock_threshold' => 5,
        ]);
    }

    /**
     * Hide the product from the storefront.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
