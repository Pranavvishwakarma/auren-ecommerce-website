<?php

namespace App\Http\Resources;

use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CartItem
 */
class CartItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $product = $this->product;

        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'variant_id' => $this->product_variant_id,
            'name' => $product?->name,
            'slug' => $product?->slug,
            'image' => $product?->primaryImage?->path,
            'variant_label' => $this->variant?->label(),
            'unit_price' => (float) $this->unit_price,
            'quantity' => $this->quantity,
            'line_total' => $this->lineTotal(),
            'available_stock' => (int) ($this->variant?->stock ?? $product?->stock ?? 0),
            'url' => $product !== null ? route('shop.products.show', $product->slug) : null,
        ];
    }
}
