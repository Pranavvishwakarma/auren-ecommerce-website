<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_is_redirected_to_login_from_the_admin_panel(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_a_customer_is_forbidden_from_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_an_admin_can_view_the_dashboard(): void
    {
        Product::factory()->count(3)->create();
        Order::factory()->count(2)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->has('stats')
                ->has('revenueChart', 12)
                ->has('statusBreakdown')
                ->has('topProducts')
                ->has('recentOrders')
                ->has('lowStockProducts')
            );
    }

    public function test_the_revenue_chart_always_covers_twelve_months(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin')
            ->assertInertia(fn (Assert $page) => $page->has('revenueChart', 12));
    }

    public function test_a_customer_cannot_reach_any_admin_module(): void
    {
        $customer = User::factory()->create();

        foreach (['/admin/products', '/admin/orders', '/admin/customers', '/admin/settings'] as $path) {
            $this->actingAs($customer)->get($path)->assertForbidden();
        }
    }
}
