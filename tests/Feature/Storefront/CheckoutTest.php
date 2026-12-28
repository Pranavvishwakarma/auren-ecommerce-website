<?php

namespace Tests\Feature\Storefront;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_is_redirected_to_login_from_checkout(): void
    {
        $this->get('/checkout')->assertRedirect('/login');
    }

    public function test_the_checkout_page_lists_the_items_and_authoritative_totals(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'AUREN Studio Display', 'price' => 250.00]);
        $this->cartFor($user, $product, 2);

        $this->actingAs($user)->get('/checkout')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Checkout/Index')
                ->has('items', 1)
                ->where('items.0.name', 'AUREN Studio Display')
                ->where('items.0.quantity', 2)
                ->where('totalsByDelivery.standard.subtotal', 500)
                ->where('totalsByDelivery.standard.shipping', 0)
                ->where('totalsByDelivery.standard.tax', 40)
                ->where('totalsByDelivery.standard.grand_total', 540)
                ->where('totalsByDelivery.express.shipping', 15)
                ->where('totalsByDelivery.express.grand_total', 555)
                ->has('deliveryMethods', 3)
                ->has('paymentMethods', 3)
            );
    }

    public function test_placing_an_order_creates_the_order_items_and_payment(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'AUREN Nova X1', 'price' => 250.00]);
        $this->cartFor($user, $product, 2);

        $this->actingAs($user)
            ->post('/checkout', $this->payload())
            ->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->assertSame('pending', $order->status->value);
        $this->assertSame(500.0, (float) $order->subtotal);
        $this->assertSame(40.0, (float) $order->tax_total);
        $this->assertSame(540.0, (float) $order->grand_total);
        $this->assertSame('Ada Lovelace', $order->customer_name);
        $this->assertSame($user->id, $order->user_id);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_name' => 'AUREN Nova X1',
            'quantity' => 2,
            'line_total' => 500.00,
        ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'method' => 'cod',
            'status' => 'pending',
            'amount' => 540.00,
        ]);
    }

    public function test_placing_an_order_decrements_stock_and_empties_the_cart(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 100.00, 'stock' => 10]);
        $cart = $this->cartFor($user, $product, 3);

        $this->actingAs($user)->post('/checkout', $this->payload());

        $this->assertSame(7, $product->fresh()->stock);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'coupon_id' => null]);
    }

    public function test_the_server_ignores_client_supplied_totals(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 250.00]);
        $this->cartFor($user, $product, 2);

        $this->actingAs($user)->post('/checkout', $this->payload([
            'subtotal' => 1,
            'grand_total' => 1,
            'discount_total' => 999,
        ]));

        $order = Order::query()->firstOrFail();

        $this->assertSame(540.0, (float) $order->grand_total);
        $this->assertSame(0.0, (float) $order->discount_total);
    }

    public function test_an_order_cannot_be_placed_when_stock_has_run_out(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 100.00, 'stock' => 10]);
        $this->cartFor($user, $product, 5);

        $product->update(['stock' => 2]);

        $this->actingAs($user)
            ->post('/checkout', $this->payload())
            ->assertRedirect()
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_an_order_cannot_be_placed_with_an_empty_cart(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/checkout', $this->payload())
            ->assertRedirect()
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_placing_an_order_requires_valid_checkout_details(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $this->cartFor($user, $product);

        $this->actingAs($user)
            ->post('/checkout', [])
            ->assertSessionHasErrors([
                'customer_name', 'customer_email', 'full_name', 'phone',
                'line1', 'city', 'postal_code', 'country',
                'delivery_method', 'payment_method',
            ]);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_a_valid_coupon_is_applied_and_reduces_the_order_totals(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 250.00]);
        $cart = $this->cartFor($user, $product, 2);
        Coupon::factory()->fixed(50)->withCode('AUREN50')->create();

        $this->actingAs($user)
            ->post('/checkout/coupon', ['code' => 'AUREN50'])
            ->assertRedirect();

        $this->assertNotNull($cart->fresh()->coupon_id);

        $this->actingAs($user)->post('/checkout', $this->payload());

        $order = Order::query()->firstOrFail();

        $this->assertSame('AUREN50', $order->coupon_code);
        $this->assertSame(50.0, (float) $order->discount_total);
        // (500 - 50) + 8% tax = 486.00
        $this->assertSame(486.0, (float) $order->grand_total);
    }

    public function test_applying_a_coupon_records_usage_and_increments_the_counter(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 250.00]);
        $this->cartFor($user, $product, 2);
        $coupon = Coupon::factory()->percent(10)->withCode('SAVE10')->create();

        $this->actingAs($user)->post('/checkout/coupon', ['code' => 'SAVE10']);
        $this->actingAs($user)->post('/checkout', $this->payload());

        $order = Order::query()->firstOrFail();

        $this->assertDatabaseHas('coupon_usages', [
            'coupon_id' => $coupon->id,
            'user_id' => $user->id,
            'order_id' => $order->id,
        ]);

        $this->assertSame(1, $coupon->fresh()->used_count);
    }

    public function test_an_expired_coupon_is_rejected(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 250.00]);
        $this->cartFor($user, $product, 2);
        Coupon::factory()->expired()->withCode('OLDCODE')->create();

        $this->actingAs($user)
            ->post('/checkout/coupon', ['code' => 'OLDCODE'])
            ->assertSessionHasErrors('code');
    }

    public function test_a_coupon_can_be_removed_from_the_cart(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 250.00]);
        $cart = $this->cartFor($user, $product, 2);
        Coupon::factory()->fixed(50)->withCode('AUREN50')->create();

        $this->actingAs($user)->post('/checkout/coupon', ['code' => 'AUREN50']);
        $this->assertNotNull($cart->fresh()->coupon_id);

        $this->actingAs($user)->delete('/checkout/coupon')->assertRedirect();

        $this->assertNull($cart->fresh()->coupon_id);
    }

    public function test_the_confirmation_page_is_visible_to_the_customer_who_ordered(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get("/checkout/confirmation/{$order->number}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Checkout/Confirmation')
                ->where('order.number', $order->number)
            );
    }

    public function test_a_customer_cannot_view_another_customers_confirmation(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($intruder)
            ->get("/checkout/confirmation/{$order->number}")
            ->assertForbidden();
    }

    /**
     * Seed a cart containing a single line for the given user.
     */
    private function cartFor(User $user, Product $product, int $quantity = 1): Cart
    {
        $cart = Cart::factory()->create(['user_id' => $user->id]);

        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
            'unit_price' => $product->price,
        ]);

        return $cart;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Ada Lovelace',
            'customer_email' => 'ada@auren.test',
            'customer_phone' => '+1-555-0100',
            'full_name' => 'Ada Lovelace',
            'phone' => '+1-555-0100',
            'line1' => '1 Infinite Loop',
            'line2' => null,
            'city' => 'Cupertino',
            'state' => 'CA',
            'postal_code' => '95014',
            'country' => 'US',
            'delivery_method' => 'standard',
            'payment_method' => 'cod',
            'notes' => null,
        ], $overrides);
    }
}
