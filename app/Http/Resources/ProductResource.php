<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Product
 */
class ProductResource extends JsonResource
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
            'short_description' => $this->short_description,
            'price' => (float) $this->price,
            'compare_at_price' => $this->compare_at_price === null ? null : (float) $this->compare_at_price,
            'currency' => $this->currency,
            'discount_percent' => $this->discountPercent(),
            'rating_avg' => (float) $this->rating_avg,
            'rating_count' => $this->rating_count,
            'is_in_stock' => $this->isInStock(),
            'is_low_stock' => $this->isLowStock(),
            'is_new_arrival' => (bool) $this->is_new_arrival,
            'is_best_seller' => (bool) $this->is_best_seller,
            'image' => $this->primaryImage?->path,
            'category' => $this->whenLoaded('category', fn (): ?array => $this->category === null ? null : [
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ]),
            'url' => route('shop.products.show', $this->slug),
        ];
    }
}
