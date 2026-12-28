<?php

namespace Tests\Feature\Account;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AddressTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_is_redirected_to_login_from_addresses(): void
    {
        $this->get('/account/addresses')->assertRedirect('/login');
    }

    public function test_the_address_book_lists_only_the_customers_addresses(): void
    {
        $user = User::factory()->create();
        Address::factory()->create(['user_id' => $user->id, 'city' => 'Cupertino']);
        Address::factory()->create(['city' => 'Somewhere Else']);

        $this->actingAs($user)->get('/account/addresses')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Addresses')
                ->has('addresses', 1)
                ->where('addresses.0.city', 'Cupertino')
            );
    }

    public function test_a_customer_can_create_an_address(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/account/addresses', $this->payload())
            ->assertRedirect();

        $this->assertDatabaseHas('addresses', [
            'user_id' => $user->id,
            'full_name' => 'Ada Lovelace',
            'line1' => '1 Infinite Loop',
            'city' => 'Cupertino',
            'postal_code' => '95014',
        ]);
    }

    public function test_creating_an_address_requires_the_required_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/account/addresses', [])
            ->assertSessionHasErrors(['full_name', 'phone', 'line1', 'city', 'postal_code', 'country']);

        $this->assertDatabaseCount('addresses', 0);
    }

    public function test_setting_a_default_shipping_address_clears_the_previous_default(): void
    {
        $user = User::factory()->create();
        $existing = Address::factory()->defaultShipping()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->post('/account/addresses', $this->payload(['is_default_shipping' => true]))
            ->assertRedirect();

        $this->assertFalse($existing->fresh()->is_default_shipping);
        $this->assertSame(1, $user->addresses()->where('is_default_shipping', true)->count());
    }

    public function test_a_customer_can_update_their_address(): void
    {
        $user = User::factory()->create();
        $address = Address::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->patch("/account/addresses/{$address->id}", $this->payload(['city' => 'Austin']))
            ->assertRedirect();

        $this->assertSame('Austin', $address->fresh()->city);
    }

    public function test_a_customer_cannot_update_another_customers_address(): void
    {
        $user = User::factory()->create();
        $address = Address::factory()->create();

        $this->actingAs($user)
            ->patch("/account/addresses/{$address->id}", $this->payload(['city' => 'Austin']))
            ->assertForbidden();

        $this->assertNotSame('Austin', $address->fresh()->city);
    }

    public function test_a_customer_can_delete_their_address(): void
    {
        $user = User::factory()->create();
        $address = Address::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->delete("/account/addresses/{$address->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('addresses', ['id' => $address->id]);
    }

    public function test_a_customer_cannot_delete_another_customers_address(): void
    {
        $user = User::factory()->create();
        $address = Address::factory()->create();

        $this->actingAs($user)
            ->delete("/account/addresses/{$address->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('addresses', ['id' => $address->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'label' => 'Home',
            'full_name' => 'Ada Lovelace',
            'phone' => '+1-555-0100',
            'line1' => '1 Infinite Loop',
            'line2' => null,
            'city' => 'Cupertino',
            'state' => 'CA',
            'postal_code' => '95014',
            'country' => 'US',
            'is_default_shipping' => false,
            'is_default_billing' => false,
        ], $overrides);
    }
}
