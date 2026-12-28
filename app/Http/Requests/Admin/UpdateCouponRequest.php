<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class UpdateCouponRequest extends StoreCouponRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $coupon = $this->route('coupon');

        return [
            ...parent::rules(),
            'code' => ['required', 'string', 'max:60', Rule::unique('coupons', 'code')->ignore($coupon)],
        ];
    }
}
