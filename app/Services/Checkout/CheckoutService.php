<?php

namespace App\Services\Checkout;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    /**
     * Sales tax applied to the discounted subtotal. Kept server-side so the
     * client can never dictate the amount charged.
     */
    public const TAX_RATE = 0.08;

    public function __construct(private readonly CartService $cart) {}

    public function currentCart(): ?Cart
    {
        return $this->cart->current();
    }

    /**
     * Validate and attach a coupon to the cart.
     */
    public function applyCoupon(Cart $cart, string $code): Coupon
    {
        $coupon = Coupon::query()->where('code', strtoupper(trim($code)))->first();

        if ($coupon === null || ! $coupon->isCurrentlyValid()) {
            throw ValidationException::withMessages(['code' => 'This coupon code is not valid.']);
        }

        $subtotal = $this->subtotal($cart);

        if ($coupon->min_subtotal !== null && $subtotal < (float) $coupon->min_subtotal) {
            throw ValidationException::withMessages([
                'code' => 'Your bag does not meet the minimum spend for this coupon.',
            ]);
        }

        if (! $this->withinPerUserLimit($cart, $coupon)) {
            throw ValidationException::withMessages(['code' => 'You have already used this coupon.']);
        }

        $cart->update(['coupon_id' => $coupon->id]);

        return $coupon;
    }

    public function removeCoupon(Cart $cart): void
    {
        $cart->update(['coupon_id' => null]);
    }

    /**
     * Compute the authoritative order totals for a cart and delivery method.
     *
     * @return array{subtotal: float, discount: float, shipping: float, tax: float, grand_total: float, coupon_code: string|null}
     */
    public function totals(Cart $cart, DeliveryMethod $delivery): array
    {
        $cart->loadMissing(['items', 'coupon']);

        $subtotal = $this->subtotal($cart);
        $coupon = $cart->coupon;

        $discount = $coupon !== null && $coupon->isCurrentlyValid()
            ? $coupon->discountFor($subtotal)
            : 0.0;

        $shipping = $delivery->fee();
        $taxable = max($subtotal - $discount, 0.0);
        $tax = round($taxable * self::TAX_RATE, 2);

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => $shipping,
            'tax' => $tax,
            'grand_total' => round(max($subtotal - $discount + $shipping + $tax, 0.0), 2),
            'coupon_code' => $coupon?->code,
        ];
    }

    /**
     * Create an order from the user's cart inside a single transaction, guarding
     * and decrementing stock so concurrent checkouts can never oversell.
     *
     * @param  array{name: string, email: string, phone: string|null}  $customer
     * @param  array<string, string|null>  $shipping
     */
    public function placeOrder(
        User $user,
        array $customer,
        array $shipping,
        DeliveryMethod $delivery,
        PaymentMethod $paymentMethod,
        ?string $notes = null,
    ): Order {
        return DB::transaction(function () use ($user, $customer, $shipping, $delivery, $paymentMethod, $notes): Order {
            $cart = Cart::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->with(['items.product', 'items.variant', 'coupon'])
                ->first();

            if ($cart === null || $cart->items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your bag is empty.']);
            }

            $this->reserveStock($cart);

            $totals = $this->totals($cart, $delivery);

            $order = Order::query()->create([
                'number' => $this->generateOrderNumber(),
                'user_id' => $user->id,
                'coupon_id' => $cart->coupon_id,
                'status' => OrderStatus::Pending,
                'payment_status' => PaymentStatus::Pending,
                'customer_name' => $customer['name'],
                'customer_email' => $customer['email'],
                'customer_phone' => $customer['phone'] ?? null,
                'shipping_address' => $shipping,
                'billing_address' => $shipping,
                'delivery_method' => $delivery->value,
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount'],
                'shipping_total' => $totals['shipping'],
                'tax_total' => $totals['tax'],
                'grand_total' => $totals['grand_total'],
                'currency' => $cart->items->first()->product?->currency ?? 'USD',
                'coupon_code' => $totals['coupon_code'],
                'notes' => $notes,
                'placed_at' => now(),
            ]);

            foreach ($cart->items as $item) {
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'product_name' => $item->product?->name ?? 'Product',
                    'variant_label' => $item->variant?->label(),
                    'sku' => $item->variant?->sku ?? $item->product?->sku,
                    'unit_price' => (float) $item->unit_price,
                    'quantity' => $item->quantity,
                    'line_total' => $item->lineTotal(),
                ]);
            }

            $order->payments()->create([
                'method' => $paymentMethod,
                'status' => PaymentStatus::Pending,
                'amount' => $totals['grand_total'],
            ]);

            if ($cart->coupon_id !== null && $totals['discount'] > 0) {
                CouponUsage::query()->create([
                    'coupon_id' => $cart->coupon_id,
                    'user_id' => $user->id,
                    'order_id' => $order->id,
                    'used_at' => now(),
                ]);

                $cart->coupon?->increment('used_count');
            }

            $cart->items()->delete();
            $cart->update(['coupon_id' => null]);

            return $order->load(['items', 'payments']);
        });
    }

    /**
     * Return the ordered quantities to stock when an order is cancelled.
     */
    public function restock(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            foreach ($order->items()->get() as $item) {
                if ($item->product_variant_id !== null) {
                    ProductVariant::query()
                        ->whereKey($item->product_variant_id)
                        ->increment('stock', $item->quantity);

                    continue;
                }

                if ($item->product_id !== null) {
                    Product::query()
                        ->whereKey($item->product_id)
                        ->increment('stock', $item->quantity);
                }
            }
        });
    }

    private function reserveStock(Cart $cart): void
    {
        foreach ($cart->items as $item) {
            $name = $item->product?->name ?? 'This item';

            if ($item->product_variant_id !== null) {
                $variant = ProductVariant::query()->lockForUpdate()->find($item->product_variant_id);

                if ($variant === null || $variant->stock < $item->quantity) {
                    throw ValidationException::withMessages(['cart' => "{$name} no longer has enough stock."]);
                }

                $variant->decrement('stock', $item->quantity);

                continue;
            }

            $product = Product::query()->lockForUpdate()->find($item->product_id);

            if ($product === null || ! $product->is_active || $product->stock < $item->quantity) {
                throw ValidationException::withMessages(['cart' => "{$name} no longer has enough stock."]);
            }

            $product->decrement('stock', $item->quantity);
        }
    }

    private function withinPerUserLimit(Cart $cart, Coupon $coupon): bool
    {
        if ($coupon->per_user_limit === null || $cart->user_id === null) {
            return true;
        }

        $used = CouponUsage::query()
            ->where('coupon_id', $coupon->id)
            ->where('user_id', $cart->user_id)
            ->count();

        return $used < $coupon->per_user_limit;
    }

    private function subtotal(Cart $cart): float
    {
        return round(
            $cart->items->sum(fn ($item): float => $item->quantity * (float) $item->unit_price),
            2,
        );
    }

    private function generateOrderNumber(): string
    {
        $prefix = 'AUR-'.now()->format('Y').'-';

        do {
            $number = $prefix.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
        } while (Order::query()->where('number', $number)->exists());

        return $number;
    }
}
