<?php

namespace Tests\Feature\Storefront;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_can_add_a_product_to_the_cart(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $this->withCookie('auren_cart', (string) Str::uuid());

        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(1, CartItem::query()->count());
        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }

    public function test_adding_the_same_product_twice_merges_the_quantity_into_one_line(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $this->withCookie('auren_cart', (string) Str::uuid());

        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 1]);
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 2]);

        $this->assertSame(1, CartItem::query()->count());
        $this->assertSame(3, (int) CartItem::query()->first()->quantity);
    }

    public function test_a_guest_cannot_add_more_than_the_available_stock(): void
    {
        $product = Product::factory()->create(['stock' => 3]);
        $this->withCookie('auren_cart', (string) Str::uuid());

        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 5])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_an_out_of_stock_product_cannot_be_added(): void
    {
        $product = Product::factory()->outOfStock()->create();
        $this->withCookie('auren_cart', (string) Str::uuid());

        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_an_inactive_product_cannot_be_added(): void
    {
        $product = Product::factory()->inactive()->create();

        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 1])
            ->assertNotFound();
    }

    public function test_adding_a_product_requires_valid_input(): void
    {
        $this->post('/cart', ['product_id' => 999999, 'quantity' => 0])
            ->assertSessionHasErrors(['product_id', 'quantity']);
    }

    public function test_an_authenticated_users_cart_is_scoped_to_their_account(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $this->actingAs($user)->post('/cart', ['product_id' => $product->id, 'quantity' => 2]);

        $this->assertDatabaseHas('carts', ['user_id' => $user->id]);
        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }

    public function test_the_cart_page_lists_the_users_items(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'AUREN Studio Display']);
        $cart = Cart::factory()->create(['user_id' => $user->id]);
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->actingAs($user)->get('/cart')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cart/Index')
                ->has('items', 1)
                ->where('items.0.name', 'AUREN Studio Display')
                ->where('items.0.quantity', 2)
            );
    }

    public function test_a_user_can_update_a_cart_item_quantity(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);
        $cart = Cart::factory()->create(['user_id' => $user->id]);
        $item = CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user)
            ->patch("/cart/items/{$item->id}", ['quantity' => 4])
            ->assertRedirect();

        $this->assertSame(4, (int) $item->fresh()->quantity);
    }

    public function test_a_user_cannot_update_a_cart_item_beyond_available_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 2]);
        $cart = Cart::factory()->create(['user_id' => $user->id]);
        $item = CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user)
            ->patch("/cart/items/{$item->id}", ['quantity' => 5])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, (int) $item->fresh()->quantity);
    }

    public function test_a_user_can_remove_a_cart_item(): void
    {
        $user = User::factory()->create();
        $cart = Cart::factory()->create(['user_id' => $user->id]);
        $item = CartItem::factory()->create(['cart_id' => $cart->id]);

        $this->actingAs($user)
            ->delete("/cart/items/{$item->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_a_user_can_clear_the_cart(): void
    {
        $user = User::factory()->create();
        $cart = Cart::factory()->create(['user_id' => $user->id]);
        CartItem::factory()->count(2)->create(['cart_id' => $cart->id]);

        $this->actingAs($user)->delete('/cart')->assertRedirect();

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_a_user_cannot_modify_another_users_cart_item(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $cart = Cart::factory()->create(['user_id' => $owner->id]);
        $item = CartItem::factory()->create(['cart_id' => $cart->id]);

        $this->actingAs($intruder)
            ->patch("/cart/items/{$item->id}", ['quantity' => 2])
            ->assertForbidden();

        $this->actingAs($intruder)
            ->delete("/cart/items/{$item->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('cart_items', ['id' => $item->id]);
    }

    public function test_a_guest_cart_is_merged_into_the_account_on_login(): void
    {
        $user = User::factory()->create(['email' => 'shopper@auren.test']);
        $product = Product::factory()->create(['stock' => 10]);

        $token = (string) Str::uuid();
        $guestCart = Cart::factory()->create(['user_id' => null, 'session_id' => $token]);
        CartItem::factory()->create([
            'cart_id' => $guestCart->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->withCookie('auren_cart', $token)
            ->post('/login', ['email' => 'shopper@auren.test', 'password' => 'password'])
            ->assertRedirect();

        $this->assertAuthenticatedAs($user);

        $userCart = Cart::query()->where('user_id', $user->id)->first();

        $this->assertNotNull($userCart);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $userCart->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
        $this->assertDatabaseMissing('carts', ['session_id' => $token]);
    }
}
