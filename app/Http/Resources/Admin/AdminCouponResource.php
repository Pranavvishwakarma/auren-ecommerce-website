<?php

namespace App\Http\Resources\Admin;

use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Coupon
 */
class AdminCouponResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'description' => $this->description,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'value' => (float) $this->value,
            'min_subtotal' => $this->min_subtotal === null ? null : (float) $this->min_subtotal,
            'max_discount' => $this->max_discount === null ? null : (float) $this->max_discount,
            'usage_limit' => $this->usage_limit === null ? null : (int) $this->usage_limit,
            'per_user_limit' => $this->per_user_limit === null ? null : (int) $this->per_user_limit,
            'used_count' => (int) $this->used_count,
            'starts_at' => $this->starts_at?->toDateString(),
            'expires_at' => $this->expires_at?->toDateString(),
            'is_active' => (bool) $this->is_active,
            'is_currently_valid' => $this->isCurrentlyValid(),
        ];
    }
}
