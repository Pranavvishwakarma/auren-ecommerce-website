<?php

namespace Tests\Feature\Admin;

use App\Models\Coupon;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CouponManagementTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'code' => 'auren10',
            'description' => 'Ten percent off',
            'type' => 'percent',
            'value' => 10,
            'is_active' => true,
        ], $overrides);
    }

    public function test_an_admin_can_browse_coupons(): void
    {
        Coupon::factory()->count(2)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/coupons')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Coupons/Index')
                ->has('coupons.data', 2)
                ->has('types')
            );
    }

    public function test_an_admin_can_create_a_coupon_and_the_code_is_uppercased(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/coupons', $this->payload())
            ->assertRedirect();

        $this->assertDatabaseHas('coupons', [
            'code' => 'AUREN10',
            'type' => 'percent',
        ]);
    }

    public function test_a_percentage_coupon_cannot_exceed_one_hundred(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/coupons', $this->payload(['value' => 150]))
            ->assertSessionHasErrors('value');

        $this->assertDatabaseCount('coupons', 0);
    }

    public function test_an_admin_can_update_a_coupon(): void
    {
        $coupon = Coupon::factory()->fixed()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put("/admin/coupons/{$coupon->id}", [
                'code' => $coupon->code,
                'type' => 'fixed',
                'value' => 42,
                'is_active' => false,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('coupons', [
            'id' => $coupon->id,
            'value' => 42,
            'is_active' => false,
        ]);
    }

    public function test_an_admin_can_delete_a_coupon(): void
    {
        $coupon = Coupon::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete("/admin/coupons/{$coupon->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('coupons', ['id' => $coupon->id]);
    }

    public function test_a_customer_cannot_create_a_coupon(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/coupons', $this->payload())
            ->assertForbidden();
    }
}
