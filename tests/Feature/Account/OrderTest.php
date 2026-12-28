<?php

namespace Tests\Feature\Account;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_is_redirected_to_login_from_orders(): void
    {
        $this->get('/account/orders')->assertRedirect('/login');
    }

    public function test_the_order_history_lists_only_the_customers_orders(): void
    {
        $user = User::factory()->create();
        $own = Order::factory()->create(['user_id' => $user->id]);
        Order::factory()->create();

        $this->actingAs($user)->get('/account/orders')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Orders/Index')
                ->has('orders.data', 1)
                ->where('orders.data.0.number', $own->number)
            );
    }

    public function test_a_customer_can_view_their_own_order(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get("/account/orders/{$order->number}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Orders/Show')
                ->where('order.number', $order->number)
            );
    }

    public function test_a_customer_cannot_view_another_customers_order(): void
    {
        $intruder = User::factory()->create();
        $order = Order::factory()->create();

        $this->actingAs($intruder)
            ->get("/account/orders/{$order->number}")
            ->assertForbidden();
    }

    public function test_a_customer_can_cancel_a_pending_order_and_stock_is_returned(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);
        $order = Order::factory()->pending()->create(['user_id' => $user->id]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        $this->actingAs($user)
            ->post("/account/orders/{$order->number}/cancel")
            ->assertRedirect();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(8, $product->fresh()->stock);
    }

    public function test_a_delivered_order_cannot_be_cancelled(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->delivered()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->post("/account/orders/{$order->number}/cancel")
            ->assertForbidden();

        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
    }

    public function test_a_customer_cannot_cancel_another_customers_order(): void
    {
        $intruder = User::factory()->create();
        $order = Order::factory()->pending()->create();

        $this->actingAs($intruder)
            ->post("/account/orders/{$order->number}/cancel")
            ->assertForbidden();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }
}
