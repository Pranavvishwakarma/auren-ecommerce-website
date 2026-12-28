<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_is_redirected_to_login_from_the_profile(): void
    {
        $this->get('/account/profile')->assertRedirect('/login');
    }

    public function test_the_profile_page_shows_the_customers_details(): void
    {
        $user = User::factory()->create(['name' => 'Grace Hopper', 'phone' => '+1-555-0100']);

        $this->actingAs($user)->get('/account/profile')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Profile')
                ->where('profile.name', 'Grace Hopper')
                ->where('profile.email', $user->email)
                ->where('profile.phone', '+1-555-0100')
            );
    }

    public function test_a_customer_can_update_their_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/account/profile', [
                'name' => 'Ada Lovelace',
                'email' => 'ada@auren.test',
                'phone' => '+1-555-0199',
            ])
            ->assertRedirect();

        $user->refresh();

        $this->assertSame('Ada Lovelace', $user->name);
        $this->assertSame('ada@auren.test', $user->email);
        $this->assertSame('+1-555-0199', $user->phone);
    }

    public function test_a_customer_cannot_take_another_customers_email(): void
    {
        User::factory()->create(['email' => 'taken@auren.test']);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/account/profile', [
                'name' => 'Ada Lovelace',
                'email' => 'taken@auren.test',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_a_customer_can_keep_their_own_email_when_updating(): void
    {
        $user = User::factory()->create(['email' => 'keep@auren.test']);

        $this->actingAs($user)
            ->patch('/account/profile', [
                'name' => 'Ada Lovelace',
                'email' => 'keep@auren.test',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_a_customer_can_change_their_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password')]);

        $this->actingAs($user)
            ->put('/account/profile/password', [
                'current_password' => 'old-password',
                'password' => 'brand-new-pass',
                'password_confirmation' => 'brand-new-pass',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('brand-new-pass', $user->fresh()->password));
    }

    public function test_the_current_password_must_be_correct(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password')]);

        $this->actingAs($user)
            ->put('/account/profile/password', [
                'current_password' => 'wrong-password',
                'password' => 'brand-new-pass',
                'password_confirmation' => 'brand-new-pass',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_the_new_password_must_be_confirmed(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password')]);

        $this->actingAs($user)
            ->put('/account/profile/password', [
                'current_password' => 'old-password',
                'password' => 'brand-new-pass',
                'password_confirmation' => 'different-pass',
            ])
            ->assertSessionHasErrors('password');
    }
}
