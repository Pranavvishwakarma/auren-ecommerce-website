<?php

namespace Tests\Feature\Admin;

use App\Models\Banner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BannerManagementTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'The New Standard',
            'subtitle' => 'Discover the AUREN collection.',
            'image' => 'https://example.com/hero.jpg',
            'link_url' => '/shop',
            'cta_label' => 'Shop the collection',
            'placement' => 'home_hero',
            'position' => 1,
            'is_active' => true,
        ], $overrides);
    }

    public function test_an_admin_can_browse_banners(): void
    {
        Banner::factory()->count(2)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/banners')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Banners/Index')
                ->has('banners', 2)
                ->has('placements')
            );
    }

    public function test_an_admin_can_create_a_banner(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/banners', $this->payload())
            ->assertRedirect();

        $this->assertDatabaseHas('banners', [
            'title' => 'The New Standard',
            'placement' => 'home_hero',
        ]);
    }

    public function test_an_invalid_placement_is_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/banners', $this->payload(['placement' => 'somewhere_else']))
            ->assertSessionHasErrors('placement');
    }

    public function test_an_admin_can_update_a_banner(): void
    {
        $banner = Banner::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put("/admin/banners/{$banner->id}", $this->payload(['title' => 'Autumn Edit', 'placement' => 'home_promo']))
            ->assertRedirect();

        $this->assertDatabaseHas('banners', [
            'id' => $banner->id,
            'title' => 'Autumn Edit',
            'placement' => 'home_promo',
        ]);
    }

    public function test_an_admin_can_delete_a_banner(): void
    {
        $banner = Banner::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete("/admin/banners/{$banner->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('banners', ['id' => $banner->id]);
    }
}
