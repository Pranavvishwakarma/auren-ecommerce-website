<?php

namespace App\Http\Resources\Admin;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class AdminProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', fn (): ?array => $this->category === null ? null : [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ]),
            'short_description' => $this->short_description,
            'description' => $this->description,
            'price' => (float) $this->price,
            'compare_at_price' => $this->compare_at_price === null ? null : (float) $this->compare_at_price,
            'currency' => $this->currency,
            'discount_percent' => $this->discountPercent(),
            'stock' => (int) $this->stock,
            'low_stock_threshold' => (int) $this->low_stock_threshold,
            'is_in_stock' => $this->isInStock(),
            'is_low_stock' => $this->isLowStock(),
            'is_active' => (bool) $this->is_active,
            'is_featured' => (bool) $this->is_featured,
            'is_new_arrival' => (bool) $this->is_new_arrival,
            'is_best_seller' => (bool) $this->is_best_seller,
            'rating_avg' => (float) $this->rating_avg,
            'rating_count' => (int) $this->rating_count,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'published_at' => $this->published_at?->toDateString(),
            'image' => $this->primaryImage?->path,
            'images' => $this->whenLoaded('images', fn (): array => $this->images->map(fn ($image): array => [
                'id' => $image->id,
                'path' => $image->path,
                'alt' => $image->alt,
                'is_primary' => (bool) $image->is_primary,
            ])->all()),
            'variants' => $this->whenLoaded('variants', fn (): array => $this->variants->map(fn ($variant): array => [
                'id' => $variant->id,
                'attribute' => $variant->attribute,
                'value' => $variant->value,
                'sku' => $variant->sku,
                'price' => $variant->price === null ? null : (float) $variant->price,
                'stock' => (int) $variant->stock,
                'is_active' => (bool) $variant->is_active,
            ])->all()),
            'created_at' => $this->created_at?->toDateString(),
            'edit_url' => route('admin.products.edit', $this->slug),
        ];
    }
}
