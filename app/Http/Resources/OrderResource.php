<?php

namespace App\Http\Resources;

use App\Enums\DeliveryMethod;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_status' => $this->payment_status->value,
            'payment_status_label' => $this->payment_status->label(),
            'customer_name' => $this->customer_name,
            'customer_email' => $this->customer_email,
            'customer_phone' => $this->customer_phone,
            'shipping_address' => $this->shipping_address,
            'billing_address' => $this->billing_address,
            'delivery_method' => $this->delivery_method,
            'delivery_label' => DeliveryMethod::tryFrom((string) $this->delivery_method)?->label(),
            'subtotal' => (float) $this->subtotal,
            'discount_total' => (float) $this->discount_total,
            'shipping_total' => (float) $this->shipping_total,
            'tax_total' => (float) $this->tax_total,
            'grand_total' => (float) $this->grand_total,
            'currency' => $this->currency,
            'coupon_code' => $this->coupon_code,
            'notes' => $this->notes,
            'is_cancellable' => $this->isCancellable(),
            'placed_at' => $this->placed_at?->toIso8601String(),
            'placed_at_human' => $this->placed_at?->diffForHumans(),
            'items_count' => $this->whenCounted('items', fn (int $count): int => $count),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'url' => route('account.orders.show', $this->number),
        ];
    }
}
