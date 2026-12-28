<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_customer_list_excludes_administrators(): void
    {
        User::factory()->count(2)->create();
        User::factory()->admin()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/customers')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Customers/Index')
                ->has('customers.data', 2)
                ->has('filters')
            );
    }

    public function test_the_customer_list_can_be_searched(): void
    {
        User::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@auren.test']);
        User::factory()->create(['name' => 'Grace Hopper', 'email' => 'grace@auren.test']);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/customers?search=ada')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('customers.data', 1)
                ->where('customers.data.0.email', 'ada@auren.test')
            );
    }

    public function test_an_admin_can_view_a_customer_profile(): void
    {
        $customer = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get("/admin/customers/{$customer->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Customers/Show')
                ->where('customer.email', $customer->email)
                ->has('orders')
                ->has('addresses')
            );
    }

    public function test_an_admin_profile_is_not_reachable_through_the_customer_route(): void
    {
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get("/admin/customers/{$otherAdmin->id}")
            ->assertNotFound();
    }
}
