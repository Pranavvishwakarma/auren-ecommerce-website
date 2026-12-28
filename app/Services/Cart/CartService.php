<?php

namespace App\Services\Cart;

use App\Http\Resources\CartItemResource;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CartService
{
    /**
     * Cookie that stores a stable identifier for a guest's cart. It is independent
     * of the session id so the cart survives session regeneration on login.
     */
    private const COOKIE = 'auren_cart';

    private const COOKIE_MINUTES = 60 * 24 * 365;

    /**
     * The cart belonging to the current user or guest, if one exists.
     */
    public function current(): ?Cart
    {
        return $this->scope()?->first();
    }

    /**
     * The current cart, creating one for the user or guest when necessary.
     */
    public function currentOrCreate(): Cart
    {
        $user = Auth::user();

        if ($user !== null) {
            return Cart::query()->firstOrCreate(['user_id' => $user->id]);
        }

        return Cart::query()->firstOrCreate([
            'user_id' => null,
            'session_id' => $this->guestToken(create: true),
        ]);
    }

    /**
     * Add a product (optionally a variant) to the cart, merging with any existing line.
     */
    public function add(Product $product, ?ProductVariant $variant, int $quantity): CartItem
    {
        if (! $product->is_active) {
            throw ValidationException::withMessages(['product_id' => 'This product is no longer available.']);
        }

        $available = $this->availableStock($product, $variant);

        if ($available < 1) {
            throw ValidationException::withMessages(['quantity' => 'This item is out of stock.']);
        }

        $cart = $this->currentOrCreate();

        $existing = $this->lineQuery($cart, $product, $variant)->first();
        $quantity = $existing === null ? $quantity : $existing->quantity + $quantity;

        if ($quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => "Only {$available} left in stock.",
            ]);
        }

        $attributes = [
            'product_id' => $product->id,
            'product_variant_id' => $variant?->id,
            'quantity' => $quantity,
            'unit_price' => $variant?->effectivePrice() ?? (float) $product->price,
        ];

        if ($existing !== null) {
            $existing->update($attributes);

            return $existing;
        }

        return $cart->items()->create($attributes);
    }

    /**
     * Update the quantity for a cart line, guarding against overselling.
     */
    public function updateQuantity(CartItem $item, int $quantity): CartItem
    {
        $item->loadMissing(['product', 'variant']);

        $available = $this->availableStock($item->product, $item->variant);

        if ($quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => "Only {$available} left in stock.",
            ]);
        }

        $item->update(['quantity' => $quantity]);

        return $item;
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
    }

    public function clear(): void
    {
        $this->current()?->items()->delete();
    }

    /**
     * Move a guest's cart lines into the authenticated user's cart, then discard the guest cart.
     */
    public function mergeIntoUser(User $user): void
    {
        $token = $this->guestToken();

        if ($token === null) {
            return;
        }

        $guest = Cart::query()
            ->whereNull('user_id')
            ->where('session_id', $token)
            ->with(['items.product', 'items.variant'])
            ->first();

        if ($guest === null) {
            return;
        }

        $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);

        foreach ($guest->items as $item) {
            $this->mergeLine($cart, $item);
        }

        $guest->delete();

        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    /**
     * The shared summary used by the header, drawer and cart page.
     *
     * @return array{count: int, subtotal: float, items: array<int, mixed>}
     */
    public function summary(): array
    {
        $cart = $this->current();

        if ($cart === null) {
            return ['count' => 0, 'subtotal' => 0.0, 'items' => []];
        }

        $cart->load(['items.product.primaryImage', 'items.variant']);

        return [
            'count' => $cart->itemCount(),
            'subtotal' => $cart->subtotal(),
            'items' => CartItemResource::collection($cart->items)->resolve(),
        ];
    }

    /**
     * Ensure the given line belongs to the current cart.
     */
    public function owns(CartItem $item): bool
    {
        return $this->current()?->is($item->cart) ?? false;
    }

    private function mergeLine(Cart $cart, CartItem $item): void
    {
        if ($item->product === null) {
            $item->delete();

            return;
        }

        $available = $this->availableStock($item->product, $item->variant);

        if ($available < 1) {
            $item->delete();

            return;
        }

        $existing = $this->lineQuery($cart, $item->product, $item->variant)->first();
        $quantity = min(($existing?->quantity ?? 0) + $item->quantity, $available);

        if ($existing !== null) {
            $existing->update(['quantity' => $quantity]);
        } else {
            $cart->items()->create([
                'product_id' => $item->product_id,
                'product_variant_id' => $item->product_variant_id,
                'quantity' => $quantity,
                'unit_price' => $item->unit_price,
            ]);
        }

        $item->delete();
    }

    /**
     * @return Builder<Cart>
     */
    private function scope(): ?Builder
    {
        $user = Auth::user();

        if ($user !== null) {
            return Cart::query()->where('user_id', $user->id);
        }

        $token = $this->guestToken();

        if ($token === null) {
            return null;
        }

        return Cart::query()->whereNull('user_id')->where('session_id', $token);
    }

    /**
     * @return Builder<CartItem>
     */
    private function lineQuery(Cart $cart, Product $product, ?ProductVariant $variant): Builder
    {
        $query = $cart->items()->getQuery()->where('product_id', $product->id);

        return $variant === null
            ? $query->whereNull('product_variant_id')
            : $query->where('product_variant_id', $variant->id);
    }

    private function availableStock(Product $product, ?ProductVariant $variant): int
    {
        return (int) ($variant?->stock ?? $product->stock);
    }

    private function guestToken(bool $create = false): ?string
    {
        $token = Cookie::get(self::COOKIE);

        if ($token === null && $create) {
            $token = (string) Str::uuid();
            Cookie::queue(self::COOKIE, $token, self::COOKIE_MINUTES);
        }

        return $token;
    }
}
