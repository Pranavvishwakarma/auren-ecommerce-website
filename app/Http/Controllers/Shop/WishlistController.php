<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\Wishlist\WishlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WishlistController extends Controller
{
    public function __construct(private readonly WishlistService $wishlist) {}

    /**
     * Display the saved products page.
     */
    public function index(): Response
    {
        $wishlist = $this->wishlist->current();

        return Inertia::render('Wishlist/Index', [
            'products' => $wishlist === null
                ? []
                : ProductResource::collection(
                    Product::query()
                        ->active()
                        ->whereIn('id', $wishlist->items()->pluck('product_id'))
                        ->with(['category', 'primaryImage'])
                        ->get()
                )->resolve(),
        ]);
    }

    /**
     * Toggle a product in the wishlist.
     */
    public function toggle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ]);

        $product = Product::query()->findOrFail($validated['product_id']);

        $added = $this->wishlist->toggle($product);

        return back()->with('success', $added ? 'Saved to your wishlist.' : 'Removed from your wishlist.');
    }
}
