<?php

namespace App\Listeners;

use App\Services\Cart\CartService;
use App\Services\Wishlist\WishlistService;
use Illuminate\Auth\Events\Login;

class MergeGuestData
{
    public function __construct(
        private readonly CartService $cart,
        private readonly WishlistService $wishlist,
    ) {}

    /**
     * Merge any guest cart and wishlist into the account that just signed in.
     */
    public function handle(Login $event): void
    {
        $this->cart->mergeIntoUser($event->user);
        $this->wishlist->mergeIntoUser($event->user);
    }
}
