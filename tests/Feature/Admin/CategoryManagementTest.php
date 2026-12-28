<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_browse_categories(): void
    {
        Category::factory()->count(2)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/categories')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Categories/Index')
                ->has('categories', 2)
            );
    }

    public function test_an_admin_can_create_a_category_with_a_generated_slug(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/categories', ['name' => 'Desk Setup', 'is_active' => true])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', [
            'name' => 'Desk Setup',
            'slug' => 'desk-setup',
        ]);
    }

    public function test_an_admin_can_update_a_category(): void
    {
        $category = Category::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put("/admin/categories/{$category->slug}", [
                'name' => 'Renamed',
                'is_active' => false,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Renamed',
            'is_active' => false,
        ]);
    }

    public function test_a_category_with_products_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->delete("/admin/categories/{$category->slug}")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_an_empty_category_can_be_deleted(): void
    {
        $category = Category::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete("/admin/categories/{$category->slug}")
            ->assertRedirect();

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }
}
