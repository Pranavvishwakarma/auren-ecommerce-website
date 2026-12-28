<?php

namespace Database\Seeders;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    /**
     * @var array<int, array<string, mixed>>
     */
    private array $coupons = [
        [
            'code' => 'WELCOME10',
            'description' => 'Get 10% off your first order when you spend $50 or more.',
            'type' => CouponType::Percent,
            'value' => 10,
            'min_subtotal' => 50,
            'max_discount' => null,
            'usage_limit' => null,
            'per_user_limit' => 1,
            'starts_at' => null,
            'expires_at' => '+6 months',
            'is_active' => true,
        ],
        [
            'code' => 'AUREN25',
            'description' => 'Save $25 on orders over $150.',
            'type' => CouponType::Fixed,
            'value' => 25,
            'min_subtotal' => 150,
            'max_discount' => null,
            'usage_limit' => 500,
            'per_user_limit' => 2,
            'starts_at' => null,
            'expires_at' => '+3 months',
            'is_active' => true,
        ],
        [
            'code' => 'FREESHIP',
            'description' => 'Free priority shipping on any order.',
            'type' => CouponType::Fixed,
            'value' => 9.99,
            'min_subtotal' => null,
            'max_discount' => null,
            'usage_limit' => null,
            'per_user_limit' => 1,
            'starts_at' => null,
            'expires_at' => '+9 months',
            'is_active' => true,
        ],
        [
            'code' => 'VIP20',
            'description' => 'VIP members enjoy 20% off orders over $300, capped at $120.',
            'type' => CouponType::Percent,
            'value' => 20,
            'min_subtotal' => 300,
            'max_discount' => 120,
            'usage_limit' => 200,
            'per_user_limit' => 3,
            'starts_at' => null,
            'expires_at' => '+2 months',
            'is_active' => true,
        ],
        [
            'code' => 'FLASH15',
            'description' => 'Flash sale: 15% off everything this week only.',
            'type' => CouponType::Percent,
            'value' => 15,
            'min_subtotal' => 75,
            'max_discount' => 90,
            'usage_limit' => 1000,
            'per_user_limit' => 1,
            'starts_at' => '-3 days',
            'expires_at' => '+7 days',
            'is_active' => true,
        ],
    ];

    public function run(): void
    {
        foreach ($this->coupons as $coupon) {
            Coupon::updateOrCreate(
                ['code' => $coupon['code']],
                [
                    'description' => $coupon['description'],
                    'type' => $coupon['type'],
                    'value' => $coupon['value'],
                    'min_subtotal' => $coupon['min_subtotal'],
                    'max_discount' => $coupon['max_discount'],
                    'usage_limit' => $coupon['usage_limit'],
                    'per_user_limit' => $coupon['per_user_limit'],
                    'used_count' => 0,
                    'starts_at' => $coupon['starts_at'] !== null ? now()->modify($coupon['starts_at']) : null,
                    'expires_at' => $coupon['expires_at'] !== null ? now()->modify($coupon['expires_at']) : null,
                    'is_active' => $coupon['is_active'],
                ],
            );
        }

        $this->command->info('Seeded '.count($this->coupons).' coupons.');
    }
}
