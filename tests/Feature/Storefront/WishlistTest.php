<?php

namespace Tests\Feature\Storefront;

use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_can_save_a_product_to_the_wishlist(): void
    {
        $product = Product::factory()->create();
        $this->withCookie('auren_wishlist', (string) Str::uuid());

        $this->post('/wishlist/toggle', ['product_id' => $product->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('wishlist_items', ['product_id' => $product->id]);
    }

    public function test_toggling_the_same_product_again_removes_it_from_the_wishlist(): void
    {
        $product = Product::factory()->create();
        $this->withCookie('auren_wishlist', (string) Str::uuid());

        $this->post('/wishlist/toggle', ['product_id' => $product->id]);
        $this->post('/wishlist/toggle', ['product_id' => $product->id]);

        $this->assertDatabaseCount('wishlist_items', 0);
    }

    public function test_toggling_requires_an_existing_product(): void
    {
        $this->post('/wishlist/toggle', ['product_id' => 999999])
            ->assertSessionHasErrors('product_id');

        $this->assertDatabaseCount('wishlist_items', 0);
    }

    public function test_the_wishlist_page_lists_saved_products(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'AUREN Pulse Headphones']);
        $wishlist = Wishlist::factory()->create(['user_id' => $user->id]);
        WishlistItem::factory()->create([
            'wishlist_id' => $wishlist->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($user)->get('/wishlist')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Wishlist/Index')
                ->has('products', 1)
                ->where('products.0.name', 'AUREN Pulse Headphones')
            );
    }

    public function test_a_guest_wishlist_is_merged_into_the_account_on_login(): void
    {
        $user = User::factory()->create(['email' => 'saver@auren.test']);
        $product = Product::factory()->create();

        $token = (string) Str::uuid();
        $guestWishlist = Wishlist::factory()->create(['user_id' => null, 'session_id' => $token]);
        WishlistItem::factory()->create([
            'wishlist_id' => $guestWishlist->id,
            'product_id' => $product->id,
        ]);

        $this->withCookie('auren_wishlist', $token)
            ->post('/login', ['email' => 'saver@auren.test', 'password' => 'password'])
            ->assertRedirect();

        $this->assertAuthenticatedAs($user);

        $userWishlist = Wishlist::query()->where('user_id', $user->id)->first();

        $this->assertNotNull($userWishlist);
        $this->assertDatabaseHas('wishlist_items', [
            'wishlist_id' => $userWishlist->id,
            'product_id' => $product->id,
        ]);
        $this->assertDatabaseMissing('wishlists', ['session_id' => $token]);
    }
}
