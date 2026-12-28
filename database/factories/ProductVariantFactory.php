<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $attribute = fake()->randomElement(['Color', 'Storage', 'Size']);

        return [
            'product_id' => Product::factory(),
            'attribute' => $attribute,
            'value' => fake()->unique()->word(),
            'sku' => strtoupper(fake()->unique()->bothify('AUR-VAR-####')),
            'price' => null,
            'stock' => fake()->numberBetween(0, 120),
            'position' => 0,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the variant is out of stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => 0,
        ]);
    }

    /**
     * Indicate that the variant overrides the base product price.
     */
    public function withPrice(float $price): static
    {
        return $this->state(fn (array $attributes) => [
            'price' => $price,
        ]);
    }

    /**
     * Assign the variant to an existing product and keep its SKU derived from the product.
     */
    public function forProduct(Product $product): static
    {
        return $this->state(fn (array $attributes) => [
            'product_id' => $product->id,
            'sku' => Str::upper($product->sku.'-'.Str::random(4)),
        ]);
    }
}
