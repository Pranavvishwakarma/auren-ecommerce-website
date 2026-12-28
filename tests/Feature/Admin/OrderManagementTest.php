<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_browse_orders(): void
    {
        Order::factory()->count(2)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/orders')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Orders/Index')
                ->has('orders.data', 2)
                ->has('statuses')
                ->has('paymentStatuses')
                ->has('filters')
            );
    }

    public function test_an_admin_can_view_a_single_order(): void
    {
        $order = Order::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get("/admin/orders/{$order->number}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Orders/Show')
                ->where('order.number', $order->number)
            );
    }

    public function test_an_admin_can_update_the_order_status(): void
    {
        $order = Order::factory()->pending()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch("/admin/orders/{$order->number}", ['status' => OrderStatus::Shipped->value])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);
    }

    public function test_cancelling_an_order_returns_stock_to_inventory(): void
    {
        $product = Product::factory()->create(['stock' => 5]);
        $order = Order::factory()->pending()->create();
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch("/admin/orders/{$order->number}", ['status' => OrderStatus::Cancelled->value])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(8, $product->fresh()->stock);
    }

    public function test_stock_is_not_returned_twice_for_an_already_cancelled_order(): void
    {
        $product = Product::factory()->create(['stock' => 5]);
        $order = Order::factory()->create(['status' => OrderStatus::Cancelled]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch("/admin/orders/{$order->number}", ['status' => OrderStatus::Cancelled->value])
            ->assertRedirect();

        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_an_invalid_status_is_rejected(): void
    {
        $order = Order::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch("/admin/orders/{$order->number}", ['status' => 'not-a-status'])
            ->assertSessionHasErrors('status');
    }

    public function test_a_customer_cannot_update_an_order(): void
    {
        $order = Order::factory()->pending()->create();

        $this->actingAs(User::factory()->create())
            ->patch("/admin/orders/{$order->number}", ['status' => OrderStatus::Cancelled->value])
            ->assertForbidden();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }
}
