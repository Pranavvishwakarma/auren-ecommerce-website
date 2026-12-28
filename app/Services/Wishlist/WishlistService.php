<?php

namespace App\Services\Wishlist;

use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

class WishlistService
{
    /**
     * Cookie that stores a stable identifier for a guest's wishlist so it
     * survives session regeneration on login.
     */
    private const COOKIE = 'auren_wishlist';

    private const COOKIE_MINUTES = 60 * 24 * 365;

    public function current(): ?Wishlist
    {
        return $this->scope()?->first();
    }

    public function currentOrCreate(): Wishlist
    {
        $user = Auth::user();

        if ($user !== null) {
            return Wishlist::query()->firstOrCreate(['user_id' => $user->id]);
        }

        return Wishlist::query()->firstOrCreate([
            'user_id' => null,
            'session_id' => $this->guestToken(create: true),
        ]);
    }

    /**
     * Toggle a product in the current wishlist. Returns true when it was added.
     */
    public function toggle(Product $product): bool
    {
        $wishlist = $this->currentOrCreate();
        $existing = $wishlist->items()->where('product_id', $product->id)->first();

        if ($existing !== null) {
            $existing->delete();

            return false;
        }

        $wishlist->items()->create(['product_id' => $product->id]);

        return true;
    }

    public function remove(Product $product): void
    {
        $this->current()?->items()->where('product_id', $product->id)->delete();
    }

    /**
     * Merge a guest's wishlist into the authenticated user's wishlist.
     */
    public function mergeIntoUser(User $user): void
    {
        $token = $this->guestToken();

        if ($token === null) {
            return;
        }

        $guest = Wishlist::query()
            ->whereNull('user_id')
            ->where('session_id', $token)
            ->with('items')
            ->first();

        if ($guest === null) {
            return;
        }

        $wishlist = Wishlist::query()->firstOrCreate(['user_id' => $user->id]);

        foreach ($guest->items as $item) {
            WishlistItem::query()->firstOrCreate([
                'wishlist_id' => $wishlist->id,
                'product_id' => $item->product_id,
            ]);
        }

        $guest->delete();

        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    /**
     * The product ids in the current wishlist, used to hydrate the wishlist buttons.
     *
     * @return array<int, int>
     */
    public function productIds(): array
    {
        $wishlist = $this->current();

        if ($wishlist === null) {
            return [];
        }

        return $wishlist->items()->pluck('product_id')->all();
    }

    /**
     * @return Builder<Wishlist>
     */
    private function scope(): ?Builder
    {
        $user = Auth::user();

        if ($user !== null) {
            return Wishlist::query()->where('user_id', $user->id);
        }

        $token = $this->guestToken();

        if ($token === null) {
            return null;
        }

        return Wishlist::query()->whereNull('user_id')->where('session_id', $token);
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
