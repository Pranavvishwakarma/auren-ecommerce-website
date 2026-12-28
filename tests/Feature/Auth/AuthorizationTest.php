<?php

namespace Tests\Feature\Auth;

use App\Models\Address;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'admin'])
            ->get('/_test/admin-only', fn (): string => 'admin area')
            ->name('test.admin-only');
    }

    public function test_guests_cannot_access_the_admin_area(): void
    {
        $this->get('/_test/admin-only')->assertRedirect(route('login'));
    }

    public function test_customers_are_forbidden_from_the_admin_area(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get('/_test/admin-only')->assertForbidden();
    }

    public function test_admins_can_access_the_admin_area(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/_test/admin-only')->assertOk();
    }

    public function test_address_policy_restricts_access_to_the_owner(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $address = Address::factory()->create(['user_id' => $owner->id]);

        $this->assertTrue($owner->can('view', $address));
        $this->assertTrue($owner->can('update', $address));
        $this->assertTrue($owner->can('delete', $address));

        $this->assertFalse($stranger->can('view', $address));
        $this->assertFalse($stranger->can('update', $address));
        $this->assertFalse($stranger->can('delete', $address));
    }

    public function test_order_policy_scopes_orders_to_the_owner_and_admins(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->create(['user_id' => $owner->id]);

        $this->assertTrue($owner->can('view', $order));
        $this->assertFalse($stranger->can('view', $order));
        $this->assertTrue($admin->can('view', $order));
        $this->assertTrue($admin->can('manage', $order));
        $this->assertFalse($owner->can('manage', $order));
    }

    public function test_review_policy_restricts_modification_to_the_author_or_admin(): void
    {
        $author = User::factory()->create();
        $stranger = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $review = Review::factory()->create(['user_id' => $author->id]);

        $this->assertTrue($author->can('update', $review));
        $this->assertFalse($stranger->can('update', $review));

        $this->assertTrue($author->can('delete', $review));
        $this->assertFalse($stranger->can('delete', $review));
        $this->assertTrue($admin->can('delete', $review));
    }
}
