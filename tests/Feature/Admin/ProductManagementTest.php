<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => Category::factory()->create()->id,
            'name' => 'AUREN Studio Monitor',
            'sku' => 'AUR-MON-0001',
            'short_description' => 'Reference-grade desktop audio.',
            'description' => 'A considered speaker for the modern desk.',
            'price' => 499.00,
            'compare_at_price' => null,
            'currency' => 'USD',
            'stock' => 12,
            'low_stock_threshold' => 4,
            'is_active' => true,
            'is_featured' => false,
            'is_new_arrival' => true,
            'is_best_seller' => false,
        ], $overrides);
    }

    public function test_an_admin_can_browse_the_product_catalogue(): void
    {
        Product::factory()->count(2)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/products')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Products/Index')
                ->has('products.data', 2)
                ->has('categories')
                ->has('filters')
            );
    }

    public function test_an_admin_can_create_a_product_and_the_slug_is_generated(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/products', $this->payload())
            ->assertRedirect(route('admin.products.edit', 'auren-studio-monitor'));

        $this->assertDatabaseHas('products', [
            'name' => 'AUREN Studio Monitor',
            'sku' => 'AUR-MON-0001',
            'slug' => 'auren-studio-monitor',
        ]);
    }

    public function test_creating_a_product_requires_valid_input(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/products', [])
            ->assertSessionHasErrors(['category_id', 'name', 'sku', 'price', 'currency', 'stock', 'low_stock_threshold']);
    }

    public function test_a_duplicate_sku_is_rejected(): void
    {
        Product::factory()->create(['sku' => 'AUR-DUP-0001']);

        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/products', $this->payload(['sku' => 'AUR-DUP-0001']))
            ->assertSessionHasErrors('sku');
    }

    public function test_an_admin_can_update_a_product(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put("/admin/products/{$product->slug}", [
                'category_id' => $product->category_id,
                'name' => 'Updated name',
                'sku' => $product->sku,
                'price' => 599.00,
                'currency' => 'USD',
                'stock' => 20,
                'low_stock_threshold' => 5,
                'is_active' => true,
                'is_featured' => true,
                'is_new_arrival' => false,
                'is_best_seller' => false,
            ])
            ->assertRedirect(route('admin.products.edit', $product->slug));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated name',
            'is_featured' => true,
        ]);
    }

    public function test_an_admin_can_delete_a_product(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete("/admin/products/{$product->slug}")
            ->assertRedirect(route('admin.products.index'));

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_a_customer_cannot_create_a_product(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/products', $this->payload())
            ->assertForbidden();

        $this->assertDatabaseCount('products', 0);
    }
}
