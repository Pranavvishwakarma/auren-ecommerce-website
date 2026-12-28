<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * @mixin \App\Models\Product
 */
class ProductDetailResource extends ProductResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'description' => $this->description,
            'sku' => $this->sku,
            'stock' => (int) $this->stock,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'gallery' => $this->images->map(fn ($image): array => [
                'path' => $image->path,
                'alt' => $image->alt,
            ])->all(),
            'variants' => $this->variants->map(fn ($variant): array => [
                'id' => $variant->id,
                'attribute' => $variant->attribute,
                'value' => $variant->value,
                'sku' => $variant->sku,
                'price' => (float) $variant->effectivePrice(),
                'is_in_stock' => $variant->isInStock(),
            ])->all(),
        ];
    }
}
