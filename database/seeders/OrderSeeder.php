<?php

namespace Database\Seeders;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OrderSeeder extends Seeder
{
    /**
     * Sales tax applied to the discounted subtotal.
     */
    private const TAX_RATE = 0.08;

    public function run(): void
    {
        $products = Product::with('variants')->get();
        $customers = User::where('role', UserRole::Customer)->get();
        $coupons = Coupon::where('is_active', true)->get();

        if ($products->isEmpty()) {
            $this->command->warn('No products available; skipping order seeding.');

            return;
        }

        $statusPool = [
            OrderStatus::Pending,
            OrderStatus::Pending,
            OrderStatus::Processing,
            OrderStatus::Processing,
            OrderStatus::Shipped,
            OrderStatus::Delivered,
            OrderStatus::Delivered,
            OrderStatus::Cancelled,
        ];

        $total = 18;

        for ($i = 1; $i <= $total; $i++) {
            $isGuest = $i % 7 === 0;
            $user = $isGuest || $customers->isEmpty() ? null : $customers->random();

            $deliveryMethod = fake()->randomElement([DeliveryMethod::Standard, DeliveryMethod::Standard, DeliveryMethod::Express]);
            $status = fake()->randomElement($statusPool);
            $paymentStatus = $this->paymentStatusFor($status);

            $itemsData = [];
            $subtotal = 0.0;

            $itemCount = min(fake()->numberBetween(1, 4), $products->count());
            foreach ($products->random($itemCount) as $product) {
                $variant = $product->variants->isNotEmpty() && fake()->boolean(60) ? $product->variants->random() : null;
                $unitPrice = $variant?->price !== null ? (float) $variant->price : (float) $product->price;
                $quantity = fake()->numberBetween(1, 3);
                $lineTotal = round($unitPrice * $quantity, 2);
                $subtotal += $lineTotal;

                $itemsData[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'unit_price' => $unitPrice,
                    'quantity' => $quantity,
                    'line_total' => $lineTotal,
                ];
            }

            $subtotal = round($subtotal, 2);

            $coupon = null;
            $discount = 0.0;
            if ($coupons->isNotEmpty() && fake()->boolean(30)) {
                $coupon = $coupons->random();
                $discount = $coupon->discountFor($subtotal);
            }

            $shipping = $deliveryMethod->fee();
            $tax = round(($subtotal - $discount) * self::TAX_RATE, 2);
            $grandTotal = round($subtotal - $discount + $shipping + $tax, 2);

            $address = $this->addressSnapshotFor($user);
            $placedAt = fake()->dateTimeBetween('-8 months', 'now');

            $order = Order::create([
                'number' => 'AUR-'.now()->format('Y').'-'.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'user_id' => $user?->id,
                'coupon_id' => $coupon?->id,
                'status' => $status,
                'payment_status' => $paymentStatus,
                'customer_name' => $user?->name ?? fake()->name(),
                'customer_email' => $user?->email ?? fake()->safeEmail(),
                'customer_phone' => fake()->numerify('+1-###-###-####'),
                'shipping_address' => $address,
                'billing_address' => $address,
                'delivery_method' => $deliveryMethod->value,
                'subtotal' => $subtotal,
                'discount_total' => $discount,
                'shipping_total' => $shipping,
                'tax_total' => $tax,
                'grand_total' => $grandTotal,
                'currency' => 'USD',
                'coupon_code' => $coupon?->code,
                'notes' => null,
                'placed_at' => $placedAt,
            ]);

            foreach ($itemsData as $item) {
                $order->items()->create([
                    'product_id' => $item['product']->id,
                    'product_variant_id' => $item['variant']?->id,
                    'product_name' => $item['product']->name,
                    'variant_label' => $item['variant']?->label(),
                    'sku' => $item['variant']?->sku ?? $item['product']->sku,
                    'unit_price' => $item['unit_price'],
                    'quantity' => $item['quantity'],
                    'line_total' => $item['line_total'],
                ]);
            }

            Payment::create([
                'order_id' => $order->id,
                'method' => fake()->randomElement([PaymentMethod::Cod, PaymentMethod::Card]),
                'status' => $paymentStatus,
                'amount' => $grandTotal,
                'transaction_reference' => strtoupper(Str::random(14)),
                'payload' => ['reference' => strtoupper(Str::random(10))],
                'paid_at' => $paymentStatus === PaymentStatus::Paid ? $order->placed_at : null,
            ]);

            if ($coupon !== null) {
                CouponUsage::create([
                    'coupon_id' => $coupon->id,
                    'user_id' => $user?->id,
                    'order_id' => $order->id,
                    'used_at' => $order->placed_at,
                ]);

                $coupon->increment('used_count');
            }
        }

        $this->command->info("Seeded {$total} orders with items and payments.");
    }

    private function paymentStatusFor(OrderStatus $status): PaymentStatus
    {
        return match ($status) {
            OrderStatus::Delivered, OrderStatus::Shipped, OrderStatus::Processing => PaymentStatus::Paid,
            OrderStatus::Cancelled, OrderStatus::Refunded => PaymentStatus::Refunded,
            default => PaymentStatus::Pending,
        };
    }

    /**
     * Build a shipping address snapshot, preferring the customer's saved address.
     *
     * @return array<string, string|null>
     */
    private function addressSnapshotFor(?User $user): array
    {
        $address = $user?->addresses()->where('is_default_shipping', true)->first()
            ?? $user?->addresses()->first();

        if ($address !== null) {
            return $address->toSnapshot();
        }

        return [
            'full_name' => fake()->name(),
            'phone' => fake()->numerify('+1-###-###-####'),
            'line1' => fake()->streetAddress(),
            'line2' => fake()->boolean(30) ? 'Apt '.fake()->numberBetween(1, 40) : null,
            'city' => fake()->city(),
            'state' => fake()->randomElement(['CA', 'NY', 'TX', 'WA', 'IL', 'FL', 'MA']),
            'postal_code' => fake()->postcode(),
            'country' => 'US',
        ];
    }
}
