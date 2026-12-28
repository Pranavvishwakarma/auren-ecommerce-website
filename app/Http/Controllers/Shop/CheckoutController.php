<?php

namespace App\Http\Controllers\Shop;

use App\Enums\DeliveryMethod;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\ApplyCouponRequest;
use App\Http\Requests\Checkout\CheckoutRequest;
use App\Http\Resources\AddressResource;
use App\Http\Resources\CartItemResource;
use App\Http\Resources\OrderResource;
use App\Models\Cart;
use App\Models\Order;
use App\Services\Checkout\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function __construct(private readonly CheckoutService $checkout) {}

    /**
     * Display the multi-step checkout for the current bag.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $cart = $this->checkout->currentCart();

        if ($cart === null || ! $cart->items()->exists()) {
            return redirect()->route('cart.index')->with('error', 'Your bag is empty.');
        }

        $cart->load(['items.product.primaryImage', 'items.variant', 'coupon']);

        $user = $request->user();

        return Inertia::render('Checkout/Index', [
            'items' => CartItemResource::collection($cart->items)->resolve(),
            'totalsByDelivery' => $this->totalsByDelivery($cart),
            'deliveryMethods' => $this->deliveryMethods(),
            'paymentMethods' => $this->paymentMethods(),
            'customer' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ],
            'addresses' => AddressResource::collection(
                $user->addresses()
                    ->orderByDesc('is_default_shipping')
                    ->orderBy('id')
                    ->get()
            )->resolve(),
            'currency' => 'USD',
            'stripeKey' => config('services.stripe.key'),
        ]);
    }

    /**
     * Place the order from the submitted checkout details.
     */
    public function store(CheckoutRequest $request): RedirectResponse
    {
        $order = $this->checkout->placeOrder(
            $request->user(),
            $request->customer(),
            $request->shippingSnapshot(),
            $request->deliveryMethod(),
            $request->paymentMethod(),
            $request->string('notes')->value() ?: null,
        );

        return redirect()
            ->route('checkout.confirmation', $order)
            ->with('success', 'Thank you — your order has been placed.');
    }

    /**
     * Render the Stripe payment return page after the customer completes checkout.
     */
    public function stripeReturn(Request $request): Response
    {
        return Inertia::render('Checkout/StripeReturn', [
            'sessionId' => $request->string('session_id')->value(),
            'stripeKey' => config('services.stripe.key'),
        ]);
    }

    /**
     * Show the receipt for a freshly placed order.
     */
    public function confirmation(Order $order): Response
    {
        $this->authorize('view', $order);

        $order->load(['items.product.primaryImage', 'payments'])->loadCount('items');

        return Inertia::render('Checkout/Confirmation', [
            'order' => OrderResource::make($order),
        ]);
    }

    /**
     * Attach a coupon code to the current bag.
     */
    public function applyCoupon(ApplyCouponRequest $request): RedirectResponse
    {
        $cart = $this->checkout->currentCart();

        if ($cart === null) {
            return back()->with('error', 'Your bag is empty.');
        }

        $coupon = $this->checkout->applyCoupon($cart, $request->string('code')->value());

        return back()->with('success', "Coupon {$coupon->code} applied.");
    }

    /**
     * Remove the coupon attached to the current bag.
     */
    public function removeCoupon(): RedirectResponse
    {
        $cart = $this->checkout->currentCart();

        if ($cart !== null) {
            $this->checkout->removeCoupon($cart);
        }

        return back()->with('success', 'Coupon removed.');
    }

    /**
     * Pre-compute authoritative totals for every delivery option so the client
     * can preview them without ever dictating the charged amount.
     *
     * @return array<string, array<string, mixed>>
     */
    private function totalsByDelivery(Cart $cart): array
    {
        $totals = [];

        foreach (DeliveryMethod::cases() as $method) {
            $totals[$method->value] = $this->checkout->totals($cart, $method);
        }

        return $totals;
    }

    /**
     * @return array<int, array{value: string, label: string, fee: float}>
     */
    private function deliveryMethods(): array
    {
        return array_map(fn (DeliveryMethod $method): array => [
            'value' => $method->value,
            'label' => $method->label(),
            'fee' => $method->fee(),
        ], DeliveryMethod::cases());
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function paymentMethods(): array
    {
        return array_map(fn (PaymentMethod $method): array => [
            'value' => $method->value,
            'label' => $method->label(),
        ], PaymentMethod::cases());
    }
}
