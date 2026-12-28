<?php

namespace Tests\Feature\Storefront;

use App\Models\Banner;
use App\Models\Category;
use App\Models\NewsletterSubscriber;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_hero_banners_and_featured_products(): void
    {
        Banner::factory()->hero()->create();
        Banner::factory()->promo()->create();
        Product::factory()->featured()->create();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->has('heroBanners', 1)
                ->has('promoBanners', 1)
                ->has('featuredProducts', 1)
                ->has('categories')
            );
    }

    public function test_catalog_lists_only_active_products(): void
    {
        Product::factory()->count(3)->create();
        Product::factory()->inactive()->create();

        $this->get('/shop')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Shop/Index')
                ->has('products.data', 3)
            );
    }

    public function test_catalog_can_be_filtered_by_category(): void
    {
        $category = Category::factory()->create(['slug' => 'audio']);
        Product::factory()->create(['category_id' => $category->id]);
        Product::factory()->count(2)->create();

        $this->get('/category/audio')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Shop/Index')
                ->has('products.data', 1)
                ->where('filters.category', 'audio')
            );
    }

    public function test_catalog_can_be_filtered_by_price_range(): void
    {
        Product::factory()->create(['price' => 50]);
        Product::factory()->create(['price' => 500]);

        $this->get('/shop?min_price=100&max_price=1000')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Shop/Index')
                ->has('products.data', 1)
                ->where('products.data.0.price', 500)
            );
    }

    public function test_catalog_sorts_products_by_price_ascending(): void
    {
        Product::factory()->create(['price' => 900]);
        Product::factory()->create(['price' => 100]);
        Product::factory()->create(['price' => 400]);

        $this->get('/shop?sort=price_asc')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Shop/Index')
                ->where('products.data.0.price', 100)
                ->where('products.data.1.price', 400)
                ->where('products.data.2.price', 900)
            );
    }

    public function test_search_returns_products_matching_the_query(): void
    {
        Product::factory()->create(['name' => 'AUREN Nova X1 Laptop']);
        Product::factory()->count(2)->create();

        $this->get('/search?q=Nova')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Shop/Search')
                ->has('products.data', 1)
                ->where('products.data.0.name', 'AUREN Nova X1 Laptop')
                ->where('filters.q', 'Nova')
            );
    }

    public function test_product_detail_page_renders_for_an_active_product(): void
    {
        $product = Product::factory()->create();

        $this->get('/shop/products/'.$product->slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Shop/Show')
                ->where('product.slug', $product->slug)
                ->has('relatedProducts')
                ->has('reviews')
            );
    }

    public function test_inactive_product_is_not_accessible(): void
    {
        $product = Product::factory()->inactive()->create();

        $this->get('/shop/products/'.$product->slug)->assertNotFound();
    }

    public function test_newsletter_subscription_persists_a_subscriber(): void
    {
        $this->post('/newsletter', [
            'email' => 'reader@auren.test',
            'name' => 'Reader',
        ])->assertRedirect();

        $this->assertDatabaseHas('newsletter_subscribers', [
            'email' => 'reader@auren.test',
            'is_subscribed' => true,
        ]);
    }

    public function test_newsletter_subscription_requires_a_valid_email(): void
    {
        $this->post('/newsletter', ['email' => 'not-an-email'])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('newsletter_subscribers', 0);
    }

    public function test_newsletter_subscription_is_idempotent_for_existing_subscribers(): void
    {
        NewsletterSubscriber::factory()->create([
            'email' => 'returning@auren.test',
            'is_subscribed' => false,
        ]);

        $this->post('/newsletter', ['email' => 'returning@auren.test'])
            ->assertRedirect();

        $this->assertDatabaseCount('newsletter_subscribers', 1);
        $this->assertDatabaseHas('newsletter_subscribers', [
            'email' => 'returning@auren.test',
            'is_subscribed' => true,
        ]);
    }
}
