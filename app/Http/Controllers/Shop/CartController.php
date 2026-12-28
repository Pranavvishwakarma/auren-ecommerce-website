<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\CartItemStoreRequest;
use App\Http\Requests\Shop\CartItemUpdateRequest;
use App\Http\Resources\CartItemResource;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Cart\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    /**
     * Display the full cart page.
     */
    public function index(): Response
    {
        $cart = $this->cart->current();

        return Inertia::render('Cart/Index', [
            'items' => $cart === null
                ? []
                : CartItemResource::collection(
                    $cart->load(['items.product.primaryImage', 'items.variant'])->items
                )->resolve(),
            'subtotal' => $cart?->subtotal() ?? 0.0,
        ]);
    }

    /**
     * Add a product to the cart.
     */
    public function store(CartItemStoreRequest $request): RedirectResponse
    {
        $product = Product::query()->findOrFail($request->integer('product_id'));

        abort_unless($product->is_active, 404);

        $variant = null;

        if ($request->filled('variant_id')) {
            $variant = ProductVariant::query()
                ->where('product_id', $product->id)
                ->findOrFail($request->integer('variant_id'));
        }

        try {
            $this->cart->add($product, $variant, $request->integer('quantity'));
        } catch (ValidationException $exception) {
            return back()->with('error', collect($exception->errors())->flatten()->first());
        }

        return back()->with('success', 'Added to your bag.');
    }

    /**
     * Update the quantity of a cart line.
     */
    public function update(CartItemUpdateRequest $request, CartItem $item): RedirectResponse
    {
        $this->authorizeItem($item);

        try {
            $this->cart->updateQuantity($item, $request->integer('quantity'));
        } catch (ValidationException $exception) {
            return back()->with('error', collect($exception->errors())->flatten()->first());
        }

        return back();
    }

    /**
     * Remove a line from the cart.
     */
    public function destroy(CartItem $item): RedirectResponse
    {
        $this->authorizeItem($item);

        $this->cart->remove($item);

        return back()->with('success', 'Item removed from your bag.');
    }

    /**
     * Empty the cart.
     */
    public function clear(): RedirectResponse
    {
        $this->cart->clear();

        return back()->with('success', 'Your bag is now empty.');
    }

    private function authorizeItem(CartItem $item): void
    {
        abort_unless($this->cart->owns($item), 403);
    }
}
