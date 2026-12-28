<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SettingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_view_the_settings_screen(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings/Edit')
                ->has('groups')
                ->where('groups.0.fields.0.key', 'store_name')
            );
    }

    public function test_an_admin_can_persist_settings(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put('/admin/settings', [
                'settings' => [
                    'store_name' => 'AUREN Atelier',
                    'currency' => 'EUR',
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('settings', ['key' => 'store_name', 'value' => 'AUREN Atelier']);
        $this->assertDatabaseHas('settings', ['key' => 'currency', 'value' => 'EUR']);
    }

    public function test_saved_settings_are_reflected_on_reload(): void
    {
        Setting::put('store_name', 'AUREN Atelier', 'general');

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/settings')
            ->assertInertia(fn (Assert $page) => $page
                ->where('groups.0.fields.0.value', 'AUREN Atelier')
            );
    }

    public function test_settings_must_be_an_array(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put('/admin/settings', ['settings' => 'not-an-array'])
            ->assertSessionHasErrors('settings');
    }

    public function test_a_customer_cannot_update_settings(): void
    {
        $this->actingAs(User::factory()->create())
            ->put('/admin/settings', ['settings' => ['store_name' => 'Hacked']])
            ->assertForbidden();

        $this->assertDatabaseMissing('settings', ['key' => 'store_name']);
    }
}
