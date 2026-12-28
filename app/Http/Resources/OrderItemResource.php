<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\OrderItem
 */
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_name' => $this->product_name,
            'variant_label' => $this->variant_label,
            'sku' => $this->sku,
            'unit_price' => (float) $this->unit_price,
            'quantity' => (int) $this->quantity,
            'line_total' => (float) $this->line_total,
            'image' => $this->whenLoaded('product', fn () => $this->product?->primaryImage?->path),
            'url' => $this->whenLoaded('product', fn () => $this->product === null
                ? null
                : route('shop.products.show', $this->product->slug)),
        ];
    }
}
